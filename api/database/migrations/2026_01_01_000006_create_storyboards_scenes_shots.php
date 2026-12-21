<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storyboards', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'script_version_id', true);
            $table->integer('version');
            S::enum($table, 'status', 'artifact_status', ['draft', 'approved', 'stale', 'rejected'])->default('draft');
            $table->string('title', 200);
            S::jsonb($table, 'content_json');
            S::foreignUuid($table, 'source_run_id', true);
            S::foreignUuid($table, 'created_by', true);
            S::foreignUuid($table, 'approved_by', true);
            S::timestampTz($table, 'approved_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('script_version_id')->references('id')->on('script_versions')->nullOnDelete();
            $table->foreign('source_run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['project_id', 'version']);
        });
        S::finalizeEnum('storyboards', 'status', 'artifact_status', 'draft');

        Schema::create('scenes', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'storyboard_id');
            $table->integer('scene_no');
            $table->integer('duration_seconds')->nullable();
            $table->text('location')->nullable();
            $table->string('time_of_day', 60)->nullable();
            $table->string('mood', 80)->nullable();
            $table->text('summary')->nullable();
            S::jsonb($table, 'content_json');
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('storyboard_id')->references('id')->on('storyboards')->cascadeOnDelete();
            $table->unique(['storyboard_id', 'scene_no']);
        });
        S::check('scenes', 'scenes_duration_seconds_check', 'duration_seconds > 0');

        Schema::create('shots', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'scene_id');
            $table->integer('shot_no');
            $table->string('camera_shot', 60)->nullable();
            $table->string('camera_move', 60)->nullable();
            $table->integer('duration_seconds')->nullable();
            S::jsonb($table, 'content_json');
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('scene_id')->references('id')->on('scenes')->cascadeOnDelete();
            $table->unique(['scene_id', 'shot_no']);
        });
        S::check('shots', 'shots_duration_seconds_check', 'duration_seconds > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('shots');
        Schema::dropIfExists('scenes');
        Schema::dropIfExists('storyboards');
    }
};
