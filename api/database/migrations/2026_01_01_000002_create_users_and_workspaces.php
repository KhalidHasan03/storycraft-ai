<?php

use App\Support\Schema as S;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            S::uuidPrimary($table);
            S::citext($table, 'email')->unique();
            $table->string('name', 120);
            $table->text('password_hash');
            $table->string('locale', 8)->default('bn');
            $table->text('avatar_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('remember_token', 100)->nullable();
            S::timestampTz($table, 'last_login_at', true);

            S::timestampsTz($table);
        });
        S::finalizeCitext('users', 'email');

        Schema::create('workspaces', function (Blueprint $table) {
            S::uuidPrimary($table);
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            S::foreignUuid($table, 'owner_id');
            S::jsonb($table, 'settings_json')->default('{}');

            S::timestampsTz($table);
            $table->foreign('owner_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('owner_id');
        });

        Schema::create('workspace_users', function (Blueprint $table) {
            S::foreignUuid($table, 'workspace_id');
            S::foreignUuid($table, 'user_id');
            S::enum($table, 'role', 'workspace_role', ['owner', 'admin', 'editor', 'viewer'])->default('editor');
            S::foreignUuid($table, 'invited_by', true);
            S::timestampTz($table, 'joined_at', false, true);
            $table->primary(['workspace_id', 'user_id']);
            $table->foreign('workspace_id')->references('id')->on('workspaces')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('invited_by')->references('id')->on('users')->nullOnDelete();
            $table->index('user_id');
        });
        S::finalizeEnum('workspace_users', 'role', 'workspace_role', 'editor');
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_users');
        Schema::dropIfExists('workspaces');
        Schema::dropIfExists('users');
    }
};
