<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_register_me_and_logout_flow(): void
    {
        $registered = $this->registerUser([
            'name' => 'অনুপম',
            'email' => 'anupom@example.test',
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'অনুপম',
            'email' => 'anupom@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed');

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'anupom@example.test')
            ->assertJsonPath('data.workspaces.0.role', 'owner');

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_login_returns_session_and_rejects_bad_password(): void
    {
        $registered = $this->registerUser(['email' => 'login@example.test']);
        $this->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.user.id', $registered['user']->id);
    }

    public function test_stateful_mutations_require_csrf_token(): void
    {
        $this->app->instance('env', 'local');

        $this->withMiddleware(VerifyCsrfToken::class)
            ->withHeaders(['Origin' => 'http://localhost', 'X-CSRF-TOKEN' => ''])
            ->postJson('/api/v1/auth/register', [
                'name' => 'CSRF User',
                'email' => 'csrf@example.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertStatus(419);
    }

    public function test_health_endpoint_is_public(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok');
    }
}
