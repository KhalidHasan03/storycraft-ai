<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canon_facts', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->string('fact_type', 40);
            $table->string('subject_type', 40)->nullable();
            $table->uuid('subject_id')->nullable();
            $table->string('fact_key', 120);
            S::jsonb($table, 'fact_value_json');
            $table->string('source_artifact_type', 40)->nullable();
            $table->uuid('source_artifact_id')->nullable();
            S::enum($table, 'status', 'fact_status', ['active', 'superseded'])->default('active');
            $table->integer('version')->default(1);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->index(['project_id', 'fact_type', 'status']);
        });
        S::finalizeEnum('canon_facts', 'status', 'fact_status', 'active');

        Schema::create('prompt_templates', function (Blueprint $table) {
            S::uuidPrimary($table);
            $table->string('key', 120);
            $table->string('agent', 60);
            $table->string('locale', 8);
            $table->integer('version');
            $table->text('body_md');
            $table->integer('schema_version');
            $table->boolean('is_active')->default(true);
            S::timestampsTz($table);
            $table->unique(['key', 'version']);
        });

        Schema::create('generated_prompts', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->string('source_artifact_type', 40);
            $table->uuid('source_artifact_id');
            S::foreignUuid($table, 'scene_id', true);
            S::foreignUuid($table, 'character_id', true);
            S::enum($table, 'target', 'prompt_target', ['character_image', 'scene_image', 'background', 'video', 'thumbnail']);
            $table->string('provider_hint', 60)->nullable();
            $table->string('title', 200);
            $table->text('prompt_text');
            $table->text('negative_prompt')->nullable();
            S::jsonb($table, 'meta_json');
            $table->integer('version');
            S::enum($table, 'status', 'artifact_status', ['draft', 'approved', 'stale', 'rejected'])->default('draft');
            S::foreignUuid($table, 'source_run_id', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('scene_id')->references('id')->on('scenes')->nullOnDelete();
            $table->foreign('character_id')->references('id')->on('characters')->nullOnDelete();
            $table->foreign('source_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->index(['project_id', 'target']);
            $table->index(['project_id', 'source_artifact_id']);
        });
        S::finalizeEnum('generated_prompts', 'target', 'prompt_target');
        S::finalizeEnum('generated_prompts', 'status', 'artifact_status', 'draft');

        Schema::create('production_documents', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->string('doc_type', 60);
            $table->string('title', 200);
            $table->integer('version');
            S::enum($table, 'status', 'artifact_status', ['draft', 'approved', 'stale', 'rejected'])->default('draft');
            S::jsonb($table, 'content_json');
            $table->text('content_md')->nullable();
            S::foreignUuid($table, 'source_run_id', true);
            S::foreignUuid($table, 'created_by', true);
            S::foreignUuid($table, 'approved_by', true);
            S::timestampTz($table, 'approved_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('source_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['project_id', 'doc_type', 'version']);
        });
        S::finalizeEnum('production_documents', 'status', 'artifact_status', 'draft');
    }

    public function down(): void
    {
        Schema::dropIfExists('production_documents');
        Schema::dropIfExists('generated_prompts');
        Schema::dropIfExists('prompt_templates');
        Schema::dropIfExists('canon_facts');
    }
};
