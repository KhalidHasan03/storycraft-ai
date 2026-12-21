<?php

namespace App\Http\Controllers\Api;

use App\Models\AiProviderConfig;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;

class ProviderController extends Controller
{
    public function index(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('manageSettings', $workspace);

        $providers = AiProviderConfig::query()
            ->where('workspace_id', $workspace->id)
            ->cursorPaginate($this->limit($request));

        return $this->paginated($providers);
    }

    public function store(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('manageSettings', $workspace);

        $data = $request->validate([
            'provider' => ['required', 'string', 'max:40'],
            'display_name' => ['required', 'string', 'max:80'],
            'config' => ['required', 'array'],
            'secret' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'is_enabled' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $provider = AiProviderConfig::create([
            'workspace_id' => $workspace->id,
            'provider' => $data['provider'],
            'display_name' => $data['display_name'],
            'config_json' => $data['config'],
            'encrypted_secret' => isset($data['secret']) ? Crypt::encryptString($data['secret']) : null,
            'secret_last4' => isset($data['secret']) ? substr($data['secret'], -4) : null,
            'is_enabled' => $data['is_enabled'] ?? false,
            'is_default' => $data['is_default'] ?? false,
            'license_status' => 'unverified',
            'created_by' => $request->user()->id,
        ]);

        app(AuditLogger::class)->record($request, 'provider.created', 'ai_provider_config', $provider->id, $workspace->id);

        return $this->created($this->resource($provider));
    }

    public function update(Request $request, string $providerId): JsonResponse
    {
        $provider = $this->provider($providerId);
        Gate::authorize('update', $provider);

        $data = $request->validate([
            'display_name' => ['sometimes', 'string', 'max:80'],
            'config' => ['sometimes', 'array'],
            'secret' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'is_enabled' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $changes = [];
        foreach (['display_name', 'is_enabled', 'is_default'] as $field) {
            if (array_key_exists($field, $data)) {
                $changes[$field] = $data[$field];
            }
        }
        if (array_key_exists('config', $data)) {
            $changes['config_json'] = $data['config'];
        }
        if (array_key_exists('secret', $data)) {
            $changes['encrypted_secret'] = $data['secret'] === null ? null : Crypt::encryptString($data['secret']);
            $changes['secret_last4'] = $data['secret'] === null ? null : substr($data['secret'], -4);
        }
        $changes['license_status'] = 'unverified';

        $provider->update($changes);
        app(AuditLogger::class)->record($request, 'provider.updated', 'ai_provider_config', $provider->id, $provider->workspace_id, [
            'secret_rotated' => array_key_exists('secret', $data),
            'license_status' => 'unverified',
        ]);

        return $this->success($this->resource($provider->refresh()));
    }

    public function test(Request $request, string $providerId): JsonResponse
    {
        $provider = $this->provider($providerId);
        Gate::authorize('view', $provider);

        return $this->apiError('provider_unavailable', 'Provider connectivity is not verified in this phase.', 503, [
            ['provider' => $provider->provider, 'license_status' => $provider->license_status],
        ]);
    }

    protected function provider(string $providerId): AiProviderConfig
    {
        return AiProviderConfig::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($providerId)
            ->firstOrFail();
    }

    private function resource(AiProviderConfig $provider): array
    {
        return $provider->only([
            'id',
            'workspace_id',
            'provider',
            'display_name',
            'is_enabled',
            'is_default',
            'config_json',
            'secret_last4',
            'license_status',
            'created_at',
            'updated_at',
        ]);
    }
}
