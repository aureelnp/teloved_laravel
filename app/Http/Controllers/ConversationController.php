<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Requests\StoreConversationRequest;
use App\Http\Requests\UpdateConversationRequest;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    use ApiResponse;

    /**
     * Display a paginated listing of conversations.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Conversation::query()->with(['buyer', 'seller', 'product', 'messages']);

        if ($request->filled('user_id')) {
            $userId = $request->input('user_id');
            $query->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)->orWhere('seller_id', $userId);
            });
        }

        $conversations = $query->latest('id')->paginate((int) $request->input('per_page', 15));

        return $this->paginated($conversations, 'Daftar percakapan berhasil diambil.');
    }

    /**
     * Store or retrieve an existing conversation between buyer and seller.
     */
    public function store(StoreConversationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $conversation = Conversation::firstOrCreate([
                'buyer_id' => $validated['buyer_id'],
                'seller_id' => $validated['seller_id'],
                'product_id' => $validated['product_id'] ?? null,
            ]);

            return $this->success(
                $conversation->refresh()->load(['buyer', 'seller', 'product', 'messages']),
                'Percakapan berhasil dibuat.',
                201
            );
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal membuat percakapan.');
        }
    }

    /**
     * Display the specified conversation with messages.
     */
    public function show(Conversation $conversation): JsonResponse
    {
        return $this->success(
            $conversation->load(['buyer', 'seller', 'product', 'messages.sender']),
            'Detail percakapan berhasil diambil.'
        );
    }

    /**
     * Update the specified conversation.
     */
    public function update(UpdateConversationRequest $request, Conversation $conversation): JsonResponse
    {
        try {
            $conversation->update($request->validated());

            return $this->success(
                $conversation->refresh()->load(['buyer', 'seller', 'product', 'messages']),
                'Percakapan berhasil diperbarui.'
            );
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memperbarui percakapan.');
        }
    }

    /**
     * Remove the specified conversation.
     */
    public function destroy(Conversation $conversation): JsonResponse
    {
        try {
            $conversation->delete();

            return $this->success(null, 'Percakapan berhasil dihapus.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menghapus percakapan.');
        }
    }
}
