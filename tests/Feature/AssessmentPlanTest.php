<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AssessmentPlan;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\AssessmentPlanService;
use App\Services\AssessmentPlanGenerationService;
use App\Services\AuditLogger;
use App\Services\ProvisionSchool;
use App\Support\CurrentSchool;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\BuildsMarksContext;
use Tests\TestCase;

class AssessmentPlanTest extends TestCase
{
    use BuildsMarksContext, RefreshDatabase;

    private function workspace(string $code = 'JUNIOR'): array
    {
        $admin = User::factory()->create(['school_id' => null]);
        app(ProvisionSchool::class)->run($code, 'Junior Assessment School', $admin->email);
        $admin = $admin->fresh();
        app(CurrentSchool::class)->set($admin->school);
        $year = AcademicYear::create(['name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $year->forceFill(['status' => 'ACTIVE', 'is_current' => true])->save();
        $class = SchoolClass::factory()->create(['name' => 'Primary I']);
        $allocations = collect();
        foreach ([['English', '80', '20', '33'], ['Science', '70', '30', '33'], ['Drawing', null, null, null]] as [$name, $theory, $practical, $passing]) {
            $allocation = ClassSubject::factory()->create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'theory_max_marks' => $theory, 'practical_max_marks' => $practical, 'passing_marks' => $passing]);
            $allocation->subject->update(['name' => $name]);
            $allocations->push($allocation);
        }

        return compact('admin', 'year', 'class', 'allocations');
    }

