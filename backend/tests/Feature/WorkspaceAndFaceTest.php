<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
use App\Models\User;
use App\Mail\FaceEnrollmentResetMail;
use App\Mail\PasswordResetCodeMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class WorkspaceAndFaceTest extends TestCase
{
    use RefreshDatabase;

    private const FRAMES = [
        'data:image/jpeg;base64,ZmFrZS1mcmFtZQ==',
        'data:image/jpeg;base64,ZmFrZS1mcmFtZQ==',
        'data:image/jpeg;base64,ZmFrZS1mcmFtZQ==',
        'data:image/jpeg;base64,ZmFrZS1mcmFtZQ==',
        'data:image/jpeg;base64,ZmFrZS1mcmFtZQ==',
    ];

    private function user(string $role = 'employee', array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'is_supervisor' => false,
            'must_change_password' => false,
        ], $attributes));
    }

    private function signInAs(User $user): static
    {
        return $this->withHeaders([
            'Cookie' => 'token=' . JWTAuth::fromUser($user),
        ]);
    }

    public function test_employee_dashboard_api_requires_authentication(): void
    {
        $this->getJson('/api/employee/dashboard')->assertUnauthorized();
        $this->getJson('/api/employee/access')->assertUnauthorized();
    }

    public function test_hr_can_open_a_self_scoped_employee_dashboard(): void
    {
        $hr = $this->user('hr');

        $response = $this->signInAs($hr)
            ->getJson('/api/employee/dashboard')
            ->assertOk();

        $response->assertJsonPath('active_projects', 0)
            ->assertJsonPath('open_tasks', 0)
            ->assertJsonPath('leave_balance.medical_allowance', 40);
    }

    public function test_department_head_and_project_manager_are_capabilities_not_roles(): void
    {
        $department = Department::factory()->create();
        $head = $this->user('employee', ['department_id' => $department->id]);
        $lead = $this->user('employee');
        $department->update(['head_id' => $head->id]);

        $project = Project::create([
            'id' => (string) Str::uuid(),
            'name' => 'Delivery project',
            'description' => null,
            'lead_id' => $lead->id,
            'start_date' => now()->toDateString(),
            'due_date' => now()->addWeek()->toDateString(),
            'status' => 'in_progress',
        ]);
        $project->departments()->sync([$department->id]);

        $headIdentity = $this->signInAs($head)
            ->getJson('/api/user/users/' . $head->id)
            ->assertOk();
        $headIdentity->assertJsonPath('user.role', 'employee')
            ->assertJsonPath('user.is_head_of_department', true)
            ->assertJsonPath('user.is_project_manager', false);

        $leadIdentity = $this->signInAs($lead)
            ->getJson('/api/user/users/' . $lead->id)
            ->assertOk();
        $leadIdentity->assertJsonPath('user.role', 'employee')
            ->assertJsonPath('user.is_head_of_department', false)
            ->assertJsonPath('user.is_project_manager', true);

        $headProjects = $this->signInAs($head)
            ->getJson('/api/projects/my?active=1')
            ->assertOk();
        $headProjects->assertJsonPath('data.0.id', $project->id)
            ->assertJsonPath('data.0.can_manage', true);
    }

    public function test_department_head_can_create_a_project_in_the_department_they_head(): void
    {
        $department = Department::factory()->create();
        $head = $this->user('employee', ['department_id' => $department->id]);
        $lead = $this->user('employee', ['department_id' => $department->id]);
        $department->update(['head_id' => $head->id]);

        $response = $this->signInAs($head)
            ->postJson('/api/projects', [
                'name' => 'Head-created project',
                'lead_id' => $lead->id,
                'start_date' => now()->toDateString(),
                'due_date' => now()->addWeek()->toDateString(),
                'department_ids' => [$department->id],
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Head-created project');

        $this->assertDatabaseHas('projects', [
            'id' => $response->json('id'),
            'name' => 'Head-created project',
        ]);
    }

    public function test_department_head_can_update_only_their_department_details(): void
    {
        $department = Department::factory()->create();
        $otherDepartment = Department::factory()->create();
        $head = $this->user('employee', ['department_id' => $department->id]);
        $department->update(['head_id' => $head->id]);

        $this->signInAs($head)
            ->putJson('/api/departments/' . $department->id, [
                'name' => 'Updated department',
                'work_start_time' => '08:30',
                'grace_period_minutes' => 10,
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                'timezone' => 'Asia/Amman',
            ])
            ->assertOk()
            ->assertJsonPath('department.name', 'Updated department');

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'name' => 'Updated department',
            'work_start_time' => '08:30',
            'grace_period_minutes' => 10,
        ]);

        $this->signInAs($head)
            ->putJson('/api/departments/' . $otherDepartment->id, ['name' => 'Not allowed'])
            ->assertForbidden();

        $this->signInAs($head)
            ->putJson('/api/departments/' . $department->id, ['head_id' => null])
            ->assertForbidden();
    }

    public function test_project_manager_can_create_and_manage_a_project_in_a_department_they_lead(): void
    {
        $department = Department::factory()->create();
        $manager = $this->user('employee', ['department_id' => $department->id]);
        $existing = Project::create([
            'id' => (string) Str::uuid(),
            'name' => 'Existing project',
            'description' => null,
            'lead_id' => $manager->id,
            'start_date' => now()->toDateString(),
            'due_date' => now()->addWeek()->toDateString(),
            'status' => 'in_progress',
        ]);
        $existing->departments()->sync([$department->id]);

        $this->signInAs($manager)
            ->getJson('/api/employee/access')
            ->assertOk()
            ->assertJsonPath('project_creation_departments.0.id', $department->id);

        $response = $this->signInAs($manager)
            ->postJson('/api/projects', [
                'name' => 'Manager-created project',
                'lead_id' => $manager->id,
                'start_date' => now()->toDateString(),
                'due_date' => now()->addWeek()->toDateString(),
                'department_ids' => [$department->id],
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Manager-created project');

        $projectId = $response->json('id');
        $this->signInAs($manager)
            ->getJson('/api/projects/' . $projectId)
            ->assertOk()
            ->assertJsonPath('can_manage', true);

        $this->signInAs($manager)
            ->putJson('/api/projects/' . $projectId, ['name' => 'Updated manager project'])
            ->assertOk()
            ->assertJsonPath('name', 'Updated manager project');

        $otherDepartment = Department::factory()->create();
        $this->signInAs($manager)
            ->postJson('/api/projects', [
                'name' => 'Out-of-scope project',
                'lead_id' => $manager->id,
                'start_date' => now()->toDateString(),
                'due_date' => now()->addWeek()->toDateString(),
                'department_ids' => [$otherDepartment->id],
            ])
            ->assertForbidden();
    }

    public function test_an_employee_without_department_head_or_project_lead_access_cannot_create_projects(): void
    {
        $department = Department::factory()->create();
        $employee = $this->user('employee', ['department_id' => $department->id]);

        $this->signInAs($employee)
            ->postJson('/api/projects', [
                'name' => 'Unauthorized project',
                'lead_id' => $employee->id,
                'start_date' => now()->toDateString(),
                'due_date' => now()->addWeek()->toDateString(),
                'department_ids' => [$department->id],
            ])
            ->assertForbidden();
    }

    public function test_profile_enrollment_forwards_five_frames_to_the_face_service(): void
    {
        $user = $this->user();
        config([
            'services.face.url' => 'http://face.test',
            'services.face.token' => 'test-service-token',
        ]);
        Http::fake([
            'face.test/enroll' => Http::response(['status' => 'enrolled'], 200),
        ]);

        $this->signInAs($user)
            ->postJson('/api/users/' . $user->id . '/face-profile', ['frames' => self::FRAMES])
            ->assertOk()
            ->assertJsonPath('status', 'enrolled');

        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === 'http://face.test/enroll'
            && $request->hasHeader('X-Face-Secret', 'test-service-token')
            && $request['user_id'] === $user->id
            && count($request['frames']) === 5
        );
    }

    public function test_already_enrolled_employee_cannot_enroll_again_from_profile(): void
    {
        $user = $this->user('employee', ['face_enrolled_at' => now()]);
        Http::fake();

        $this->signInAs($user)
            ->postJson('/api/users/' . $user->id . '/face-profile', ['frames' => self::FRAMES])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Face attendance is already enrolled. Ask an administrator to reset it before enrolling again.');

        Http::assertNothingSent();
    }

    public function test_admin_face_reset_removes_service_embedding_and_emails_employee(): void
    {
        $admin = $this->user('admin');
        $employee = $this->user('employee', ['face_enrolled_at' => now()]);
        config([
            'services.face.url' => 'http://face.test',
            'services.face.token' => 'test-service-token',
            'mail.default' => 'smtp',
        ]);
        Http::fake([
            'face.test/enroll/*' => Http::response(['status' => 'removed'], 200),
        ]);
        Mail::fake();

        $this->signInAs($admin)
            ->postJson('/api/users/' . $employee->id . '/face-profile/reset')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('email_sent', true)
            ->assertJsonPath('data.face_enrolled_at', null);

        $this->assertNull($employee->fresh()->face_enrolled_at);
        Http::assertSent(fn (ClientRequest $request) =>
            $request->method() === 'DELETE'
            && $request->url() === 'http://face.test/enroll/' . $employee->id
            && $request->hasHeader('X-Face-Secret', 'test-service-token')
        );
        Mail::assertSent(FaceEnrollmentResetMail::class, fn (FaceEnrollmentResetMail $mail) =>
            $mail->employeeName === $employee->name
            && str_contains($mail->profileUrl, '/employee/profile')
        );
    }

    public function test_admin_can_email_a_password_reset_link_without_receiving_the_code(): void
    {
        $admin = $this->user('admin');
        $employee = $this->user('employee');
        config(['mail.default' => 'smtp']);
        Mail::fake();
        Cache::flush();

        $this->signInAs($admin)
            ->postJson('/api/users/' . $employee->id . '/password-reset-email')
            ->assertOk()
            ->assertJsonPath('email_sent', true);

        $this->assertNotNull(Cache::get('password_reset_' . $employee->id));
        Mail::assertSent(PasswordResetCodeMail::class, fn (PasswordResetCodeMail $mail) =>
            $mail->employeeName === $employee->name
            && preg_match('/^[A-Z0-9]{6}$/', $mail->resetCode) === 1
            && str_contains($mail->resetUrl, 'code=' . $mail->resetCode)
        );
    }

    public function test_public_attendance_scan_calls_face_service_without_signing_in(): void
    {
        config([
            'services.face.url' => 'http://face.test',
            'services.face.token' => 'test-service-token',
        ]);
        Http::fake([
            'face.test/recognize' => Http::response([
                'status' => 'recognized',
                'laravel' => [
                    'result' => 'check_in',
                    'user' => ['name' => 'Test Employee'],
                ],
            ], 200),
        ]);

        $this->postJson('/api/attendance/scan-public', ['frames' => self::FRAMES])
            ->assertOk()
            ->assertJsonPath('status', 'recognized')
            ->assertJsonPath('name', 'Test Employee')
            ->assertJsonPath('result', 'check_in');

        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === 'http://face.test/recognize'
            && $request->hasHeader('X-Face-Secret', 'test-service-token')
            && count($request['frames']) === 5
        );
    }
}
