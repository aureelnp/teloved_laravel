<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Requests\StoreWishlistRequest;
use App\Http\Requests\UpdateWishlistRequest;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    use ApiResponse;

    /**
     * Display a paginated listing of wishlists.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Wishlist::query()->with(['user', 'product.category']);

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $wishlists = $query->latest('id')->paginate((int) $request->input('per_page', 15));

        return $this->paginated($wishlists, 'Daftar wishlist berhasil diambil.');
    }

    /**
     * Store a newly created wishlist item.
     */
    public function store(StoreWishlistRequest $request): JsonResponse
    {
        try {
            $wishlist = Wishlist::create($request->validated());

            return $this->success(
                $wishlist->refresh()->load(['user', 'product.category']),
                'Produk berhasil ditambahkan ke wishlist.',
                201
            );
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menambahkan wishlist.');
        }
    }

    /**
     * Display the specified wishlist item.
     */
    public function show(Wishlist $wishlist): JsonResponse
    {
        return $this->success(
            $wishlist->load(['user', 'product.category']),
            'Detail wishlist berhasil diambil.'
        );
    }

    /**
     * Update the specified wishlist item.
     */
    public function update(UpdateWishlistRequest $request, Wishlist $wishlist): JsonResponse
    {
        try {
            $wishlist->update($request->validated());

            return $this->success(
                $wishlist->refresh()->load(['user', 'product.category']),
                'Wishlist berhasil diperbarui.'
            );
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memperbarui wishlist.');
        }
    }

    /**
     * Remove the specified wishlist item.
     */
    public function destroy(Wishlist $wishlist): JsonResponse
    {
        try {
            $wishlist->delete();

            return $this->success(null, 'Produk berhasil dihapus dari wishlist.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menghapus wishlist.');
        }
    }
}
