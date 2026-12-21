<?php

namespace Tests;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeaders(['Origin' => 'http://localhost'])
            ->withoutMiddleware(VerifyCsrfToken::class);
    }

    protected function registerUser(array $overrides = []): array
    {
        $payload = array_merge([
            'name' => 'Test User',
            'email' => 'user'.fake()->unique()->numberBetween(1, 1000000).'@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'locale' => 'bn',
        ], $overrides);

        $response = $this->postJson('/api/v1/auth/register', $payload);
        $response->assertCreated();

        $user = User::query()->where('email', $payload['email'])->firstOrFail();
        $this->actingAs($user, 'sanctum');

        return [
            'user' => $user,
            'workspace' => Workspace::query()->where('owner_id', User::query()->where('email', $payload['email'])->value('id'))->firstOrFail(),
            'payload' => $payload,
        ];
    }

    protected function createProject(Workspace $workspace, array $overrides = []): Project
    {
        $response = $this->postJson('/api/v1/workspaces/'.$workspace->id.'/projects', array_merge([
            'title' => 'Test Project',
            'type' => 'short',
            'language_mode' => 'bn',
        ], $overrides));
        $response->assertCreated();

        return Project::query()->findOrFail($response->json('data.id'));
    }
}
