<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Task;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * Persist a user message and create a pending task.
     *
     * Phase 1 scope: the message is durable and a task is created in
     * `pending` state. Queue execution, streaming events and cancellation
     * are implemented in Phase 3 (docs/DEVELOPMENT_ROADMAP.md); the events
     * endpoint is intentionally not yet routable.
     */
    public function store(Request $request, string $conversation): JsonResponse
    {
        $data = $request->validate([
            'content' => [
                'required',
                'string',
                'max:'.(int) config('app.message_max_chars', 20000),
            ],
        ]);

        // Server-controlled role: only "user" can come from the client.
        $message = $this->scopedConversation($request, $conversation)
            ->messages()
            ->create([
                'role' => Message::ROLES[0],
                'content' => $data['content'],
            ]);

        $task = Task::create([
            'user_id' => $request->user()->id,
            'conversation_id' => $message->conversation_id,
            'status' => 'pending',
            'summary' => $this->truncate($data['content'], 280),
        ]);

        return ApiResponse::data([
            'message' => $message->toSafeArray(),
            'task' => [
                'id' => $task->id,
                'status' => $task->status,
                'status_url' => '/api/v1/tasks/'.$task->id,
            ],
        ], null, 202);
    }

    /**
     * Scope a conversation to the caller or 404 (never leak existence).
     */
    protected function scopedConversation(Request $request, string $id)
    {
        $conversation = $request->user()
            ->conversations()
            ->whereKey($id)
            ->first();

        if ($conversation === null) {
            abort(404);
        }

        return $conversation;
    }

    protected function truncate(string $value, int $limit): string
    {
        return mb_strlen($value) <= $limit ? $value : mb_substr($value, 0, $limit).'…';
    }
}
