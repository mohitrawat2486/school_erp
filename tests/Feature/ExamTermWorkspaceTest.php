<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamTerm;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\ExamService;
use App\Services\ExamTermService;
use App\Services\ProvisionSchool;
use App\Support\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarksContext;
use Tests\TestCase;

class ExamTermWorkspaceTest extends TestCase
{
    use BuildsMarksContext, RefreshDatabase;

    private function workspace(): array
    {
        $admin = User::factory()->create(['school_id' => null]);
        app(ProvisionSchool::class)->run('TERM-WORKSPACE', 'Exam Term School', $admin->email);
        $admin = $admin->fresh();
        app(CurrentSchool::class)->set($admin->school);
        $year = AcademicYear::create(['name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $year->forceFill(['status' => 'ACTIVE', 'is_current' => true])->save();
        $draftYear = AcademicYear::create(['name' => '2027-28', 'start_date' => '2027-04-01', 'end_date' => '2028-03-31']);
        $pastYear = AcademicYear::create(['name' => '2025-26', 'start_date' => '2025-04-01', 'end_date' => '2026-03-31']);
        $term = app(ExamTermService::class)->save($admin, null, ['name' => 'Annual', 'academic_year_id' => $year->id]);
        $inactive = app(ExamTermService::class)->save($admin, null, ['name' => 'Half Yearly', 'academic_year_id' => $year->id]);
        $inactive->forceFill(['status' => 'INACTIVE'])->save();
        $pastTerm = app(ExamTermService::class)->save($admin, null, ['name' => 'Old annual', 'academic_year_id' => $pastYear->id]);
        $pastYear->forceFill(['status' => 'CLOSED'])->save();

        return compact('admin', 'year', 'draftYear', 'pastYear', 'term', 'inactive', 'pastTerm');
    }

    private function classExam(array $c): Exam
    {
        $class = SchoolClass::factory()->create();

        return app(ExamService::class)->save($c['admin'], null, ['academic_year_id' => $c['year']->id, 'exam_term_id' => $c['term']->id, 'class_id' => $class->id, 'name' => 'Annual assessment', 'start_date' => '2026-09-01', 'end_date' => '2026-09-10']);
    }

    public function test_default_year_overview_search_filters_and_all_years_are_consistent(): void
    {
        $c = $this->workspace();
        $this->classExam($c);
        $totals = ['terms' => 2, 'active' => 1, 'inactive' => 1, 'exams' => 1];
        $this->actingAs($c['admin'])->get('/examinations/terms')->assertOk()->assertViewHas('totals', $totals)
            ->assertViewHas('filters', fn ($filters) => $filters['academic_year_id'] === $c['year']->id)
            ->assertViewHas('terms', fn ($terms) => $terms->total() === 2 && $terms->first()->exams_count === 1)
            ->assertSee('data-external-search', false)->assertDontSee('Old annual');
        $this->get('/examinations/terms?'.http_build_query(['academic_year_id' => $c['year']->id, 'status' => 'INACTIVE', 'q' => 'stale', 'tables' => ['page' => ['search' => 'Half', 'length' => 10]]]))
            ->assertOk()->assertViewHas('totals', $totals)->assertViewHas('terms', fn ($terms) => $terms->pluck('id')->all() === [$c['inactive']->id] && $terms->perPage() === 10);
        foreach (['/examinations/terms?academic_year_id=', '/examinations/terms?tables[page][length]=10'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('terms', fn ($terms) => $terms->total() === 3)->assertSee('Old annual');
        }
        $this->get('/examinations/terms?academic_year_id='.$c['pastYear']->id)->assertOk()->assertSee('Read-only year')->assertViewHas('totals', fn ($totals) => $totals['terms'] === 1);
    }

    public function test_create_is_one_page_with_current_year_selected_and_class_exam_links_skip_year_and_term_selection(): void
    {
        $c = $this->workspace();
        $this->actingAs($c['admin'])->get('/examinations/terms/create')->assertOk()->assertViewIs('exam-terms.form')
            ->assertViewHas('defaultYear', fn ($year) => $year->id === $c['year']->id)
            ->assertViewHas('years', fn ($years) => $years->pluck('id')->sort()->values()->all() === collect([$c['year']->id, $c['draftYear']->id])->sort()->values()->all())
            ->assertSee('Create Exam Term')->assertDontSee('Choose academic year</h1>', false);
        $this->get('/examinations/terms/create?academic_year_id='.$c['pastYear']->id)->assertNotFound();
        $this->get('/examinations/terms')->assertOk()->assertSee('data-term-open="create"', false)
            ->assertSee(route('exams.create', ['academic_year_id' => $c['year']->id, 'exam_term_id' => $c['term']->id]));
        $this->get(route('exams.create', ['academic_year_id' => $c['year']->id, 'exam_term_id' => $c['term']->id]))->assertOk()->assertSee('Choose class');
    }

    public function test_quick_create_rename_and_status_changes_return_to_bounded_list_context_and_are_audited(): void
    {
        $c = $this->workspace();
        $directory = ['academic_year_id' => $c['year']->id, 'q' => 'Annual', 'status' => 'ACTIVE', 'page' => 2, 'tables' => ['page' => ['search' => 'Annual', 'length' => 10]]];
        $return = route('exam-terms.index', $directory);
        $this->actingAs($c['admin'])->post('/examinations/terms', ['name' => 'Annual assessment', 'academic_year_id' => $c['year']->id, 'directory' => $directory])->assertRedirect($return);
        $created = ExamTerm::where('name', 'Annual assessment')->firstOrFail();
        $this->put(route('exam-terms.update', $created), ['name' => 'Annual revised', 'directory' => $directory])->assertRedirect($return);
        $this->post(route('exam-terms.deactivate', $created), ['directory' => $directory])->assertRedirect($return);
        $this->post(route('exam-terms.activate', $created), ['directory' => $directory])->assertRedirect($return);
        foreach (['EXAM_TERM_CREATED', 'EXAM_TERM_UPDATED', 'EXAM_TERM_DEACTIVATED', 'EXAM_TERM_ACTIVATED'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'entity_id' => $created->id]);
        }
        $this->assertDatabaseHas('exam_terms', ['id' => $created->id, 'name' => 'Annual revised', 'status' => 'ACTIVE']);
        $this->put(route('exam-terms.update', $created), ['name' => 'Moved', 'academic_year_id' => $c['draftYear']->id, 'directory' => $directory])->assertSessionHasErrors('academic_year_id');
    }

    public function test_validation_returns_to_the_popup_and_retains_the_entered_name_and_record(): void
    {
        $c = $this->workspace();
        $url = '/examinations/terms?academic_year_id='.$c['year']->id;
        $this->actingAs($c['admin'])->from($url)->post('/examinations/terms', ['name' => 'Annual', 'academic_year_id' => $c['year']->id, '_term_mode' => 'create', 'directory' => ['academic_year_id' => $c['year']->id]])
            ->assertRedirect($url)->assertSessionHasErrors('name');
        $this->withCookie(config('session.cookie'), app('session.store')->getId())->get($url)->assertOk()->assertViewHas('failedMode', 'create')->assertSee('data-term-reopen', false)->assertSee('This term name is already used');
        $this->from($url)->put(route('exam-terms.update', $c['inactive']), ['name' => '', '_term_mode' => 'edit', '_term_id' => $c['inactive']->id, 'directory' => ['academic_year_id' => $c['year']->id]])->assertRedirect($url)->assertSessionHasErrors('name');
        $this->get($url)->assertOk()->assertViewHas('failedMode', 'edit')->assertViewHas('failedTerm', fn ($term) => $term->id === $c['inactive']->id)->assertSee('data-term-reopen', false);
    }

    public function test_released_exam_protections_still_apply_and_closed_exams_only_allow_status_changes(): void
    {
        $c = $this->workspace();
        $exam = $this->classExam($c);
        $exam->forceFill(['status' => 'OPEN'])->save();
        $this->actingAs($c['admin'])->get('/examinations/terms')->assertOk()->assertSee('Name locked · exams released')
            ->assertSee('Term status locked while released exams remain open')
            ->assertDontSee('aria-label="Rename Annual"', false)->assertDontSee('aria-label="Deactivate Annual"', false);
        $this->put(route('exam-terms.update', $c['term']), ['name' => 'Changed'])->assertSessionHasErrors('name');
        $this->post(route('exam-terms.deactivate', $c['term']))->assertSessionHasErrors('term');
        $exam->forceFill(['status' => 'CLOSED'])->save();
        $this->get('/examinations/terms')->assertOk()->assertSee('aria-label="Deactivate Annual"', false)->assertDontSee('aria-label="Rename Annual"', false);
        $this->post(route('exam-terms.deactivate', $c['term']))->assertRedirect();
    }

    public function test_school_permissions_read_only_years_and_navigation_validation_are_enforced_before_changes(): void
    {
        $c = $this->workspace();
        $reader = $this->user($c, ['exam.view']);
        $this->actingAs($reader)->get('/examinations/terms')->assertOk()->assertDontSee('data-term-open=', false)->assertDontSee('data-term-dialog=', false);
        $this->post('/examinations/terms', ['name' => 'Denied', 'academic_year_id' => $c['year']->id])->assertForbidden();
        $this->actingAs($c['admin'])->post('/examinations/terms', ['name' => 'Unsafe state', 'academic_year_id' => $c['year']->id, 'directory' => ['return_to' => 'https://example.com']])->assertSessionHasErrors('directory');
        $this->post(route('exam-terms.deactivate', $c['term']), ['directory' => ['tables' => ['page' => ['length' => 999]]]])->assertSessionHasErrors('directory.tables.page.length');
        $this->assertDatabaseMissing('exam_terms', ['name' => 'Unsafe state']);
        $this->assertDatabaseHas('exam_terms', ['id' => $c['term']->id, 'status' => 'ACTIVE']);
        $this->post(route('exam-terms.activate', $c['pastTerm']))->assertForbidden();
        $other = User::factory()->create();
        app(CurrentSchool::class)->set($other->school);
        $foreignYear = AcademicYear::create(['name' => 'FOREIGN_YEAR', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $foreignTerm = new ExamTerm(['name' => 'FOREIGN_TERM']);
        $foreignTerm->forceFill(['academic_year_id' => $foreignYear->id])->save();
        $this->actingAs($c['admin'])->get('/examinations/terms?academic_year_id=')->assertOk()
            ->assertViewHas('totals', fn ($totals) => $totals['terms'] === 3)->assertDontSee('FOREIGN_TERM')->assertDontSee('FOREIGN_YEAR');
        $this->get('/examinations/terms/create?academic_year_id='.$foreignYear->id)->assertNotFound();
        $this->put(route('exam-terms.update', $foreignTerm), ['name' => 'Changed'])->assertNotFound();
        $this->get('/examinations/terms?academic_year_id='.$foreignYear->id)->assertSessionHasErrors('academic_year_id');
    }
}
