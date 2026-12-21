<?php

namespace App\Http\Controllers\Api;

use App\Models\Scene;
use App\Models\Storyboard;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SceneController extends Controller
{
    public function show(Request $request, string $sceneId): JsonResponse
    {
        $scene = $this->scene($sceneId);
        Gate::authorize('view', $scene);

        $data = $scene->toArray();
        $data['shots'] = $scene->shots()->orderBy('shot_no')->get()->toArray();

        return $this->success($data);
    }

    public function update(Request $request, string $sceneId): JsonResponse
    {
        $scene = $this->scene($sceneId);
        Gate::authorize('update', $scene);

        $data = $request->validate([
            'duration_seconds' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'location' => ['sometimes', 'nullable', 'string'],
            'time_of_day' => ['sometimes', 'nullable', 'string', 'max:60'],
            'mood' => ['sometimes', 'nullable', 'string', 'max:80'],
            'summary' => ['sometimes', 'nullable', 'string'],
            'content_json' => ['sometimes', 'array'],
        ]);

        DB::transaction(function () use ($scene, $data, $request) {
            $scene->update($data);
            $storyboard = Storyboard::query()->whereKey($scene->storyboard_id)->lockForUpdate()->firstOrFail();

            if ($storyboard->status === 'approved') {
                $copy = $storyboard->toArray();
                unset($copy['id'], $copy['created_at'], $copy['updated_at']);
                $maxVersion = (int) (Storyboard::query()->where('project_id', $storyboard->project_id)->max('version') ?? 0);

                Storyboard::create(array_merge($copy, [
                    'version' => $maxVersion + 1,
                    'status' => 'draft',
                    'parent_version_id' => $storyboard->id,
                    'created_by' => $request->user()->id,
                    'approved_by' => null,
                    'approved_at' => null,
                ]));
            } else {
                $storyboard->touch();
            }
        });

        app(AuditLogger::class)->record($request, 'scene.updated', 'scene', $scene->id, $scene->workspace_id);

        return $this->success($scene->refresh()->toArray());
    }

    protected function scene(string $sceneId): Scene
    {
        return Scene::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($sceneId)
            ->firstOrFail();
    }
}
