<?php

namespace App\Http\Controllers\Api;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConversationController extends Controller
{
    public function index(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('view', $project);

        $conversations = Conversation::query()
            ->where('workspace_id', $project->workspace_id)
            ->where('project_id', $project->id)
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->cursorPaginate($this->limit($request));

        return $this->paginated($conversations);
    }

    public function store(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('create', [Conversation::class, $this->workspace($project->workspace_id)]);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'stage' => ['sometimes', 'nullable', 'string', 'max:60'],
        ]);

        $conversation = Conversation::create([
            'workspace_id' => $project->workspace_id,
            'project_id' => $project->id,
            'title' => $data['title'] ?? 'New conversation',
            'stage' => $data['stage'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return $this->created($this->resource($conversation));
    }

    public function show(Request $request, string $conversationId): JsonResponse
    {
        $conversation = $this->conversation($conversationId);
        Gate::authorize('view', $conversation);

        $messages = Message::query()
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->reverse()
            ->values();

        return $this->success(array_merge($this->resource($conversation), [
            'recent_messages' => $messages->map(fn (Message $message) => $this->messageResource($message))->all(),
        ]));
    }

    protected function conversation(string $conversationId): Conversation
    {
        return Conversation::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($conversationId)
            ->firstOrFail();
    }

    protected function messageResource(Message $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content_md' => $message->content_md,
            'content_json' => $message->content_json,
            'token_est' => $message->token_est,
            'meta_json' => $message->meta_json,
            'created_at' => $message->created_at?->toISOString(),
        ];
    }

    private function resource(Conversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'workspace_id' => $conversation->workspace_id,
            'project_id' => $conversation->project_id,
            'title' => $conversation->title,
            'stage' => $conversation->stage,
            'last_message_at' => $conversation->last_message_at?->toISOString(),
            'created_at' => $conversation->created_at?->toISOString(),
            'updated_at' => $conversation->updated_at?->toISOString(),
        ];
    }
}
