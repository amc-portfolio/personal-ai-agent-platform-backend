<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    /**
     * Paginated current-user conversation list.
     */
    public function index(Request $request): JsonResponse
    {
        $conversations = $request->user()
            ->conversations()
            ->latest('updated_at')
            ->latest('id')
            ->paginate(25);

        return ApiResponse::paginated($conversations);
    }

    /**
     * Create a conversation; optional { "title": "..." }.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $conversation = $request->user()->conversations()->create($data);

        return ApiResponse::data($conversation->toSafeArray(), null, 201);
    }

    /**
     * Conversation metadata and paginated messages.
     */
    public function show(Request $request, string $conversation): JsonResponse
    {
        $model = $this->scopedConversation($request, $conversation);

        $messages = $model->messages()
            ->orderBy('id')
            ->paginate(50);

        return ApiResponse::data(
            [
                'conversation' => $model->toSafeArray(),
                'messages' => $messages->getCollection()->map
                    ->toSafeArray()
                    ->values(),
            ],
            [
                'current_page' => $messages->currentPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
                'last_page' => $messages->lastPage(),
            ]
        );
    }

    /**
     * Change safe metadata such as title.
     */
    public function update(Request $request, string $conversation): JsonResponse
    {
        $model = $this->scopedConversation($request, $conversation);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $model->update($data);

        return ApiResponse::data($model->toSafeArray());
    }

    /**
     * Delete/soft-delete only the caller's conversation.
     */
    public function destroy(Request $request, string $conversation): JsonResponse
    {
        $model = $this->scopedConversation($request, $conversation);
        $model->delete();

        return ApiResponse::data(['deleted' => true]);
    }

    /**
     * Every lookup is scoped to the authenticated user; other users'
     * records are indistinguishable from nonexistent ones (404).
     */
    protected function scopedConversation(Request $request, string $id): Conversation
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
}
