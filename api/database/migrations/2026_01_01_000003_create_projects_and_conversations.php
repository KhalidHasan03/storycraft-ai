<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            $table->string('title', 200);
            $table->string('slug', 140);
            $table->string('type', 40);
            S::enum($table, 'language_mode', 'language_mode', ['bn', 'en', 'mixed'])->default('bn');
            S::enum($table, 'status', 'project_status', ['active', 'archived'])->default('active');
            S::foreignUuid($table, 'current_brief_version_id', true);
            S::foreignUuid($table, 'created_by');
            S::timestampTz($table, 'deleted_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
            $table->unique(['workspace_id', 'slug']);
            $table->index(['workspace_id', 'updated_at']);
        });
        S::finalizeEnum('projects', 'language_mode', 'language_mode', 'bn');
        S::finalizeEnum('projects', 'status', 'project_status', 'active');

        Schema::create('conversations', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            $table->string('title', 200);
            $table->string('stage', 60)->nullable();
            S::foreignUuid($table, 'created_by');
            S::timestampTz($table, 'last_message_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
            $table->index(['project_id', 'updated_at']);
        });

        Schema::create('messages', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'conversation_id');
            S::foreignUuid($table, 'project_id');
            S::enum($table, 'role', 'message_role', ['user', 'assistant', 'system', 'tool']);
            $table->text('content_md');
            S::jsonb($table, 'content_json')->nullable();
            $table->integer('token_est')->nullable();
            S::jsonb($table, 'model_profile')->nullable();
            S::jsonb($table, 'meta_json')->default('{}');

            S::timestampTz($table, 'created_at', false, true);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->index(['conversation_id', 'created_at']);
            $table->index(['project_id', 'created_at']);
        });
        S::finalizeEnum('messages', 'role', 'message_role');
        S::check('messages', 'messages_token_est_check', 'token_est >= 0');

        Schema::create('conversation_summaries', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'conversation_id');
            $table->integer('version');
            $table->text('summary_text');
            S::foreignUuid($table, 'covers_message_until_id', true);
            $table->integer('token_est')->nullable();
            S::timestampTz($table, 'created_at', false, true);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
            $table->foreign('covers_message_until_id')->references('id')->on('messages')->nullOnDelete();
            $table->unique(['conversation_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_summaries');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('projects');
    }
};
