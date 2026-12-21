<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WorkspaceSettingsController extends Controller
{
    public function show(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('manageSettings', $workspace);

        return $this->success([
            'workspace_id' => $workspace->id,
            'settings' => $workspace->settings_json ?? [],
        ]);
    }

    public function update(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('manageSettings', $workspace);

        $data = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        $settings = array_replace_recursive($workspace->settings_json ?? [], $data['settings']);
        $workspace->update(['settings_json' => $settings]);

        return $this->success([
            'workspace_id' => $workspace->id,
            'settings' => $settings,
        ]);
    }
}
