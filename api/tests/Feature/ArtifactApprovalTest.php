<?php

namespace Tests\Feature;

use App\Models\CanonFact;
use App\Models\User;
use App\Models\WorkspaceUser;
use Tests\TestCase;

class ArtifactApprovalTest extends TestCase
{
    public function test_approval_promotes_canon_and_edits_create_new_draft_version(): void
    {
        $registered = $this->registerUser(['email' => 'approver@example.test']);
        $project = $this->createProject($registered['workspace']);

        $brief = $this->postJson('/api/v1/projects/'.$project->id.'/briefs', [
            'content_json' => [
                'summary' => 'অফিসের জীবন',
                'facts' => [
                    ['fact_type' => 'rule', 'fact_key' => 'tone', 'fact_value_json' => ['value' => 'funny']],
                ],
            ],
            'content_md' => 'অফিসের জীবন নিয়ে গল্প',
        ])->assertCreated()->json('data');

        $this->postJson('/api/v1/briefs/'.$brief['id'].'/approve')
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.version', 1);

        $this->assertSame(1, CanonFact::query()->where('project_id', $project->id)->count());
        $this->getJson('/api/v1/projects/'.$project->id)
            ->assertJsonPath('data.current_brief_version_id', $brief['id']);

        $this->putJson('/api/v1/briefs/'.$brief['id'], [
            'content_json' => ['summary' => 'নতুন সংস্করণ'],
        ])->assertOk()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.parent_version_id', $brief['id']);
    }

    public function test_editor_cannot_approve(): void
    {
        $registered = $this->registerUser(['email' => 'owner-approve@example.test']);
        $project = $this->createProject($registered['workspace']);

        $brief = $this->postJson('/api/v1/projects/'.$project->id.'/briefs', [
            'content_json' => ['summary' => 'draft'],
        ])->assertCreated()->json('data');

        $editor = User::create([
            'name' => 'Editor',
            'email' => 'editor@example.test',
            'password_hash' => bcrypt('password123'),
            'locale' => 'en',
        ]);
        WorkspaceUser::create([
            'workspace_id' => $registered['workspace']->id,
            'user_id' => $editor->id,
            'role' => 'editor',
            'joined_at' => now(),
        ]);

        $this->actingAs($editor, 'sanctum')
            ->postJson('/api/v1/briefs/'.$brief['id'].'/approve')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');
    }
}
