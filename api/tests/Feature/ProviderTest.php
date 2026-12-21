<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProviderTest extends TestCase
{
    public function test_provider_secrets_are_write_only_and_license_stays_unverified(): void
    {
        $registered = $this->registerUser();
        $workspaceId = $registered['workspace']->id;

        $provider = $this->postJson('/api/v1/workspaces/'.$workspaceId.'/providers', [
            'provider' => 'ollama',
            'display_name' => 'Local',
            'config' => ['base_url' => 'http://ai-service:8000'],
            'secret' => 'super-secret-value',
            'is_enabled' => true,
        ])->assertCreated()->assertJsonPath('data.license_status', 'unverified')
            ->assertJsonPath('data.secret_last4', 'alue')
            ->assertJsonMissing(['super-secret-value'])
            ->assertJsonMissing(['encrypted_secret'])
            ->json('data');

        $this->patchJson('/api/v1/providers/'.$provider['id'], [
            'secret' => 'rotated-secret',
            'license_status' => 'verified',
        ])->assertOk()
            ->assertJsonPath('data.license_status', 'unverified')
            ->assertJsonPath('data.secret_last4', 'cret');

        $this->postJson('/api/v1/providers/'.$provider['id'].'/test')
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'provider_unavailable');
    }
}
