<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class WorkAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private function actor(User $user): static
    {
        return $this->withHeaders(['Cookie' => 'token=' . JWTAuth::fromUser($user)]);
    }

    private function projectFor(User $lead, Department $department): Project
    {
        $project = Project::create([
            'name' => 'Attachment test project',
            'description' => 'Test',
            'lead_id' => $lead->id,
            'start_date' => '2026-12-01',
            'due_date' => '2026-12-31',
        ]);
        $project->departments()->attach($department->id);
        $project->members()->attach($lead->id);

        return $project;
    }

    public function test_project_attachment_is_private_and_downloadable_by_project_viewers(): void
    {
        Storage::fake('local');
        $hr = User::factory()->create(['role' => 'hr', 'is_supervisor' => true]);
        $department = Department::factory()->create(['head_id' => null]);
        $project = $this->projectFor($hr, $department);

        $response = $this->actor($hr)->post(
            "/api/projects/{$project->id}/attachments",
            ['file' => UploadedFile::fake()->image('brief.png')]
        );

        $response->assertCreated()
            ->assertJsonPath('original_name', 'brief.png')
            ->assertJsonPath('mime_type', 'image/png');

        $attachment = $response->json();
        $this->assertNotEmpty($attachment['preview_url']);
        $this->assertCount(1, Storage::disk('local')->allFiles("work-attachments/projects/{$project->id}"));
        $this->actor($hr)->get("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('attachments.0.id', $attachment['id']);

        $this->actor($hr)->get($attachment['download_url'])->assertDownload('brief.png');
        $this->actor($hr)->get($attachment['preview_url'])->assertOk();

        $other = User::factory()->create(['role' => 'employee']);
        $this->actor($other)->get($attachment['download_url'])->assertForbidden();
        $this->actor($other)->post(
            "/api/projects/{$project->id}/attachments",
            ['file' => UploadedFile::fake()->image('unauthorized.png')]
        )->assertForbidden();
    }

    public function test_task_assignee_can_upload_a_file_to_their_task(): void
    {
        Storage::fake('local');
        $hr = User::factory()->create(['role' => 'hr', 'is_supervisor' => true]);
        $assignee = User::factory()->create(['role' => 'employee']);
        $department = Department::factory()->create(['head_id' => null]);
        $project = $this->projectFor($hr, $department);
        $project->members()->attach($assignee->id);
        $task = Task::create([
            'project_id' => $project->id,
            'title' => 'Attach task file',
            'assignee_id' => $assignee->id,
            'due_date' => '2026-12-15',
        ]);

        $response = $this->actor($assignee)->post(
            "/api/tasks/{$task->id}/attachments",
            ['file' => UploadedFile::fake()->create('notes.pdf', 64, 'application/pdf')]
        );

        $response->assertCreated()
            ->assertJsonPath('original_name', 'notes.pdf')
            ->assertJsonPath('preview_url', null);
        $this->actor($hr)->get("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('tasks.0.attachments.0.id', $response->json('id'));
        $this->actor($assignee)->get($response->json('download_url'))->assertDownload('notes.pdf');
    }

    public function test_upload_rejects_unapproved_file_types(): void
    {
        Storage::fake('local');
        $hr = User::factory()->create(['role' => 'hr', 'is_supervisor' => true]);
        $department = Department::factory()->create(['head_id' => null]);
        $project = $this->projectFor($hr, $department);

        $this->actor($hr)->post(
            "/api/projects/{$project->id}/attachments",
            ['file' => UploadedFile::fake()->create('run.php', 2, 'application/x-php')]
        )->assertUnprocessable();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
