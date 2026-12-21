<?php

namespace Tests\Feature;

use App\Models\CreativeBrief;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    public function test_cross_workspace_resources_are_not_accessible(): void
    {
        $owner = $this->registerUser(['email' => 'owner-a@example.test']);
        $project = $this->createProject($owner['workspace']);
        $brief = CreativeBrief::create([
            'workspace_id' => $project->workspace_id,
            'project_id' => $project->id,
            'version' => 1,
            'status' => 'draft',
            'content_json' => ['summary' => 'private'],
            'created_by' => $owner['user']->id,
        ]);

        $this->registerUser(['email' => 'owner-b@example.test']);

        $this->getJson('/api/v1/workspaces/'.$owner['workspace']->id)
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');

        $this->getJson('/api/v1/projects/'.$project->id)->assertNotFound();
        $this->getJson('/api/v1/briefs/'.$brief->id)->assertNotFound();

        $this->postJson('/api/v1/projects/'.$project->id.'/generate/brief', [
            'input' => ['idea_text' => 'steal'],
        ], ['Idempotency-Key' => 'cross-workspace'])->assertNotFound();

        $this->postJson('/api/v1/projects/'.$project->id.'/exports', [
            'format' => 'json',
            'artifact_refs' => [],
        ], ['Idempotency-Key' => 'cross-workspace-export'])->assertNotFound();
    }
}
