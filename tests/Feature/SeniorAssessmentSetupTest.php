<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AssessmentPlan;
use App\Models\AssessmentPlanExam;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use App\Services\AssessmentPlanGenerationService;
use App\Services\AssessmentPlanService;
use App\Services\AuditLogger;
use App\Services\ExamService;
use App\Services\ExamSubjectService;
use App\Services\ExamTermService;
use App\Services\MarksEntryService;
use App\Services\ProvisionSchool;
use App\Support\CurrentSchool;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsMarksContext;
use Tests\TestCase;

class SeniorAssessmentSetupTest extends TestCase
{
    use BuildsMarksContext, RefreshDatabase;

    private function senior(string $school = 'SENIOR', int $grade = 11): array
    {
        $admin = User::factory()->create(['school_id' => null]);
        app(ProvisionSchool::class)->run($school, 'Senior Assessment School', $admin->email);
        $admin = $admin->fresh();
        app(CurrentSchool::class)->set($admin->school);
        $year = AcademicYear::create(['name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $year->forceFill(['status' => 'ACTIVE'])->save();
        $class = SchoolClass::factory()->create(['name' => 'Class '.$grade]);
        foreach ([['English', '80', '20'], ['Physics', '70', '30'], ['Painting', '30', '70']] as [$name, $theory, $practical]) {
            $allocation = ClassSubject::factory()->create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'theory_max_marks' => $theory, 'practical_max_marks' => $practical, 'passing_marks' => null]);
            $allocation->subject->update(['name' => $name]);
        }
        $subjects = app(AssessmentPlanService::class)->subjectRows(app(AssessmentPlanService::class)->curriculum($year->id, $class->id));
        foreach ($subjects as &$subject) {
            unset($subject['subject_name']);
        }
        unset($subject);
        $rounds = [];
        foreach (config('assessment-plans.junior.rounds') as $index => $round) {
            $month = ['ut1' => '06', 'half_yearly' => '09', 'ut2' => '12', 'session_ending' => '02'][$index];
            $date = ($index === 'session_ending' ? '2027' : '2026').'-'.$month;
            $rounds[$index] = $round + ['start_date' => $date.'-01', 'end_date' => $date.'-10'];
        }
        $draft = ['academic_year_id' => $year->id, 'class_id' => $class->id, 'grade_level' => $grade, 'rounds' => $rounds, 'subjects' => $subjects];
        $plan = app(AssessmentPlanService::class)->save($admin, null, $draft);

        return compact('admin', 'year', 'class', 'plan', 'draft');
    }

    private function setupInput(AssessmentPlan $plan): array
    {
        $passing = [];
        $mappings = [];
        foreach ($plan->rounds as $round) {
            $mappings[$round->code] = ['term_id' => null, 'exam_id' => null];
            foreach ($plan->subjects as $subject) {
                $passing[$subject->class_subject_id][$round->code] = '10';
            }
        }

        return ['version' => $plan->version, 'mappings' => $mappings, 'passing_marks' => $passing];
    }

    private function confirm(array $c, ?array $data = null): string
    {
        $response = $this->actingAs($c['admin'])->post(route('assessment-plans.setup-preview', $c['plan']), $data ?? $this->setupInput($c['plan']));
        $response->assertOk()->assertSee('Ready to create class exams?');

        return $response->viewData('preview')['token'];
    }

    public function test_senior_scope_has_its_own_preset_and_all_four_grade_levels_are_supported(): void
    {
        foreach ([9, 10, 11, 12] as $grade) {
            $c = $this->senior('SENIOR'.$grade, $grade);
            $this->assertSame('SENIOR_9_12', $c['plan']->preset);
            $this->actingAs($c['admin'])->get(route('assessment-plans.show', $c['plan']))->assertOk()->assertSee('Classes 9–12 assessment')->assertSee('Set up exams');
        }
        $this->get(route('assessment-plans.create'))->assertOk()->assertSee('Classes 9–10')->assertSee('Classes 11–12');
        $this->assertDatabaseCount('exams', 0);
    }

