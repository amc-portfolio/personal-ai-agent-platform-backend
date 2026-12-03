<?php

namespace App\Http\Controllers\Api\V1;

use App\Ai\Agents\BasicAgent;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Task;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class MessageController extends Controller
{
    protected BasicAgent $agent;

    public function __construct(BasicAgent $agent)
    {
        $this->agent = $agent;
    }

    /**
     * Persist a user message, run the local AI agent, and store the response.
     *
     * Phase 2 scope: the agent runs synchronously within the request.
     * Background queue execution and streaming events arrive in Phase 3.
     *
     * If the model server is unavailable, the task is marked `failed` and a
     * graceful error is returned; the user message is still durable.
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

        $task->update(['status' => 'running']);

        $assistantContent = null;
        $toolCallsUsed = 0;
        $steps = 0;

        try {
            $history = $message->conversation->messages
                ->where('id', '!=', $message->id)
                ->sortBy('id')
                ->values()
                ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
                ->toArray();

            $result = $this->agent->run($data['content'], $history);

            $assistantContent = $result['content'];
            $toolCallsUsed = $result['tool_calls_used'];
            $steps = $result['steps'];

            // Persist the assistant response as a durable message.
            $assistantMessage = $message->conversation->messages()->create([
                'role' => Message::ROLES[1],
                'content' => $assistantContent,
            ]);

            $task->update([
                'status' => 'completed',
                'summary' => $this->truncate($assistantContent, 280),
            ]);

            return ApiResponse::data([
                'message' => $message->toSafeArray(),
                'assistant_message' => $assistantMessage->toSafeArray(),
                'task' => [
                    'id' => $task->id,
                    'status' => $task->status,
                    'status_url' => '/api/v1/tasks/'.$task->id,
                ],
                'agent' => [
                    'tool_calls_used' => $toolCallsUsed,
                    'steps' => $steps,
                ],
            ]);
        } catch (RuntimeException $e) {
            // Model server unavailable or agent execution failed.
            $task->update(['status' => 'failed']);

            return ApiResponse::error(
                'agent_unavailable',
                $e->getMessage(),
                503,
                ['task_id' => $task->id, 'task_status' => 'failed']
            );
        }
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
