<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    use ApiResponse;

    /**
     * Display a paginated listing of reviews.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Review::query()->with(['user', 'product', 'order']);

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->input('product_id'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $reviews = $query->latest('id')->paginate((int) $request->input('per_page', 15));

        return $this->paginated($reviews, 'Daftar ulasan berhasil diambil.');
    }

    /**
     * Store a newly created review (only for completed orders, no duplicates).
     */
    public function store(StoreReviewRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $order = Order::query()->findOrFail($validated['order_id']);

            if ($order->status !== 'completed') {
                return $this->error('Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai (completed).', 422);
            }

            if ((int) $order->buyer_id !== (int) $validated['user_id']) {
                return $this->error('Hanya pembeli pada pesanan ini yang dapat memberikan ulasan.', 403);
            }

            $exists = Review::query()
                ->where('user_id', $validated['user_id'])
                ->where('order_id', $validated['order_id'])
                ->where('product_id', $validated['product_id'])
                ->exists();

            if ($exists) {
                return $this->error('Anda sudah memberikan ulasan untuk produk pada pesanan ini.', 409);
            }

            $review = Review::create($validated);

            return $this->success(
                $review->refresh()->load(['user', 'product', 'order']),
                'Ulasan berhasil disimpan.',
                201
            );
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menyimpan ulasan.');
        }
    }

    /**
     * Display the specified review.
     */
    public function show(Review $review): JsonResponse
    {
        return $this->success($review->load(['user', 'product', 'order']), 'Detail ulasan berhasil diambil.');
    }

    /**
     * Update the specified review.
     */
    public function update(UpdateReviewRequest $request, Review $review): JsonResponse
    {
        try {
            $review->update($request->validated());

            return $this->success($review->refresh()->load(['user', 'product', 'order']), 'Ulasan berhasil diperbarui.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memperbarui ulasan.');
        }
    }

    /**
     * Remove the specified review.
     */
    public function destroy(Review $review): JsonResponse
    {
        try {
            $review->delete();

            return $this->success(null, 'Ulasan berhasil dihapus.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menghapus ulasan.');
        }
    }
}
