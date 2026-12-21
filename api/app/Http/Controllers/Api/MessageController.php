<?php

namespace App\Http\Controllers\Api;

use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MessageController extends ConversationController
{
    public function index(Request $request, string $conversationId): JsonResponse
    {
        $conversation = $this->conversation($conversationId);
        Gate::authorize('view', $conversation);

        $messages = Message::query()
            ->where('conversation_id', $conversation->id)
            ->cursorPaginate($this->limit($request));

        return $this->paginated($messages);
    }

    public function store(Request $request, string $conversationId): JsonResponse
    {
        $conversation = $this->conversation($conversationId);
        Gate::authorize('create', [Message::class, $this->workspace($conversation->workspace_id)]);

        $data = $request->validate([
            'content_md' => ['required', 'string', 'max:20000'],
            'content_json' => ['sometimes', 'nullable', 'array'],
            'stage' => ['sometimes', 'nullable', 'string', 'max:60'],
            'locale' => ['sometimes', 'string', 'max:8'],
        ]);

        $message = Message::create([
            'workspace_id' => $conversation->workspace_id,
            'conversation_id' => $conversation->id,
            'project_id' => $conversation->project_id,
            'role' => 'user',
            'content_md' => $data['content_md'],
            'content_json' => $data['content_json'] ?? null,
            'meta_json' => [
                'locale' => $data['locale'] ?? null,
            ],
        ]);

        $conversation->update([
            'last_message_at' => $message->created_at ?? now(),
            'stage' => $data['stage'] ?? $conversation->stage,
        ]);

        return $this->created($this->messageResource($message));
    }
}
