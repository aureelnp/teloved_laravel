<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Requests\UpdateMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    use ApiResponse;

    /**
     * Display a paginated listing of messages.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Message::query()->with(['conversation', 'sender']);

        if ($request->filled('conversation_id')) {
            $query->where('conversation_id', $request->input('conversation_id'));
        }

        $messages = $query->oldest('id')->paginate((int) $request->input('per_page', 30));

        return $this->paginated($messages, 'Daftar pesan berhasil diambil.');
    }

    /**
     * Store a newly created message (validates sender is participant).
     */
    public function store(StoreMessageRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $conversation = Conversation::query()->findOrFail($validated['conversation_id']);
            $senderId = (int) $validated['sender_id'];

            if ($senderId !== (int) $conversation->buyer_id && $senderId !== (int) $conversation->seller_id) {
                return $this->error('Pengirim bukan peserta dalam percakapan ini.', 403);
            }

            $message = Message::create($validated);

            return $this->success(
                $message->refresh()->load('sender'),
                'Pesan berhasil dikirim.',
                201
            );
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal mengirim pesan.');
        }
    }

    /**
     * Display the specified message.
     */
    public function show(Message $message): JsonResponse
    {
        return $this->success($message->load(['conversation', 'sender']), 'Detail pesan berhasil diambil.');
    }

    /**
     * Update the specified message (edit body or mark as read).
     */
    public function update(UpdateMessageRequest $request, Message $message): JsonResponse
    {
        try {
            $message->update($request->validated());

            return $this->success(
                $message->refresh()->load(['conversation', 'sender']),
                'Pesan berhasil diperbarui.'
            );
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memperbarui pesan.');
        }
    }

    /**
     * Remove the specified message.
     */
    public function destroy(Message $message): JsonResponse
    {
        try {
            $message->delete();

            return $this->success(null, 'Pesan berhasil dihapus.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menghapus pesan.');
        }
    }
}
