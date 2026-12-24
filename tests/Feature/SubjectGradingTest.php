<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Section;
use App\Models\StudentMark;
use App\Models\StudentResult;
use App\Services\ClassResultWorkbook;
use App\Services\ConsolidatedMarksheet;
use App\Services\ResultApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarksContext;
use Tests\Concerns\BuildsResultContext;
use Tests\TestCase;
use ZipArchive;

class SubjectGradingTest extends TestCase
{
    use BuildsMarksContext, BuildsResultContext, RefreshDatabase;

    public function test_entering_and_publishing_grades_alongside_marks(): void
    {
        $c = $this->context();
        $scheme = $this->scheme($c);
        $admin = $c['admin'];
        $allocation = ClassSubject::factory()->create(['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id]);
        $allocation->subject->update(['name' => 'Drawing']);
        $drawing = $c['subject']->replicate();
        $drawing->forceFill(['class_subject_id' => $allocation->id, 'subject_id' => $allocation->subject_id])->save();
        $scope = ['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id, 'section_id' => $c['section']->id, 'exam_id' => $c['exam']->id];
        $url = route('marks.workspace', $scope);
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Subject grading')->assertSee('Grade only');
        $this->post(route('marks.workspace.grading'), $scope + [
            'exam_subject_id' => $drawing->id, 'grading_scheme_id' => $scheme->id,
        ])->assertSessionHasNoErrors()->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Drawing grade for')->assertSee('Developing')
            ->assertSee("subjects[$drawing->id][rows][0][direct_grade]", false)
            ->assertDontSee("subjects[$drawing->id][rows][0][theory_marks]", false);
        $this->get(route('marks.show', [$drawing, 'section_id' => $c['section']->id]))->assertOk()->assertSee('data-grade-input', false);
        $payload = $scope + ['action' => 'submit', 'subjects' => [
            $drawing->id => ['rows' => [['enrollment_id' => $c['enrollment']->id, 'is_absent' => 0, 'version' => 0, 'direct_grade' => 'Developing']]],
            $c['subject']->id => ['rows' => $this->payload($c)['rows']],
        ]];
        $this->post(route('marks.workspace.grid-store'), $payload)->assertSessionHasNoErrors();
        $this->get($url.'&mode=review')->assertOk()->assertSee('Developing');
        $this->post(route('marks.workspace.verify-all'), $scope)->assertSessionHasNoErrors()->assertRedirect();
        $versions = StudentMark::pluck('lock_version', 'id')->all();
        $this->post(route('marks.workspace.bulk-transition', $drawing), $scope + [
            'versions' => $versions, 'mark_ids' => array_keys($versions), 'action' => 'lock',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, StudentMark::where('status', 'LOCKED')->count());
        $service = app(ResultApprovalService::class);
        $batch = $service->generate($admin, $c['exam'], $scheme);
        $service->transition($admin, $batch, ['action' => 'approve', 'version' => 1]);
        $service->transition($admin, $batch, ['action' => 'publish', 'version' => 2]);
        $result = StudentResult::sole();
        $this->assertSame('85.00', $result->obtained_marks);
        $this->assertSame('100.00', $result->total_max_marks);
        $this->assertSame('PASS', $result->result_status);
        $this->assertSame(1, $result->rank);
        $grade = $result->subjects()->where('exam_subject_id', $drawing->id)->sole();
        $this->assertNull($grade->max_marks);
        $this->assertNull($grade->obtained_marks);
        $this->assertSame('Developing', $grade->grade);
        $this->get('/report-cards/'.$result->id)->assertOk()->assertSee('Drawing')->assertSee('Developing');
        $path = app(ClassResultWorkbook::class)->create([$result]);
        $zip = new ZipArchive;
        $zip->open($path);
        $summary = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);
        $this->assertStringContainsString('Drawing (Grade)', $summary);
        $this->assertStringContainsString('Developing', $summary);

        // A later round has a different grade. Neither grade contributes numeric weight.
        $next = $c['exam']->replicate();
        $next->forceFill(['name' => 'Second Exam', 'status' => 'OPEN'])->save();
        foreach ([$c['subject'], $drawing->fresh()] as $source) {
            $other = $source->replicate();
            $other->forceFill(['exam_id' => $next->id])->save();
            $this->locked(['subject' => $other, 'exam' => $next] + $c, $other->isGradeOnly()
                ? ['theory_marks' => null, 'practical_marks' => null, 'direct_grade' => 'Achieved'] : []);
        }
        $batch = $service->generate($admin, $next, $scheme);
        $service->transition($admin, $batch, ['action' => 'approve', 'version' => 1]);
        $service->transition($admin, $batch, ['action' => 'publish', 'version' => 2]);
        $sheet = app(ConsolidatedMarksheet::class)->generate($scope + ['exam_ids' => [$c['exam']->id, $next->id]]);
        $card = $sheet['cards']->sole();
        $this->assertSame('170.00', $card['overall']['marks']);
        $this->assertSame('200.00', $card['overall']['max']);
        $art = collect($card['subjects'])->firstWhere('name', 'Drawing');
        $this->assertTrue($art['grade_only']);
        $this->assertSame(['Developing', 'Achieved'], $art['scores']->pluck('grade')->all());
    }

    public function test_grade_validation_draft_absence_and_method_protection(): void
    {
        $c = $this->context();
        $scheme = $this->scheme($c);
        $user = $this->teacher($c);
        $url = $this->url($c);
        $row = ['enrollment_id' => $c['enrollment']->id, 'version' => 0, 'is_absent' => 0, 'direct_grade' => 'Achieved'];
        $payload = ['section_id' => $c['section']->id, 'action' => 'submit', 'rows' => [$row]];
        $this->actingAs($user)->post($url, $payload)->assertSessionHasErrors('rows.0.direct_grade');
        $method = ['section_id' => $c['section']->id, 'exam_subject_id' => $c['subject']->id, 'grading_scheme_id' => $scheme->id];
        $this->post(route('marks.workspace.grading'), $method)->assertSessionHasNoErrors();
        foreach ([['direct_grade' => null], ['direct_grade' => 'invalid'], ['theory_marks' => 20], ['is_absent' => 1], ['is_not_evaluated' => 1]] as $invalid) {
            $this->post($url, ['rows' => [$invalid + $row]] + $payload)->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('student_marks', 0);
        $this->post($url, ['action' => 'draft'] + $payload)->assertSessionHasNoErrors();
        $this->assertSame('Achieved', StudentMark::sole()->direct_grade);
        $this->post(route('marks.workspace.grading'), ['grading_scheme_id' => null] + $method)->assertSessionHasErrors('grading_scheme_id');
        $this->post($url, ['rows' => [['version' => 1, 'is_absent' => 1, 'direct_grade' => null] + $row]] + $payload)->assertSessionHasNoErrors();
        $this->assertNull(StudentMark::sole()->direct_grade);
        $this->assertTrue(StudentMark::sole()->is_absent);
    }

    public function test_section_only_teachers_cannot_change_the_whole_class_scale(): void
    {
        $c = $this->context();
        $scheme = $this->scheme($c);
        $teacher = $this->teacher($c);
        Section::factory()->create(['name' => 'B', 'class_id' => $c['class']->id]);
        $this->actingAs($teacher)->post(route('marks.workspace.grading'), [
            'section_id' => $c['section']->id, 'exam_subject_id' => $c['subject']->id, 'grading_scheme_id' => $scheme->id,
        ])->assertForbidden();
        $this->assertFalse($c['subject']->fresh()->isGradeOnly());
    }
}
