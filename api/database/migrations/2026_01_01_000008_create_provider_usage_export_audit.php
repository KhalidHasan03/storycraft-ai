<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_provider_configs', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            $table->string('provider', 40);
            $table->string('display_name', 80);
            $table->boolean('is_enabled')->default(false);
            $table->boolean('is_default')->default(false);
            S::jsonb($table, 'config_json');
            $table->text('encrypted_secret')->nullable();
            $table->string('secret_last4', 8)->nullable();
            $table->string('license_status', 20)->default('unverified');
            S::foreignUuid($table, 'created_by', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['workspace_id', 'provider', 'display_name']);
        });

        Schema::create('usage_records', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id', true);
            S::foreignUuid($table, 'run_id', true);
            $table->string('provider', 40);
            $table->string('model', 120);
            $table->integer('prompt_tokens')->nullable();
            $table->integer('completion_tokens')->nullable();
            $table->integer('total_tokens')->nullable();
            $table->integer('latency_ms')->nullable();
            $table->decimal('estimated_cost_usd', 10, 4)->default(0);
            $table->boolean('measured')->default(false);
            S::jsonb($table, 'meta_json');
            S::timestampTz($table, 'created_at', false, true);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->foreign('run_id')->references('id')->on('agent_runs')->nullOnDelete();
            $table->index(['workspace_id', 'created_at']);
        });

        Schema::create('export_jobs', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'requested_by', true);
            S::enum($table, 'format', 'export_format', ['md', 'pdf', 'docx', 'json']);
            S::enum($table, 'status', 'job_status', ['queued', 'running', 'completed', 'failed', 'cancelled']);
            $table->string('idempotency_key', 120);
            S::jsonb($table, 'artifact_refs');
            S::jsonb($table, 'options_json');
            $table->string('file_disk', 40)->nullable();
            $table->text('file_path')->nullable();
            $table->string('file_name', 255)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('error_code', 80)->nullable();
            $table->text('error_detail')->nullable();
            S::timestampTz($table, 'expires_at', true);
            S::timestampTz($table, 'started_at', true);
            S::timestampTz($table, 'finished_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['workspace_id', 'idempotency_key']);
            $table->index(['project_id', 'created_at']);
        });
        S::finalizeEnum('export_jobs', 'format', 'export_format');
        S::finalizeEnum('export_jobs', 'status', 'job_status');

        Schema::create('audit_logs', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id', true);
            S::foreignUuid($table, 'actor_user_id', true);
            $table->string('action', 120);
            $table->string('entity_type', 60);
            $table->uuid('entity_id')->nullable();
            $table->string('request_id', 100)->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            S::jsonb($table, 'meta_json');
            S::timestampTz($table, 'created_at', false, true);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
            $table->foreign('actor_user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['workspace_id', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('export_jobs');
        Schema::dropIfExists('usage_records');
        Schema::dropIfExists('ai_provider_configs');
    }
};
