<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Services\ProvisionSchool;
use App\Support\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarksContext;
use Tests\TestCase;

class TeacherProfilePreviewTest extends TestCase
{
    use BuildsMarksContext, RefreshDatabase;

    private function workspace(): array
    {
        $admin = User::factory()->create(['school_id' => null]);
        app(ProvisionSchool::class)->run('TEACHER-PREVIEW', 'Teacher Preview School', $admin->email);
        $admin = $admin->fresh();
        app(CurrentSchool::class)->set($admin->school);
        $year = AcademicYear::create(['name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $year->forceFill(['status' => 'ACTIVE', 'is_current' => true])->save();
        $profile = TeacherProfile::factory()->create(['qualification' => 'M.Ed.', 'specialization' => 'Mathematics', 'experience' => '6.50']);
        $profile->employee->forceFill(['first_name' => 'Ananya', 'middle_name' => null, 'last_name' => 'Rao', 'employee_type' => 'TEACHER', 'aadhaar_number' => '234567890123', 'email' => 'private@example.test', 'address' => 'PRIVATE_ADDRESS', 'photo_path' => 'private-photo.jpg'])->save();

        return compact('admin', 'year', 'profile');
    }

    public function test_preview_has_complete_teacher_details_and_keeps_directory_context_in_links_and_status_forms(): void
    {
        $c = $this->workspace();
        $state = ['directory' => ['status' => 'ACTIVE', 'page' => 2, 'tables' => ['page' => ['search' => 'Ananya', 'length' => 10]]]];
        $this->actingAs($c['admin'])->get('/teachers')->assertOk()
            ->assertSee('data-teacher-preview-url="/teachers/'.$c['profile']->id.'/preview"', false)
            ->assertSee('aria-controls="teacher-preview-dialog"', false)->assertDontSee('M.Ed.');
        $response = $this->get(route('teachers.preview', ['teacher_profile' => $c['profile']->id, ...$state]))->assertOk()
            ->assertViewIs('teachers.partials.preview')->assertSee('data-teacher-preview-content', false)
            ->assertSee('Ananya Rao')->assertSee('M.Ed.')->assertSee('Mathematics')->assertSee('6.50')
            ->assertSee('Available for teaching assignments')->assertSee('Yes')
            ->assertSee(route('teachers.photo', $c['profile']), false)
            ->assertSee('Edit teacher profile')->assertSee('View teacher assignments')->assertSee('View employee record')
            ->assertSee('href="/employees/'.$c['profile']->employee_id.'"', false)
            ->assertSee('Confirm deactivation')->assertSee('name="directory[tables][page][search]"', false)
            ->assertSee('directory%5Bpage%5D=2', false)->assertSee('academic_year_id='.$c['year']->id, false)
            ->assertDontSee('Open full profile')->assertDontSee('data-sidebar-root', false);
        foreach (['234567890123', 'private@example.test', 'PRIVATE_ADDRESS', 'private-photo.jpg'] as $private) {
            $response->assertDontSee($private);
        }
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $c['profile']->update(['qualification' => '<script>alert("unsafe")</script>']);
        $this->get(route('teachers.preview', $c['profile']))->assertOk()->assertSee($c['profile']->qualification)->assertDontSee('<script>', false);
        $this->get(route('teachers.show', $c['profile']))->assertOk()->assertSee('Teaching availability')
            ->assertSee('href="/employees/'.$c['profile']->employee_id.'"', false);
    }

    public function test_permissions_control_edit_assignments_employee_link_and_status_actions_independently(): void
    {
        $c = $this->workspace();
        $reader = $this->user($c, ['teacher.view']);
        $this->actingAs($reader)->get(route('teachers.preview', $c['profile']))->assertOk()->assertSee('M.Ed.')
            ->assertDontSee('Edit teacher profile')->assertDontSee('View teacher assignments')->assertDontSee('View employee record')
            ->assertDontSee('Confirm deactivation')->assertDontSee('Confirm activation');
        $assignmentReader = $this->user($c, ['teacher.view', 'teacher_assignment.view']);
        $this->actingAs($assignmentReader)->get(route('teachers.preview', $c['profile']))->assertOk()->assertSee('View teacher assignments')
            ->assertDontSee('Edit teacher profile')->assertDontSee('View employee record');
        $manager = $this->user($c, ['teacher.view', 'teacher.manage', 'employee.view']);
        $this->actingAs($manager)->get(route('teachers.preview', $c['profile']))->assertOk()->assertSee('Edit teacher profile')
            ->assertSee('View employee record')->assertSee('Confirm deactivation')->assertDontSee('View teacher assignments');
    }

    public function test_inactive_employee_and_missing_or_closed_year_keep_the_existing_activation_and_assignment_rules(): void
    {
        $c = $this->workspace();
        $c['profile']->forceFill(['status' => 'INACTIVE'])->save();
        $this->actingAs($c['admin'])->get(route('teachers.preview', $c['profile']))->assertOk()->assertSee('Confirm activation')->assertSee('No');
        $c['profile']->employee->forceFill(['status' => 'INACTIVE'])->save();
        $c['year']->forceFill(['is_current' => false])->save();
        $this->get(route('teachers.preview', $c['profile']))->assertOk()
            ->assertSee('The employee record must be active')->assertDontSee('Confirm activation')
            ->assertSee('View teacher assignments')->assertDontSee('academic_year_id=', false);
        $c['year']->forceFill(['status' => 'CLOSED'])->save();
        $this->get(route('teachers.preview', $c['profile']))->assertOk()->assertDontSee('academic_year_id=', false);
    }

    public function test_preview_obeys_school_permissions_and_bounded_navigation_context(): void
    {
        $c = $this->workspace();
        $other = User::factory()->create();
        app(CurrentSchool::class)->set($other->school);
        $foreign = TeacherProfile::factory()->create(['qualification' => 'FOREIGN_QUALIFICATION']);
        $this->actingAs($c['admin'])->get(route('teachers.preview', $foreign))->assertNotFound()->assertDontSee('FOREIGN_QUALIFICATION');
        $this->getJson(route('teachers.preview', ['teacher_profile' => $c['profile']->id, 'directory' => ['return_to' => 'https://example.com']]))->assertUnprocessable();
        $this->getJson(route('teachers.preview', ['teacher_profile' => $c['profile']->id, 'directory' => ['tables' => ['page' => ['length' => 999]]]]))->assertUnprocessable();
        $this->actingAs($this->user($c, []))->get(route('teachers.preview', $c['profile']))->assertForbidden();
        auth()->logout();
        $this->get(route('teachers.preview', $c['profile']))->assertRedirect('/login');
    }
}
