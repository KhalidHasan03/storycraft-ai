<?php

namespace App\Http\Controllers\Api;

use App\Models\Character;
use App\Models\CharacterVersion;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CharacterController extends Controller
{
    public function index(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('viewAny', [Character::class, $this->workspace($project->workspace_id)]);

        $characters = Character::query()
            ->where('workspace_id', $project->workspace_id)
            ->where('project_id', $project->id)
            ->with('currentVersion')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->cursorPaginate($this->limit($request));

        return $this->paginated($characters);
    }

    public function store(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('create', [Character::class, $this->workspace($project->workspace_id)]);

        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'display_name' => ['required', 'string', 'max:120'],
            'profile_json' => ['required', 'array'],
            'portrait_prompt' => ['sometimes', 'nullable', 'string'],
            'voice_notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $character = DB::transaction(function () use ($project, $data, $request) {
            $character = Character::create([
                'workspace_id' => $project->workspace_id,
                'project_id' => $project->id,
                'slug' => $data['slug'],
                'display_name' => $data['display_name'],
                'is_active' => true,
            ]);

            $version = CharacterVersion::create([
                'workspace_id' => $project->workspace_id,
                'project_id' => $project->id,
                'character_id' => $character->id,
                'version' => 1,
                'status' => 'draft',
                'profile_json' => $data['profile_json'],
                'portrait_prompt' => $data['portrait_prompt'] ?? null,
                'voice_notes' => $data['voice_notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $character->update(['current_version_id' => $version->id]);

            return $character;
        });

        app(AuditLogger::class)->record($request, 'character.created', 'character', $character->id, $project->workspace_id);

        return $this->created($this->characterResource($character->refresh()));
    }

    public function show(Request $request, string $characterId): JsonResponse
    {
        $character = $this->character($characterId);
        Gate::authorize('view', $character);

        return $this->success($this->characterResource($character));
    }

    public function update(Request $request, string $characterId): JsonResponse
    {
        $character = $this->character($characterId);
        Gate::authorize('update', $character);

        $data = $request->validate([
            'display_name' => ['sometimes', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'profile_json' => ['sometimes', 'array'],
            'portrait_prompt' => ['sometimes', 'nullable', 'string'],
            'voice_notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $versionData = array_intersect_key($data, array_flip(['profile_json', 'portrait_prompt', 'voice_notes']));
        $characterData = array_intersect_key($data, array_flip(['display_name', 'is_active']));

        DB::transaction(function () use ($character, $characterData, $versionData, $request) {
            if ($characterData !== []) {
                $character->update($characterData);
            }

            if ($versionData !== []) {
                $current = $character->currentVersion;
                if ($current !== null && $current->status === 'approved') {
                    $current = $this->newVersion($current, $versionData, $request->user()->id);
                } elseif ($current !== null) {
                    $current->update($versionData);
                } else {
                    $current = CharacterVersion::create(array_merge([
                        'workspace_id' => $character->workspace_id,
                        'project_id' => $character->project_id,
                        'character_id' => $character->id,
                        'version' => 1,
                        'status' => 'draft',
                        'created_by' => $request->user()->id,
                    ], $versionData));
                }
                $character->update(['current_version_id' => $current->id]);
            }
        });

        app(AuditLogger::class)->record($request, 'character.updated', 'character', $character->id, $character->workspace_id);

        return $this->success($this->characterResource($character->refresh()));
    }

    public function versions(Request $request, string $characterId): JsonResponse
    {
        $character = $this->character($characterId);
        Gate::authorize('view', $character);

        return $this->paginated(
            CharacterVersion::query()->where('character_id', $character->id)->cursorPaginate($this->limit($request))
        );
    }

    public function storeVersion(Request $request, string $characterId): JsonResponse
    {
        $character = $this->character($characterId);
        Gate::authorize('create', [CharacterVersion::class, $this->workspace($character->workspace_id)]);

        $data = $request->validate([
            'profile_json' => ['required', 'array'],
            'portrait_prompt' => ['sometimes', 'nullable', 'string'],
            'voice_notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $previous = $character->currentVersion;
        $version = CharacterVersion::create(array_merge($data, [
            'workspace_id' => $character->workspace_id,
            'project_id' => $character->project_id,
            'character_id' => $character->id,
            'version' => $previous === null ? 1 : $previous->version + 1,
            'status' => 'draft',
            'parent_version_id' => $previous?->id,
            'created_by' => $request->user()->id,
        ]));
        $character->update(['current_version_id' => $version->id]);

        return $this->created($version->toArray());
    }

    public function showVersion(Request $request, string $versionId): JsonResponse
    {
        $version = $this->version($versionId);
        Gate::authorize('view', $version);

        return $this->success($version->toArray());
    }

    public function updateVersion(Request $request, string $versionId): JsonResponse
    {
        $version = $this->version($versionId);
        Gate::authorize('update', $version);

        $data = $request->validate([
            'profile_json' => ['sometimes', 'array'],
            'portrait_prompt' => ['sometimes', 'nullable', 'string'],
            'voice_notes' => ['sometimes', 'nullable', 'string'],
        ]);

        if ($version->status === 'approved') {
            $version = $this->newVersion($version, $data, $request->user()->id);
        } else {
            $version->update($data);
        }

        return $this->success($version->toArray());
    }

    public function approveVersion(Request $request, string $versionId): JsonResponse
    {
        $version = $this->version($versionId);
        Gate::authorize('approve', $version);

        $version = DB::transaction(function () use ($version, $request) {
            CharacterVersion::query()
                ->where('character_id', $version->character_id)
                ->where('status', 'approved')
                ->whereKeyNot($version->id)
                ->update(['status' => 'stale']);

            $version->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
            $version->character()->update(['current_version_id' => $version->id]);

            return $version->refresh();
        });

        app(AuditLogger::class)->record($request, 'character_version.approved', 'character_version', $version->id, $version->workspace_id);

        return $this->success($version->toArray());
    }

    protected function character(string $characterId): Character
    {
        return Character::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($characterId)
            ->firstOrFail();
    }

    protected function version(string $versionId): CharacterVersion
    {
        return CharacterVersion::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($versionId)
            ->firstOrFail();
    }

    private function newVersion(CharacterVersion $current, array $data, string $userId): CharacterVersion
    {
        $copy = $current->toArray();
        unset($copy['id'], $copy['created_at'], $copy['updated_at']);

        return CharacterVersion::create(array_merge($copy, $data, [
            'version' => $current->version + 1,
            'status' => 'draft',
            'parent_version_id' => $current->id,
            'created_by' => $userId,
            'approved_by' => null,
            'approved_at' => null,
        ]));
    }

    private function characterResource(Character $character): array
    {
        return [
            'id' => $character->id,
            'workspace_id' => $character->workspace_id,
            'project_id' => $character->project_id,
            'slug' => $character->slug,
            'display_name' => $character->display_name,
            'current_version_id' => $character->current_version_id,
            'current_version' => $character->currentVersion?->toArray(),
            'is_active' => $character->is_active,
            'created_at' => $character->created_at?->toISOString(),
            'updated_at' => $character->updated_at?->toISOString(),
        ];
    }
}
