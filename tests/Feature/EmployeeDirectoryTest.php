<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Services\AccessManager;
use App\Services\ProvisionSchool;
use App\Support\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['school_id' => null]);
        app(ProvisionSchool::class)->run('EMPLOYEES', 'Employee Directory School', $admin->email);
        $admin = $admin->fresh();
        app(CurrentSchool::class)->set($admin->school);

        return $admin;
    }

    public function test_overview_counts_all_school_employees_while_filters_and_search_combine(): void
    {
        $admin = $this->admin();
        $target = Employee::factory()->create(['first_name' => 'Ananya', 'middle_name' => null, 'last_name' => 'Rao', 'employee_type' => 'TEACHER', 'department' => 'Languages', 'email' => 'ananya@example.test', 'phone' => '9876543210', 'designation' => 'Language specialist', 'aadhaar_number' => '234567890123']);
        Employee::factory()->create(['employee_type' => 'ACCOUNTANT']);
        Employee::factory()->create(['employee_type' => 'TEACHER', 'status' => 'INACTIVE']);
        $totals = ['employees' => 3, 'active' => 2, 'inactive' => 1, 'teachers' => 2];
        $this->actingAs($admin)->get('/employees')->assertOk()->assertViewHas('totals', $totals)
            ->assertSee('data-external-search', false)->assertSee('How it works')
            ->assertSee('aria-label="View Ananya Rao"', false)->assertSee('aria-label="Edit Ananya Rao"', false)
            ->assertDontSee('234567890123');
        foreach (['Ananya Rao', 'Languages', 'ananya@example.test', '9876543210', 'Language specialist', 'Teacher', $target->employee_number] as $term) {
            $this->get('/employees?'.http_build_query(['status' => 'ACTIVE', 'type' => 'TEACHER', 'q' => 'stale term', 'tables' => ['page' => ['search' => $term, 'length' => 10]]]))
                ->assertOk()->assertViewHas('totals', $totals)
                ->assertViewHas('employees', fn ($rows) => $rows->pluck('id')->all() === [$target->id] && $rows->perPage() === 10);
        }
        $this->get('/employees?status=INACTIVE&type=ACCOUNTANT')->assertOk()->assertViewHas('employees', fn ($rows) => $rows->isEmpty());
        $this->get('/employees?'.http_build_query(['q' => 'stale term', 'tables' => ['page' => ['search' => '']]]))
            ->assertOk()->assertViewHas('employees', fn ($rows) => $rows->total() === 3);
    }

    public function test_pagination_preserves_filters_and_page_size(): void
    {
        $admin = $this->admin();
        Employee::factory()->count(23)->create(['department' => 'Finance', 'employee_type' => 'ACCOUNTANT']);
        $this->actingAs($admin)->get('/employees?'.http_build_query(['q' => 'Finance', 'status' => 'ACTIVE', 'type' => 'ACCOUNTANT', 'page' => 2, 'tables' => ['page' => ['length' => 10]]]))
            ->assertOk()->assertViewHas('employees', fn ($rows) => $rows->total() === 23 && $rows->count() === 10 && $rows->firstItem() === 11 && str_contains($rows->url(3), 'status=ACTIVE') && str_contains($rows->url(3), 'type=ACCOUNTANT'));
    }

    public function test_employee_preview_shows_escaped_details_and_masked_identification_without_a_page_layout(): void
    {
        $admin = $this->admin();
        $employee = Employee::factory()->create([
            'first_name' => 'Ananya', 'middle_name' => null, 'last_name' => 'Rao', 'employee_type' => 'TEACHER',
            'aadhaar_number' => '234567890123', 'email' => 'ananya@example.test', 'phone' => '9876543210',
            'alternate_phone' => '9876543211', 'designation' => 'Language teacher', 'department' => 'Academics',
            'date_of_birth' => '1990-05-20', 'gender' => 'FEMALE', 'photo_path' => 'employees/private-photo.jpg',
            'address' => '<script>alert("unsafe")</script>',
        ]);
        $this->actingAs($admin)->get('/employees')->assertOk()
            ->assertSee('href="/employees/'.$employee->id.'"', false)
            ->assertSee('data-employee-preview-url="/employees/'.$employee->id.'/preview"', false)
            ->assertSee('aria-controls="employee-preview-dialog"', false)->assertDontSee('ananya@example.test');
        $response = $this->get(route('employees.preview', $employee))->assertOk()->assertViewIs('employees.partials.preview')
            ->assertSee('data-employee-preview-content', false)->assertSee('Ananya Rao')->assertSee('XXXX XXXX 0123')
            ->assertSee('ananya@example.test')->assertSee('9876543211')->assertSee('Language teacher')->assertSee('20 May 1990')
            ->assertSee('Female')->assertSee(route('employees.photo', $employee), false)
            ->assertSee('Edit employee')->assertSee(route('employees.edit', $employee), false)
            ->assertDontSee('Open full profile')->assertSee($employee->address)
            ->assertDontSee('<script>', false)->assertDontSee('234567890123')->assertDontSee('employees/private-photo.jpg')
            ->assertDontSee('data-sidebar-root', false)->assertSee('Confirm deactivation')
            ->assertSee('Personal information')->assertSee('Contact details')->assertSee('Employment information')
            ->assertSee('data-employee-preview-actions', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->get(route('employees.show', $employee))->assertOk()->assertSee('Ananya Rao')->assertSee('XXXX XXXX 0123')->assertSee('Confirm deactivation');
    }

    public function test_preview_includes_teacher_profile_links_and_existing_status_actions(): void
    {
        $admin = $this->admin();
        $employee = Employee::factory()->create(['employee_type' => 'TEACHER']);
        $this->actingAs($admin)->get(route('employees.preview', $employee))->assertOk()
            ->assertSee('Create teacher profile')->assertSee(route('teachers.create', ['employee_id' => $employee->id]), false)
            ->assertSee(route('employees.deactivate', $employee), false)->assertSee('Confirm deactivation');
        app(CurrentSchool::class)->set($admin->school);
        $profile = TeacherProfile::factory()->create(['employee_id' => $employee->id, 'qualification' => 'M.Ed.', 'specialization' => 'English', 'experience' => '6.50']);
        $this->get(route('employees.preview', $employee))->assertOk()->assertSee('View teacher profile')
            ->assertSee(route('teachers.show', $profile), false)->assertSee('M.Ed.')->assertSee('English')->assertSee('6.5 years')
            ->assertDontSee('Create teacher profile');
        $this->post(route('employees.deactivate', $employee))->assertRedirect(route('employees.index'));
        $this->get(route('employees.preview', $employee))->assertOk()->assertSee('View teacher profile')
            ->assertSee('Confirm activation')->assertSee(route('employees.activate', $employee), false)->assertDontSee('Confirm deactivation');
    }

    public function test_export_uses_the_same_filters_and_search_includes_all_pages_and_excludes_private_details(): void
    {
        $admin = $this->admin();
        Employee::factory()->count(23)->sequence(fn ($sequence) => ['employee_number' => 'EXPORT-'.$sequence->index, 'department' => 'Finance', 'employee_type' => 'ACCOUNTANT', 'aadhaar_number' => '234567890123', 'address' => 'PRIVATE_ADDRESS', 'email' => 'private@example.test'])->create();
        Employee::factory()->create(['first_name' => '=FORMULA()', 'department' => 'Finance', 'employee_type' => 'ACCOUNTANT']);
        Employee::factory()->create(['first_name' => 'ExcludedInactive', 'department' => 'Finance', 'employee_type' => 'ACCOUNTANT', 'status' => 'INACTIVE']);
        Employee::factory()->create(['first_name' => 'ExcludedTeacher', 'department' => 'Finance', 'employee_type' => 'TEACHER']);
        $csv = $this->actingAs($admin)->get('/employees/export?'.http_build_query(['status' => 'ACTIVE', 'type' => 'ACCOUNTANT', 'q' => 'stale term', 'tables' => ['page' => ['search' => 'Finance', 'length' => 10]], 'page' => 2]))
            ->assertOk()->assertDownload('employees.csv')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertCount(26, explode("\n", $csv)); // Header, 24 employees, trailing newline.
        foreach (['EXPORT-0', 'EXPORT-22', "'=FORMULA()", 'Accountant'] as $value) {
            $this->assertStringContainsString($value, $csv);
        }
        foreach (['ExcludedInactive', 'ExcludedTeacher', '234567890123', 'PRIVATE_ADDRESS', 'private@example.test', 'aadhaar', 'photo_path'] as $private) {
            $this->assertStringNotContainsString($private, $csv);
        }
    }

    public function test_school_scope_and_permissions_apply_to_overview_rows_actions_and_exports(): void
    {
        $admin = $this->admin();
        Employee::factory()->create(['first_name' => 'Local', 'middle_name' => null, 'last_name' => 'Employee', 'employee_type' => 'TEACHER']);
        $other = User::factory()->create();
        app(CurrentSchool::class)->set($other->school);
        Employee::factory()->create(['first_name' => 'FOREIGN_SECRET', 'employee_type' => 'TEACHER']);
        app(CurrentSchool::class)->set($admin->school);
        $reader = User::factory()->create(['school_id' => $admin->school_id]);
        $role = Role::where('name', 'RECEPTIONIST')->firstOrFail();
        app(AccessManager::class)->setPermissions($admin, $role, [DB::table('permissions')->where('name', 'employee.view')->value('id')]);
        app(AccessManager::class)->assignRoles($admin, $reader, [$role->id]);
        $this->actingAs($reader)->get('/employees')->assertOk()
            ->assertViewHas('totals', ['employees' => 1, 'active' => 1, 'inactive' => 0, 'teachers' => 1])
            ->assertDontSee('FOREIGN_SECRET')->assertDontSee('Add employee')->assertDontSee('aria-label="Edit Local', false)
            ->assertSee('aria-label="View Local Employee"', false);
        app(CurrentSchool::class)->set($admin->school);
        $employee = Employee::firstOrFail();
        $this->get(route('employees.preview', $employee))->assertOk()->assertSee('Local Employee')->assertDontSee('Edit employee')
            ->assertDontSee('Teacher profile')->assertDontSee('Confirm activation')->assertDontSee('Confirm deactivation');
        $this->get('/employees/999999999/preview')->assertNotFound();
        app(CurrentSchool::class)->set($other->school);
        $foreign = Employee::firstOrFail();
        $this->get(route('employees.preview', $foreign))->assertNotFound()->assertDontSee('FOREIGN_SECRET');
        $csv = $this->get('/employees/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Local Employee', $csv);
        $this->assertStringNotContainsString('FOREIGN_SECRET', $csv);
        $this->get('/employees?'.http_build_query(['tables' => ['page' => ['search' => 'FOREIGN']]]))->assertOk()->assertViewHas('employees', fn ($rows) => $rows->isEmpty());
        $this->actingAs($other)->get('/employees/export')->assertForbidden();
        $this->actingAs(User::factory()->create(['school_id' => $admin->school_id]))->get(route('employees.preview', $employee))->assertForbidden();
        auth()->logout();
        $this->get('/employees/export')->assertRedirect('/login');
        $this->get(route('employees.preview', $employee))->assertRedirect('/login');
    }

    public function test_invalid_filter_and_table_state_are_rejected_on_list_and_export(): void
    {
        $this->actingAs($this->admin());
        foreach (['/employees', '/employees/export'] as $url) {
            foreach ([['status' => 'INVALID'], ['type' => 'INVALID'], ['tables' => 'invalid'], ['tables' => ['page' => ['length' => 999]]], ['tables' => ['page' => ['search' => str_repeat('x', 101)]]]] as $input) {
                $this->getJson($url.'?'.http_build_query($input))->assertUnprocessable();
            }
        }
    }
}