    private function payload(array $c, ?AssessmentPlan $plan = null): array
    {
        $service = app(AssessmentPlanService::class);
        $subjects = $service->subjectRows($service->curriculum($c['year']->id, $c['class']->id), $plan);
        foreach ($subjects as &$subject) {
            unset($subject['subject_name']);
        }
        unset($subject);
        $rounds = [];
        foreach (config('assessment-plans.junior.rounds') as $code => $round) {
            $rounds[$code] = $round + ['start_date' => null, 'end_date' => null];
        }

        return ($plan ? ['version' => $plan->version] : ['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id, 'grade_level' => 1])
            + ['rounds' => $rounds, 'subjects' => $subjects, 'notes' => 'Review the school rules.'];
    }

    public function test_setup_loads_the_actual_class_subjects_and_draft_creation_is_audited_without_creating_exams(): void
    {
        $c = $this->workspace();
        $this->actingAs($c['admin'])->get('/examinations/assessment-plans/create')->assertOk()->assertSee('Specific class')->assertSee('Primary I')->assertSee('only to the selected class')->assertSee('English')->assertSee('Drawing');
        $this->getJson('/examinations/assessment-plans/setup-options?'.http_build_query(['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id]))
            ->assertOk()->assertJsonCount(3, 'subjects')->assertJsonPath('year_id', $c['year']->id)->assertJsonPath('existing_url', null);
        $this->post('/examinations/assessment-plans', $this->payload($c))->assertRedirect();
        $plan = AssessmentPlan::with(['rounds', 'subjects'])->firstOrFail();
        $this->assertSame(1, $plan->grade_level);
        $this->assertSame('JUNIOR_1_8', $plan->preset);
        $this->assertSame('DRAFT', $plan->status);
        $this->assertSame(['50.00', '100.00', '50.00', '100.00'], $plan->rounds->pluck('weight')->all());
        $this->assertSame(3, $plan->subjects->count());
        $this->assertNull($plan->subjects->firstWhere('subject_name', 'Drawing')->passing_marks);
        $this->assertSame('80.00', $plan->subjects->firstWhere('subject_name', 'English')->final_theory_max_marks);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ASSESSMENT_PLAN_CREATED', 'entity_id' => $plan->id]);
        foreach (['exam_terms', 'exams', 'student_marks', 'result_batches'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->get(route('assessment-plans.show', $plan))->assertOk()->assertSee('Review the school rules.')->assertSee('This plan applies only to Primary I.')->assertViewHas('review', fn ($review) => $review['incomplete_subjects'] === 1 && ! $review['curriculum_changed']);
        $this->getJson(route('assessment-plans.options', ['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id]))->assertOk()->assertJsonPath('existing_url', route('assessment-plans.show', $plan));
    }

    public function test_duplicate_creation_and_stale_updates_cannot_overwrite_another_draft(): void
    {
        $c = $this->workspace();
        $plan = app(AssessmentPlanService::class)->save($c['admin'], null, $this->payload($c));
        $this->actingAs($c['admin'])->post('/examinations/assessment-plans', $this->payload($c))->assertSessionHasErrors('class_id');
        $data = $this->payload($c, $plan);
        $data['rounds']['ut1']['weight'] = '50.01';
        $data['rounds']['half_yearly']['weight'] = '99.99';
        $data['notes'] = 'Updated review';
        $this->put(route('assessment-plans.update', $plan), $data)->assertRedirect(route('assessment-plans.show', $plan));
        $this->assertDatabaseHas('assessment_plans', ['id' => $plan->id, 'version' => 2, 'notes' => 'Updated review']);
        $data['notes'] = 'Stale editor';
        $this->put(route('assessment-plans.update', $plan), $data)->assertSessionHasErrors('version');
        $this->assertDatabaseMissing('assessment_plans', ['notes' => 'Stale editor']);
        $this->assertDatabaseCount('assessment_plans', 1);
        $this->assertDatabaseCount('assessment_plan_rounds', 4);
        $this->assertDatabaseCount('assessment_plan_subjects', 3);
    }

    public function test_junior_plan_setup_uses_preview_and_generates_four_exams_for_only_its_class(): void
    {
        $c = $this->workspace('JUNIOR-SETUP');
        $otherClass = SchoolClass::factory()->create(['name' => 'Class 8']);
        ClassSubject::factory()->create(['academic_year_id' => $c['year']->id, 'class_id' => $otherClass->id]);
        $data = $this->payload($c);
        foreach ($data['rounds'] as $code => &$round) {
            $round['start_date'] = $code === 'session_ending' ? '2027-02-01' : '2026-'.(['ut1' => '06', 'half_yearly' => '09', 'ut2' => '12'][$code]).'-01';
            $round['end_date'] = $code === 'session_ending' ? '2027-02-10' : '2026-'.(['ut1' => '06', 'half_yearly' => '09', 'ut2' => '12'][$code]).'-10';
        }
        unset($round);
        foreach ($data['subjects'] as &$subject) {
            $subject['ut1_max_marks'] = '50';
            $subject['half_yearly_max_marks'] = '100';
            $subject['ut2_max_marks'] = '50';
            $subject['session_theory_max_marks'] = '100';
            $subject['session_practical_max_marks'] = '0';
            $subject['final_theory_max_marks'] = '100';
            $subject['passing_marks'] = '33';
        }
        unset($subject);
        $plan = app(AssessmentPlanService::class)->save($c['admin'], null, $data);
        $service = app(AssessmentPlanGenerationService::class);
        $plan->load(['rounds', 'subjects', 'academicYear', 'schoolClass']);
        $this->actingAs($c['admin'])->get(route('assessment-plans.setup', $plan))->assertOk()->assertSee('Classes 1–8 assessment')->assertSee('Unit Test I')->assertSee('Half Yearly')->assertSee('Unit Test II')->assertSee('Final Exam');
        $input = ['version' => $plan->version, 'mappings' => [], 'passing_marks' => []];
        foreach ($plan->rounds as $round) {
            $input['mappings'][$round->code] = ['term_id' => null, 'exam_id' => null];
            foreach ($plan->subjects as $subject) {
                $input['passing_marks'][$subject->class_subject_id][$round->code] = '10';
            }
        }
        $preview = $this->actingAs($c['admin'])->post(route('assessment-plans.setup-preview', $plan), $input)->assertOk()->assertSee('Ready to create class exams?');
        $token = $preview->viewData('preview')['token'];
        $this->post(route('assessment-plans.generate', $plan), ['token' => $token, 'confirm' => 1])->assertRedirect(route('assessment-plans.show', $plan));
        $this->assertSame(4, $plan->setupExams()->count());
        $this->assertSame(4, $plan->setupExams()->where('class_id', $c['class']->id)->count());
        $this->assertDatabaseMissing('exams', ['class_id' => $otherClass->id]);
        $this->get(route('assessment-plans.show', $plan))->assertOk()->assertSee('View exam')->assertSee($c['class']->name);
        $this->post(route('assessment-plans.generate', $plan), ['token' => $token, 'confirm' => 1])->assertRedirect();
        $this->assertDatabaseCount('exams', 4);
    }

    public function test_incomplete_junior_plan_blocks_setup_and_setup_permission_is_required(): void
    {
        $c = $this->workspace('JUNIOR-INCOMPLETE');
        $plan = app(AssessmentPlanService::class)->save($c['admin'], null, $this->payload($c));
        $this->actingAs($c['admin'])->get(route('assessment-plans.setup', $plan))->assertOk()->assertSee('Complete the plan first');
        $reader = $this->user($c, ['exam.view']);
        $this->actingAs($reader)->get(route('assessment-plans.setup', $plan))->assertForbidden();
    }

    public function test_marks_weights_dates_scope_and_tampered_status_are_validated(): void
    {
        $c = $this->workspace();
        $this->actingAs($c['admin']);
        foreach ([['grade_level', 13, 'grade_level'], ['status', 'CONFIRMED', 'status'], ['rounds.ut1.weight', '80', 'rounds'], ['rounds.ut2.name', 'Unit Test I', 'rounds.ut2.name'], ['subjects.1.passing_marks', '101', 'subjects.1.passing_marks'], ['subjects.1.ut1_max_marks', '0', 'subjects.1.ut1_max_marks']] as [$field, $value, $error]) {
            $data = $this->payload($c);
            data_set($data, $field, $value);
            $this->post('/examinations/assessment-plans', $data)->assertSessionHasErrors($error);
        }
        $data = $this->payload($c);
        $data['rounds']['ut1']['start_date'] = '2025-04-01';
        $data['rounds']['ut1']['end_date'] = '2025-04-02';
        $this->post('/examinations/assessment-plans', $data)->assertSessionHasErrors('rounds.ut1.start_date');
        array_pop($data['subjects']);
        $this->post('/examinations/assessment-plans', $data)->assertSessionHasErrors('subjects');
        $this->assertDatabaseCount('assessment_plans', 0);
        $this->assertDatabaseCount('assessment_plan_subjects', 0);
    }

    public function test_subject_changes_are_visible_and_saving_reconciles_the_current_curriculum(): void
    {
        $c = $this->workspace();
        $plan = app(AssessmentPlanService::class)->save($c['admin'], null, $this->payload($c));
        ClassSubject::factory()->create(['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id]);
        $this->actingAs($c['admin'])->get(route('assessment-plans.show', $plan))->assertOk()->assertSee('assigned subjects have changed')->assertViewHas('review', fn ($review) => $review['curriculum_changed']);
        $this->get(route('assessment-plans.edit', $plan))->assertOk()->assertViewHas('subjectRows', fn ($subjects) => count($subjects) === 4);
        $this->put(route('assessment-plans.update', $plan), $this->payload($c, $plan))->assertRedirect();
        $this->get(route('assessment-plans.show', $plan))->assertOk()->assertViewHas('review', fn ($review) => ! $review['curriculum_changed'] && $review['subjects'] === 4);
    }

    public function test_school_scope_permissions_read_only_years_and_search_are_preserved(): void
    {
        $c = $this->workspace();
        $plan = app(AssessmentPlanService::class)->save($c['admin'], null, $this->payload($c));
        $other = $this->workspace('OTHER');
        $foreign = app(AssessmentPlanService::class)->save($other['admin'], null, $this->payload($other));
        app(CurrentSchool::class)->set($c['admin']->school);
        $reader = $this->user($c, ['exam.view']);
        $this->actingAs($reader)->get(route('assessment-plans.index'))->assertOk()->assertDontSee('Create assessment plan')->assertViewHas('plans', fn ($plans) => $plans->total() === 1);
        $this->get(route('assessment-plans.show', $plan))->assertOk()->assertDontSee('Edit draft');
        $this->get(route('assessment-plans.create'))->assertForbidden();
        $this->put(route('assessment-plans.update', $plan), ['notes' => 'Denied'])->assertForbidden();
        $this->getJson(route('assessment-plans.options', ['academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id]))->assertForbidden();
        $this->actingAs($c['admin'])->get(route('assessment-plans.show', $foreign))->assertNotFound();
        $this->getJson(route('assessment-plans.options', ['academic_year_id' => $other['year']->id, 'class_id' => $c['class']->id]))->assertUnprocessable();
        $this->get(route('assessment-plans.index', ['tables' => ['page' => ['search' => 'Primary I', 'length' => 10]]]))->assertOk()->assertViewHas('plans', fn ($plans) => $plans->total() === 1 && $plans->perPage() === 10);
        $this->get(route('assessment-plans.index', ['q' => '0']))->assertOk()->assertViewHas('plans', fn ($plans) => $plans->total() === 1); // Academic year 2026-27 matches.
        $c['year']->forceFill(['is_current' => false, 'status' => 'CLOSED'])->save();
        $this->get(route('assessment-plans.edit', $plan))->assertForbidden();
        $this->get(route('assessment-plans.show', $plan))->assertOk()->assertDontSee('Edit draft');
        auth()->logout();
        $this->get(route('assessment-plans.index'))->assertRedirect('/login');
    }

    public function test_failed_audit_rolls_back_the_whole_plan(): void
    {
        $c = $this->workspace();
        $this->mock(AuditLogger::class, fn ($mock) => $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit unavailable')));
        try {
            app(AssessmentPlanService::class)->save($c['admin'], null, $this->payload($c));
            $this->fail('Expected the audit failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }
        foreach (['assessment_plans', 'assessment_plan_rounds', 'assessment_plan_subjects'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_database_prevents_a_foreign_curriculum_reference(): void
    {
        $c = $this->workspace();
        $plan = app(AssessmentPlanService::class)->save($c['admin'], null, $this->payload($c));
        $other = $this->workspace('OTHER');
        $foreign = $other['allocations']->first();
        $this->expectException(QueryException::class);
        DB::table('assessment_plan_subjects')->insert(['school_id' => $c['admin']->school_id, 'assessment_plan_id' => $plan->id, 'academic_year_id' => $c['year']->id, 'class_id' => $c['class']->id,
            'class_subject_id' => $foreign->id, 'subject_id' => $foreign->subject_id, 'subject_name' => 'Foreign']);
    }
}
