<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        S::ensureExtensions();

        S::createEnum('workspace_role', ['owner', 'admin', 'editor', 'viewer']);
        S::createEnum('project_status', ['active', 'archived']);
        S::createEnum('language_mode', ['bn', 'en', 'mixed']);
        S::createEnum('artifact_status', ['draft', 'approved', 'stale', 'rejected']);
        S::createEnum('message_role', ['user', 'assistant', 'system', 'tool']);
        S::createEnum('run_status', ['queued', 'running', 'validating', 'needs_repair', 'awaiting_approval', 'completed', 'failed', 'cancelled', 'failed_recoverable']);
        S::createEnum('export_format', ['md', 'pdf', 'docx', 'json']);
        S::createEnum('job_status', ['queued', 'running', 'completed', 'failed', 'cancelled']);
        S::createEnum('prompt_target', ['character_image', 'scene_image', 'background', 'video', 'thumbnail']);
        S::createEnum('fact_status', ['active', 'superseded']);
    }

    public function down(): void
    {
        S::dropEnum('fact_status');
        S::dropEnum('prompt_target');
        S::dropEnum('job_status');
        S::dropEnum('export_format');
        S::dropEnum('run_status');
        S::dropEnum('message_role');
        S::dropEnum('artifact_status');
        S::dropEnum('language_mode');
        S::dropEnum('project_status');
        S::dropEnum('workspace_role');
    }
};
