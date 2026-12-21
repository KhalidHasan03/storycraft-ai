<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_runs', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'conversation_id', true);
            $table->string('stage', 60);
            $table->string('agent_name', 60);
            S::enum($table, 'status', 'run_status', ['queued', 'running', 'validating', 'needs_repair', 'awaiting_approval', 'completed', 'failed', 'cancelled', 'failed_recoverable']);
            $table->string('idempotency_key', 120);
            S::jsonb($table, 'input_json');
            S::jsonb($table, 'output_json')->nullable();
            $table->string('output_artifact_type', 40)->nullable();
            $table->uuid('output_artifact_id')->nullable();
            $table->string('prompt_version', 80)->nullable();
            S::jsonb($table, 'model_profile_json')->nullable();
            S::jsonb($table, 'token_usage_json')->nullable();
            $table->string('error_code', 80)->nullable();
            $table->text('error_detail')->nullable();
            $table->integer('attempt')->default(1);
            S::timestampTz($table, 'started_at', true);
            S::timestampTz($table, 'finished_at', true);
            S::timestampsTz($table);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('conversation_id')->references('id')->on('conversations')->nullOnDelete();
            $table->unique(['workspace_id', 'idempotency_key']);
            $table->index(['project_id', 'created_at']);
            $table->index(['status', 'updated_at']);
        });
        S::finalizeEnum('agent_runs', 'status', 'run_status');

        Schema::create('workflow_checkpoints', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'project_id');
            S::foreignUuid($table, 'run_id');
            $table->string('graph_name', 80);
            $table->string('node_name', 80);
            S::jsonb($table, 'state_json');
            $table->integer('schema_version');
            S::timestampTz($table, 'created_at', false, true);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('run_id')->references('id')->on('agent_runs')->cascadeOnDelete();
            $table->index(['run_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_checkpoints');
        Schema::dropIfExists('agent_runs');
    }
};