    public function test_preview_creates_nothing_and_confirmation_generates_correct_profiles_once(): void
    {
        $c = $this->senior();
        $this->actingAs($c['admin'])->get(route('assessment-plans.setup', $c['plan']))->assertOk()->assertSee('Enter exam pass marks')->assertSee('Painting');
        $token = $this->confirm($c);
        $this->assertDatabaseCount('exam_terms', 0);
        $this->assertDatabaseCount('exams', 0);
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => '1'])->assertRedirect(route('assessment-plans.show', $c['plan']));
        $this->assertDatabaseCount('exam_terms', 4);
        $this->assertDatabaseCount('exams', 4);
        $this->assertDatabaseCount('exam_subjects', 12);
        $this->assertDatabaseCount('assessment_plan_exams', 4);
        $this->assertDatabaseCount('student_marks', 0);
        $this->assertDatabaseCount('result_batches', 0);
        $plan = $c['plan']->fresh(['setupExams.exam.examSubjects.subject']);
        $this->assertSame('GENERATED', $plan->status);
        foreach ($plan->setupExams as $link) {
            $this->assertSame('DRAFT', $link->exam->status->value);
            foreach ($link->exam->examSubjects as $subject) {
                $profile = ['English' => ['80.00', '20.00'], 'Physics' => ['70.00', '30.00'], 'Painting' => ['30.00', '70.00']][$subject->subject->name];
                $this->assertSame(in_array($link->round_code, ['ut1', 'ut2']) ? '40.00' : $profile[0], $subject->theory_max_marks);
                $this->assertSame($link->round_code === 'session_ending' ? $profile[1] : null, $subject->practical_max_marks);
                $this->assertSame('10.00', $subject->passing_marks);
            }
        }
        $this->post(route('assessment-plans.generate', $plan), ['token' => $token, 'confirm' => '1'])->assertRedirect();
        $this->assertDatabaseCount('exams', 4);
        $this->assertDatabaseCount('exam_subjects', 12);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'ASSESSMENT_PLAN_GENERATED')->count());
        $this->get(route('assessment-plans.show', $plan))->assertOk()->assertSee('Class exams are ready')->assertSee('View exam')->assertDontSee('Edit draft')->assertDontSee('Set up exams');
        $this->get(route('assessment-plans.edit', $plan))->assertForbidden();
        $exam = $plan->setupExams->first()->exam;
        $this->get(route('exams.edit', $exam))->assertForbidden();
        $this->assertFalse($c['admin']->can('update', $exam->examSubjects->first()));
        app(ExamService::class)->transition($c['admin'], $exam, 'open');
        $this->assertSame('OPEN', $exam->fresh()->status->value);
        $section = Section::factory()->create(['class_id' => $c['class']->id]);
        $enrollment = $this->enroll($c + compact('section'), 1);
        app(MarksEntryService::class)->save($c['admin'], $exam->examSubjects->first()->fresh(), $section,
            ['action' => 'submit', 'rows' => [['enrollment_id' => $enrollment->id, 'version' => 0, 'theory_marks' => '30', 'practical_marks' => null, 'is_absent' => false]]]);
        $this->assertDatabaseHas('student_marks', ['exam_id' => $exam->id, 'enrollment_id' => $enrollment->id, 'total_marks' => '30.00', 'status' => 'SUBMITTED']);
    }

    public function test_existing_terms_are_selected_explicitly_and_a_matching_exam_can_be_linked_without_changes(): void
    {
        $c = $this->senior();
        $term = app(ExamTermService::class)->save($c['admin'], null, ['academic_year_id' => $c['year']->id, 'name' => 'Unit Test I']);
        $exam = app(ExamService::class)->save($c['admin'], null, ['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id, 'exam_term_id' => $term->id, 'name' => 'Existing UT', 'start_date' => '2026-06-01', 'end_date' => '2026-06-10']);
        foreach ($c['plan']->subjects as $subject) {
            app(ExamSubjectService::class)->save($c['admin'], $exam, null, ['class_subject_id' => $subject->class_subject_id, 'theory_max_marks' => '40', 'practical_max_marks' => null, 'passing_marks' => '10']);
        }
        $original = $exam->fresh()->getAttributes();
        $this->actingAs($c['admin'])->post(route('assessment-plans.setup-preview', $c['plan']), $this->setupInput($c['plan']))->assertSessionHasErrors('mappings.ut1.term_id');
        $data = $this->setupInput($c['plan']);
        $data['mappings']['ut1'] = ['term_id' => $term->id, 'exam_id' => $exam->id];
        $token = $this->confirm($c, $data);
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertRedirect();
        $this->assertDatabaseCount('exams', 4);
        $this->assertDatabaseCount('exam_terms', 4);
        $this->assertSame($original, $exam->fresh()->getAttributes());
        $this->assertDatabaseHas('assessment_plan_exams', ['round_code' => 'ut1', 'exam_id' => $exam->id]);
    }

    public function test_pass_marks_readiness_and_stale_previews_are_checked_on_the_server(): void
    {
        $c = $this->senior();
        $data = $this->setupInput($c['plan']);
        $id = $c['plan']->subjects->first()->class_subject_id;
        $this->actingAs($c['admin']);
        unset($data['passing_marks'][$id]['ut1']);
        $this->post(route('assessment-plans.setup-preview', $c['plan']), $data)->assertSessionHasErrors('passing_marks.'.$id.'.ut1');
        $data['passing_marks'][$id]['ut1'] = '41';
        $this->post(route('assessment-plans.setup-preview', $c['plan']), $data)->assertSessionHasErrors('passing_marks.'.$id.'.ut1');
        $token = $this->confirm($c);
        $update = $c['draft'];
        unset($update['academic_year_id'], $update['class_id'], $update['grade_level']);
        $update['version'] = 1;
        app(AssessmentPlanService::class)->save($c['admin'], $c['plan'], $update);
        $this->from(route('assessment-plans.setup-preview', $c['plan']))->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])
            ->assertRedirect(route('assessment-plans.setup', $c['plan']))->assertSessionHasErrors('version');
        $this->assertDatabaseCount('exams', 0);
        $c['plan'] = $c['plan']->fresh();
        $token = $this->confirm($c);
        ClassSubject::factory()->create(['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id]);
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertSessionHasErrors('plan');
        $this->get(route('assessment-plans.setup', $c['plan']))->assertOk()->assertSee('Complete the plan first')->assertDontSee('Preview setup');
        $this->assertDatabaseCount('exams', 0);
    }

    public function test_mapping_changes_after_preview_and_mismatched_exams_are_rejected(): void
    {
        $c = $this->senior();
        $term = app(ExamTermService::class)->save($c['admin'], null, ['academic_year_id' => $c['year']->id, 'name' => 'Old term']);
        $exam = app(ExamService::class)->save($c['admin'], null, ['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id, 'exam_term_id' => $term->id, 'name' => 'Old exam', 'start_date' => '2026-06-01', 'end_date' => '2026-06-10']);
        $data = $this->setupInput($c['plan']);
        $data['mappings']['ut1'] = ['term_id' => $term->id, 'exam_id' => $exam->id];
        $this->actingAs($c['admin'])->post(route('assessment-plans.setup-preview', $c['plan']), $data)->assertSessionHasErrors('mappings.ut1.exam_id');
        $data['mappings']['ut1']['exam_id'] = null;
        $token = $this->confirm($c, $data);
        app(ExamTermService::class)->save($c['admin'], $term, ['name' => 'Renamed term']);
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertSessionHasErrors('setup');
        $this->assertDatabaseCount('exams', 1);
        $this->assertDatabaseCount('assessment_plan_exams', 0);
    }

    public function test_permissions_school_boundaries_junior_scope_and_read_only_years_are_enforced(): void
    {
        $c = $this->senior();
        $token = $this->confirm($c);
        foreach ([['exam.view'], ['exam.view', 'exam.create'], ['exam.view', 'exam.update']] as $permissions) {
            $limited = $this->user($c, $permissions);
            $this->actingAs($limited)->get(route('assessment-plans.setup', $c['plan']))->assertForbidden();
            $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertForbidden();
        }
        $other = $this->senior('OTHER');
        $foreignTerm = app(ExamTermService::class)->save($other['admin'], null, ['academic_year_id' => $other['year']->id, 'name' => 'Other']);
        $this->actingAs($other['admin'])->get(route('assessment-plans.setup', $c['plan']))->assertNotFound();
        app(CurrentSchool::class)->set($c['admin']->school);
        $data = $this->setupInput($c['plan']);
        $data['mappings']['ut1']['term_id'] = $foreignTerm->id;
        $this->actingAs($c['admin'])->post(route('assessment-plans.setup-preview', $c['plan']), $data)->assertSessionHasErrors('mappings.ut1.term_id');
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => 'invalid', 'confirm' => 1])->assertSessionHasErrors('setup');
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token])->assertSessionHasErrors('confirm');
        $c['year']->forceFill(['status' => 'CLOSED'])->save();
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertForbidden();
        $junior = $this->senior('JUNIOR', 8);
        $this->actingAs($junior['admin'])->get(route('assessment-plans.setup', $junior['plan']))->assertOk()->assertSee('Classes 1–8 assessment');
        $this->assertDatabaseCount('exams', 0);
    }

    public function test_confirmation_is_bound_to_the_previewing_user_and_expires(): void
    {
        $c = $this->senior();
        $token = $this->confirm($c);
        $manager = $this->user($c, ['exam.view', 'exam.create', 'exam.update']);
        $this->actingAs($manager)->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertSessionHasErrors('setup');
        $this->travel(31)->minutes();
        $this->actingAs($c['admin'])->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertSessionHasErrors('setup');
        $this->assertDatabaseCount('exams', 0);
    }

    public function test_an_exam_with_marks_cannot_be_linked(): void
    {
        $c = $this->senior();
        $term = app(ExamTermService::class)->save($c['admin'], null, ['academic_year_id' => $c['year']->id, 'name' => 'Existing UT']);
        $exam = app(ExamService::class)->save($c['admin'], null, ['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id, 'exam_term_id' => $term->id, 'name' => 'Existing exam', 'start_date' => '2026-06-01', 'end_date' => '2026-06-10']);
        foreach ($c['plan']->subjects as $subject) {
            app(ExamSubjectService::class)->save($c['admin'], $exam, null, ['class_subject_id' => $subject->class_subject_id, 'theory_max_marks' => '40', 'practical_max_marks' => null, 'passing_marks' => '10']);
        }
        app(ExamService::class)->transition($c['admin'], $exam, 'open');
        $section = Section::factory()->create(['class_id' => $c['class']->id]);
        $enrollment = $this->enroll($c + compact('section'), 1);
        app(MarksEntryService::class)->save($c['admin'], $exam->examSubjects()->firstOrFail(), $section,
            ['action' => 'submit', 'rows' => [['enrollment_id' => $enrollment->id, 'version' => 0, 'theory_marks' => '30', 'practical_marks' => null, 'is_absent' => false]]]);
        $data = $this->setupInput($c['plan']);
        $data['mappings']['ut1'] = ['term_id' => $term->id, 'exam_id' => $exam->id];
        $this->actingAs($c['admin'])->post(route('assessment-plans.setup-preview', $c['plan']), $data)->assertSessionHasErrors('mappings.ut1.exam_id');
        $this->assertDatabaseCount('exams', 1);
        $this->assertDatabaseCount('student_marks', 1);
        $this->assertDatabaseCount('assessment_plan_exams', 0);
    }

    public function test_final_audit_failure_rolls_back_all_generated_records(): void
    {
        $c = $this->senior();
        $token = app(AssessmentPlanGenerationService::class)->preview($c['admin'], $c['plan'], $this->setupInput($c['plan']))['token'];
        $logger = app(AuditLogger::class);
        $this->mock(AuditLogger::class, function ($mock) use ($logger) {
            $mock->shouldReceive('record')->andReturnUsing(function (...$arguments) use ($logger) {
                if ($arguments[1] === 'ASSESSMENT_PLAN_GENERATED') {
                    throw new \RuntimeException('Audit unavailable');
                }

                return $logger->record(...$arguments);
            });
        });
        try {
            app(AssessmentPlanGenerationService::class)->generate($c['admin'], $c['plan'], $token);
            $this->fail('Expected the audit failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }
        foreach (['exam_terms', 'exams', 'exam_subjects', 'assessment_plan_exams'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertSame('DRAFT', $c['plan']->fresh()->status);
    }

    public function test_database_rejects_exam_links_from_a_different_class(): void
    {
        $c = $this->senior();
        $token = $this->confirm($c);
        $this->post(route('assessment-plans.generate', $c['plan']), ['token' => $token, 'confirm' => 1])->assertRedirect();
        $source = AssessmentPlanExam::firstOrFail();
        $otherClass = SchoolClass::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('assessment_plan_exams')->where('id', $source->id)->update(['class_id' => $otherClass->id]);
    }
}
