<?php

namespace App\Http\Controllers\Api;

use App\Models\CanonFact;
use App\Models\CreativeBrief;
use App\Models\GeneratedPrompt;
use App\Models\ProductionDocument;
use App\Models\Scene;
use App\Models\ScriptVersion;
use App\Models\Shot;
use App\Models\Storyboard;
use App\Models\StoryVersion;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ArtifactController extends Controller
{
    private const RESOURCES = [
        'briefs' => CreativeBrief::class,
        'stories' => StoryVersion::class,
        'scripts' => ScriptVersion::class,
        'storyboards' => Storyboard::class,
        'prompts' => GeneratedPrompt::class,
        'documents' => ProductionDocument::class,
    ];

    public function index(Request $request, string $projectId, string $resource): JsonResponse
    {
        $modelClass = $this->modelClass($resource);
        $project = $this->project($projectId);
        Gate::authorize('viewAny', [$modelClass, $this->workspace($project->workspace_id)]);

        $query = $modelClass::query()
            ->where('workspace_id', $project->workspace_id)
            ->where('project_id', $project->id);

        if ($request->filled('status')) {
            $status = $request->validate(['status' => ['in:draft,approved,stale,rejected']])['status'];
            $query->where('status', $status);
        }

        return $this->paginated($query->orderByDesc('version')->orderByDesc('id')->cursorPaginate($this->limit($request)));
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        $artifact = $this->artifact($resource, $id);
        Gate::authorize('view', $artifact);

        $data = $artifact->toArray();
        if ($resource === 'storyboards') {
            $scenes = Scene::query()->where('storyboard_id', $artifact->id)->orderBy('scene_no')->get();
            $data['scenes'] = $scenes->map(function (Scene $scene) {
                $sceneData = $scene->toArray();
                $sceneData['shots'] = Shot::query()->where('scene_id', $scene->id)->orderBy('shot_no')->get()->toArray();

                return $sceneData;
            })->all();
        }

        return $this->success($data);
    }

    public function store(Request $request, string $projectId, string $resource): JsonResponse
    {
        $modelClass = $this->modelClass($resource);
        $project = $this->project($projectId);
        Gate::authorize('create', [$modelClass, $this->workspace($project->workspace_id)]);

        $data = $this->validateArtifact($request, $resource, false);
        $version = ((int) ($modelClass::query()->where('project_id', $project->id)->max('version') ?? 0)) + 1;

        $artifact = $modelClass::create(array_merge($data, [
            'workspace_id' => $project->workspace_id,
            'project_id' => $project->id,
            'version' => $version,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]));

        app(AuditLogger::class)->record($request, 'artifact.version_created', $resource, $artifact->id, $project->workspace_id, [
            'version' => $version,
        ]);

        return $this->created($artifact->toArray());
    }

    public function update(Request $request, string $resource, string $id): JsonResponse
    {
        $artifact = $this->artifact($resource, $id);
        Gate::authorize('update', $artifact);

        $data = $this->validateArtifact($request, $resource, true);

        if ($artifact->status === 'approved') {
            $updated = $this->newDraftVersion($artifact, $data, $request->user()->id);
        } else {
            $artifact->update($data);
            $updated = $artifact->refresh();
        }

        app(AuditLogger::class)->record($request, 'artifact.version_updated', $resource, $updated->id, $updated->workspace_id);

        return $this->success($updated->toArray());
    }

    public function approve(Request $request, string $resource, string $id): JsonResponse
    {
        $artifact = $this->artifact($resource, $id);
        Gate::authorize('approve', $artifact);

        $artifact = DB::transaction(function () use ($artifact, $request, $resource) {
            $modelClass = $this->modelClass($resource);
            $modelClass::query()
                ->where('workspace_id', $artifact->workspace_id)
                ->where('project_id', $artifact->project_id)
                ->where('status', 'approved')
                ->whereKeyNot($artifact->id)
                ->update(['status' => 'stale']);

            $artifact->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            if ($resource === 'briefs') {
                $artifact->project()->update(['current_brief_version_id' => $artifact->id]);
                $this->markDownstreamStale($artifact->project_id);
                $this->recordCanonFacts($artifact);
            }

            if ($resource === 'stories' || $resource === 'scripts' || $resource === 'storyboards') {
                $this->markDownstreamStale($artifact->project_id, $resource);
            }

            return $artifact->refresh();
        });

        app(AuditLogger::class)->record($request, 'artifact.approved', $resource, $artifact->id, $artifact->workspace_id, [
            'version' => $artifact->version,
        ]);

        return $this->success($artifact->toArray());
    }

    protected function artifact(string $resource, string $id): Model
    {
        $modelClass = $this->modelClass($resource);

        return $modelClass::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($id)
            ->firstOrFail();
    }

    protected function modelClass(string $resource): string
    {
        $modelClass = self::RESOURCES[$resource] ?? null;
        if ($modelClass === null) {
            throw new NotFoundHttpException('Unknown artifact resource.');
        }

        return $modelClass;
    }

    private function validateArtifact(Request $request, string $resource, bool $partial): array
    {
        $required = fn (...$rules) => $partial ? array_merge(['sometimes'], $rules) : $rules;

        $rules = match ($resource) {
            'briefs' => [
                'content_json' => $required('required', 'array'),
                'content_md' => ['sometimes', 'nullable', 'string'],
            ],
            'stories' => [
                'title' => $required('required', 'string', 'max:200'),
                'logline' => $required('required', 'string'),
                'content_json' => $required('required', 'array'),
                'content_md' => ['sometimes', 'nullable', 'string'],
            ],
            'scripts' => [
                'title' => $required('required', 'string', 'max:200'),
                'format' => $required('required', 'string', 'max:40'),
                'language_mode' => $required('required', 'in:bn,en,mixed'),
                'content_json' => $required('required', 'array'),
                'content_md' => ['sometimes', 'nullable', 'string'],
            ],
            'storyboards' => [
                'title' => $required('required', 'string', 'max:200'),
                'content_json' => $required('required', 'array'),
                'script_version_id' => ['sometimes', 'nullable', 'uuid'],
            ],
            'prompts' => [
                'source_artifact_type' => $required('required', 'string', 'max:40'),
                'source_artifact_id' => $required('required', 'uuid'),
                'target' => $required('required', 'in:character_image,scene_image,background,video,thumbnail'),
                'title' => $required('required', 'string', 'max:200'),
                'prompt_text' => $required('required', 'string'),
                'negative_prompt' => ['sometimes', 'nullable', 'string'],
                'scene_id' => ['sometimes', 'nullable', 'uuid'],
                'character_id' => ['sometimes', 'nullable', 'uuid'],
                'provider_hint' => ['sometimes', 'nullable', 'string', 'max:60'],
                'meta_json' => ['sometimes', 'array'],
            ],
            'documents' => [
                'doc_type' => $required('required', 'string', 'max:60'),
                'title' => $required('required', 'string', 'max:200'),
                'content_json' => $required('required', 'array'),
                'content_md' => $required('required', 'string'),
            ],
            default => [],
        };

        return $request->validate($rules);
    }

    private function newDraftVersion(Model $artifact, array $data, string $userId): Model
    {
        $modelClass = get_class($artifact);
        $maxVersion = (int) ($modelClass::query()->where('project_id', $artifact->project_id)->max('version') ?? 0);

        return DB::transaction(function () use ($artifact, $data, $userId, $maxVersion, $modelClass) {
            $copy = $artifact->toArray();
            unset($copy['id'], $copy['created_at'], $copy['updated_at']);

            return $modelClass::create(array_merge($copy, $data, [
                'version' => $maxVersion + 1,
                'status' => 'draft',
                'parent_version_id' => $artifact->id,
                'source_run_id' => null,
                'created_by' => $userId,
                'approved_by' => null,
                'approved_at' => null,
            ]));
        });
    }

    private function markDownstreamStale(string $projectId, string $from = 'briefs'): void
    {
        $sequence = ['briefs', 'stories', 'scripts', 'storyboards', 'prompts', 'documents'];
        $index = array_search($from, $sequence, true);
        $downstream = array_slice($sequence, $index === false ? 0 : $index + 1);

        foreach ($downstream as $resource) {
            $modelClass = $this->modelClass($resource);
            $modelClass::query()
                ->where('project_id', $projectId)
                ->where('status', 'approved')
                ->update(['status' => 'stale']);
        }
    }

    private function recordCanonFacts(Model $artifact): void
    {
        $facts = $artifact->content_json['facts'] ?? [];
        if (! is_array($facts)) {
            return;
        }

        foreach ($facts as $fact) {
            if (! is_array($fact) || ! isset($fact['fact_key'], $fact['fact_value_json'])) {
                continue;
            }

            CanonFact::create([
                'workspace_id' => $artifact->workspace_id,
                'project_id' => $artifact->project_id,
                'fact_type' => $fact['fact_type'] ?? 'rule',
                'subject_type' => $fact['subject_type'] ?? null,
                'subject_id' => $fact['subject_id'] ?? null,
                'fact_key' => $fact['fact_key'],
                'fact_value_json' => $fact['fact_value_json'],
                'source_artifact_type' => 'brief',
                'source_artifact_id' => $artifact->id,
                'status' => 'active',
                'version' => 1,
            ]);
        }
    }
}
