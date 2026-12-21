<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkspaceUser;
use Tests\TestCase;

class WorkspaceProjectTest extends TestCase
{
    public function test_workspace_and_project_crud(): void
    {
        $this->registerUser();

        $workspace = $this->postJson('/api/v1/workspaces', [
            'name' => 'Studio',
            'settings' => ['default_locale' => 'bn'],
        ])->assertCreated()->json('data');

        $this->getJson('/api/v1/workspaces/'.$workspace['id'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Studio')
            ->assertJsonPath('data.role', 'owner');

        $project = $this->postJson('/api/v1/workspaces/'.$workspace['id'].'/projects', [
            'title' => 'অফিসের মজার দিন',
            'type' => 'youtube_shorts',
            'language_mode' => 'bn',
        ])->assertCreated()->json('data');

        $this->getJson('/api/v1/workspaces/'.$workspace['id'].'/projects?q=অফিস')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson('/api/v1/projects/'.$project['id'], ['status' => 'archived'])
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');

        $this->deleteJson('/api/v1/projects/'.$project['id'])->assertNoContent();
        $this->getJson('/api/v1/projects/'.$project['id'])->assertNotFound();
    }

    public function test_viewer_cannot_create_projects(): void
    {
        $owner = $this->registerUser(['email' => 'owner@example.test']);
        $viewer = User::create([
            'name' => 'Viewer',
            'email' => 'viewer@example.test',
            'password_hash' => bcrypt('password123'),
            'locale' => 'bn',
        ]);
        WorkspaceUser::create([
            'workspace_id' => $owner['workspace']->id,
            'user_id' => $viewer->id,
            'role' => 'viewer',
            'joined_at' => now(),
        ]);

        $project = $this->createProject($owner['workspace']);

        $this->actingAs($viewer, 'sanctum');

        $this->getJson('/api/v1/projects/'.$project->id)->assertOk();

        $this->postJson('/api/v1/workspaces/'.$owner['workspace']->id.'/projects', [
            'title' => 'Denied',
            'type' => 'short',
        ])->assertForbidden()->assertJsonPath('error.code', 'forbidden');
    }
}
