<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The project pointer and artifact table are created in separate ordered
        // migrations to break their creation cycle. Add the FK once both exist.
        S::rawIndex('ALTER TABLE projects ADD CONSTRAINT projects_current_brief_version_fk FOREIGN KEY (current_brief_version_id) REFERENCES creative_briefs(id) ON DELETE SET NULL');

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            S::uuidPrimary($table);
            $table->string('tokenable_type');
            $table->uuid('tokenable_id');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            S::timestampsTz($table);
            $table->index(['tokenable_type', 'tokenable_id']);
        });

        S::rawIndex('CREATE INDEX IF NOT EXISTS projects_workspace_updated_idx ON projects (workspace_id, updated_at DESC)');
        S::rawIndex('CREATE INDEX IF NOT EXISTS conversations_project_updated_idx ON conversations (project_id, updated_at DESC)');
        S::rawIndex("CREATE UNIQUE INDEX canon_facts_active_unique ON canon_facts (project_id, fact_type, fact_key, coalesce(subject_id, '00000000-0000-0000-0000-000000000000')) WHERE status = 'active'");

        S::rawIndex('CREATE INDEX IF NOT EXISTS messages_project_created_idx ON messages (project_id, created_at DESC)');
        S::rawIndex('CREATE INDEX IF NOT EXISTS story_versions_content_md_trgm_idx ON story_versions USING gin (content_md gin_trgm_ops)');
        S::rawIndex('CREATE INDEX IF NOT EXISTS script_versions_content_md_trgm_idx ON script_versions USING gin (content_md gin_trgm_ops)');
        S::rawIndex('CREATE INDEX IF NOT EXISTS projects_title_trgm_idx ON projects USING gin (title gin_trgm_ops)');
        S::rawIndex("CREATE INDEX IF NOT EXISTS story_versions_fts_idx ON story_versions USING gin (to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(content_md, '')))");
        S::rawIndex("CREATE INDEX IF NOT EXISTS script_versions_fts_idx ON script_versions USING gin (to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(content_md, '')))");
        S::rawIndex("CREATE INDEX IF NOT EXISTS production_documents_fts_idx ON production_documents USING gin (to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(content_md, '')))");

    }

    public function down(): void
    {
        S::rawIndex('ALTER TABLE projects DROP CONSTRAINT IF EXISTS projects_current_brief_version_fk');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('password_reset_tokens');
    }
};
