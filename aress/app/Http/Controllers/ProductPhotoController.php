<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Requests\StoreProductPhotoRequest;
use App\Http\Requests\UpdateProductPhotoRequest;
use App\Models\ProductPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductPhotoController extends Controller
{
    use ApiResponse;

    /**
     * Display a paginated listing of product photos.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ProductPhoto::query()->with('product');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->input('product_id'));
        }

        $photos = $query->orderBy('sort_order')->latest('id')->paginate((int) $request->input('per_page', 15));

        return $this->paginated($photos, 'Daftar foto produk berhasil diambil.');
    }

    /**
     * Store a newly created product photo.
     */
    public function store(StoreProductPhotoRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $photo = DB::transaction(function () use ($validated) {
                if (! empty($validated['is_primary'])) {
                    ProductPhoto::where('product_id', $validated['product_id'])
                        ->update(['is_primary' => false]);
                }

                return ProductPhoto::create($validated);
            });

            return $this->success($photo->refresh()->load('product'), 'Foto produk berhasil ditambahkan.', 201);
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menambahkan foto produk.');
        }
    }

    /**
     * Display the specified product photo.
     */
    public function show(ProductPhoto $productPhoto): JsonResponse
    {
        return $this->success($productPhoto->load('product'), 'Detail foto produk berhasil diambil.');
    }

    /**
     * Update the specified product photo.
     */
    public function update(UpdateProductPhotoRequest $request, ProductPhoto $productPhoto): JsonResponse
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated, $productPhoto) {
                if (! empty($validated['is_primary'])) {
                    ProductPhoto::where('product_id', $productPhoto->product_id)
                        ->where('id', '!=', $productPhoto->id)
                        ->update(['is_primary' => false]);
                }

                $productPhoto->update($validated);
            });

            return $this->success($productPhoto->refresh()->load('product'), 'Foto produk berhasil diperbarui.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memperbarui foto produk.');
        }
    }

    /**
     * Remove the specified product photo.
     */
    public function destroy(ProductPhoto $productPhoto): JsonResponse
    {
        try {
            $productPhoto->delete();

            return $this->success(null, 'Foto produk berhasil dihapus.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menghapus foto produk.');
        }
    }
}
