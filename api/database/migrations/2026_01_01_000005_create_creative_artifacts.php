<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creative_briefs', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->integer('version');
            S::enum($table, 'status', 'artifact_status', ['draft', 'approved', 'stale', 'rejected'])->default('draft');
            S::jsonb($table, 'content_json');
            $table->text('content_md')->nullable();
            S::foreignUuid($table, 'source_run_id', true);
            S::foreignUuid($table, 'parent_version_id', true);
            S::foreignUuid($table, 'created_by', true);
            S::foreignUuid($table, 'approved_by', true);
            S::timestampTz($table, 'approved_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('source_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['project_id', 'version']);
        });
        Schema::table('creative_briefs', function (Blueprint $table) {
            $table->foreign('parent_version_id')->references('id')->on('creative_briefs')->nullOnDelete();
        });
        S::finalizeEnum('creative_briefs', 'status', 'artifact_status', 'draft');

        Schema::table('projects', function (Blueprint $table) {
            $table->foreign('current_brief_version_id')->references('id')->on('creative_briefs')->nullOnDelete();
        });

        Schema::create('story_versions', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->integer('version');
            S::enum($table, 'status', 'artifact_status', ['draft', 'approved', 'stale', 'rejected'])->default('draft');
            $table->string('title', 200);
            $table->text('logline')->nullable();
            S::jsonb($table, 'content_json');
            $table->text('content_md')->nullable();
            S::foreignUuid($table, 'source_run_id', true);
            S::foreignUuid($table, 'parent_version_id', true);
            S::foreignUuid($table, 'created_by', true);
            S::foreignUuid($table, 'approved_by', true);
            S::timestampTz($table, 'approved_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('source_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['project_id', 'version']);
        });
        Schema::table('story_versions', function (Blueprint $table) {
            // PostgreSQL requires an explicit single-column unique key for this reference.
            $table->unique('id');
        });
        Schema::table('story_versions', function (Blueprint $table) {
            $table->foreign('parent_version_id')->references('id')->on('story_versions')->nullOnDelete();
        });
        S::finalizeEnum('story_versions', 'status', 'artifact_status', 'draft');

        Schema::create('script_versions', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->integer('version');
            S::enum($table, 'status', 'artifact_status', ['draft', 'approved', 'stale', 'rejected'])->default('draft');
            $table->string('title', 200);
            $table->string('format', 40);
            S::enum($table, 'language_mode', 'language_mode', ['bn', 'en', 'mixed'])->default('bn');
            S::jsonb($table, 'content_json');
            $table->text('content_md')->nullable();
            S::foreignUuid($table, 'source_run_id', true);
            S::foreignUuid($table, 'parent_version_id', true);
            S::foreignUuid($table, 'created_by', true);
            S::foreignUuid($table, 'approved_by', true);
            S::timestampTz($table, 'approved_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('source_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['project_id', 'version']);
        });
        Schema::table('script_versions', function (Blueprint $table) {
            $table->foreign('parent_version_id')->references('id')->on('script_versions')->nullOnDelete();
        });
        S::finalizeEnum('script_versions', 'status', 'artifact_status', 'draft');
        S::finalizeEnum('script_versions', 'language_mode', 'language_mode', 'bn');

        Schema::create('characters', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->string('slug', 120);
            $table->string('display_name', 120);
            S::foreignUuid($table, 'current_version_id', true);
            $table->boolean('is_active')->default(true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->unique(['project_id', 'slug']);
        });

        Schema::create('character_versions', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'character_id');
            $table->integer('version');
            S::enum($table, 'status', 'artifact_status', ['draft', 'approved', 'stale', 'rejected'])->default('draft');
            S::jsonb($table, 'profile_json');
            $table->text('portrait_prompt')->nullable();
            $table->text('voice_notes')->nullable();
            S::foreignUuid($table, 'source_run_id', true);
            S::foreignUuid($table, 'parent_version_id', true);
            S::foreignUuid($table, 'created_by', true);
            S::foreignUuid($table, 'approved_by', true);
            S::timestampTz($table, 'approved_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('character_id')->references('id')->on('characters')->cascadeOnDelete();
            $table->foreign('source_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['character_id', 'version']);
        });
        Schema::table('character_versions', function (Blueprint $table) {
            $table->foreign('parent_version_id')->references('id')->on('character_versions')->nullOnDelete();
        });
        S::finalizeEnum('character_versions', 'status', 'artifact_status', 'draft');

        Schema::table('characters', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('character_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropForeign(['current_version_id']);
        });
        Schema::dropIfExists('character_versions');
        Schema::dropIfExists('characters');
        Schema::dropIfExists('script_versions');
        Schema::dropIfExists('story_versions');
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['current_brief_version_id']);
        });
        Schema::dropIfExists('creative_briefs');
    }
};
