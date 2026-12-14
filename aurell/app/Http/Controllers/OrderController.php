<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    use ApiResponse;

    /**
     * Display a paginated listing of orders.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::query()->with(['buyer', 'seller', 'details.product', 'payment']);

        if ($request->filled('buyer_id')) {
            $query->where('buyer_id', $request->input('buyer_id'));
        }

        if ($request->filled('seller_id')) {
            $query->where('seller_id', $request->input('seller_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->latest('id')->paginate((int) $request->input('per_page', 15));

        return $this->paginated($orders, 'Daftar pesanan berhasil diambil.');
    }

    /**
     * Store a newly created order (Checkout with stock reservation).
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $order = DB::transaction(function () use ($validated) {
                $product = Product::query()->lockForUpdate()->findOrFail($validated['product_id']);

                if ($product->stock < $validated['quantity']) {
                    throw new \DomainException('Stok produk tidak mencukupi.');
                }

                if ($product->user_id && (int) $product->user_id === (int) $validated['buyer_id']) {
                    throw new \DomainException('Anda tidak dapat membeli produk milik sendiri.');
                }

                $sellerId = $product->user_id ?? $validated['buyer_id'];
                $unitPrice = (float) $product->price;
                $subtotal = $unitPrice * $validated['quantity'];

                $order = Order::create([
                    'buyer_id' => $validated['buyer_id'],
                    'seller_id' => $sellerId,
                    'order_number' => 'TLV-'.strtoupper(Str::random(8)),
                    'shipping_address' => $validated['shipping_address'],
                    'total_amount' => $subtotal,
                    'status' => 'pending',
                    'expired_at' => now()->addHours(24),
                ]);

                OrderDetail::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $validated['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);

                $product->decrement('stock', $validated['quantity']);

                return $order;
            });

            return $this->success(
                $order->refresh()->load(['buyer', 'seller', 'details.product', 'payment']),
                'Pesanan berhasil dibuat.',
                201
            );
        } catch (\DomainException $exception) {
            return $this->error($exception->getMessage(), 422);
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal membuat pesanan.');
        }
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order): JsonResponse
    {
        return $this->success(
            $order->load(['buyer', 'seller', 'details.product', 'payment', 'reviews']),
            'Detail pesanan berhasil diambil.'
        );
    }

    /**
     * Update the specified order status or shipping address.
     */
    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated, $order) {
                $lockedOrder = Order::query()->with('details')->lockForUpdate()->findOrFail($order->id);

                if (isset($validated['status'])) {
                    $newStatus = $validated['status'];
                    $currentStatus = $lockedOrder->status;

                    if ($newStatus === 'cancelled') {
                        if ($currentStatus !== 'pending') {
                            throw new \DomainException('Hanya pesanan berstatus pending yang dapat dibatalkan.');
                        }

                        foreach ($lockedOrder->details as $detail) {
                            Product::where('id', $detail->product_id)->increment('stock', $detail->quantity);
                        }
                    } elseif ($newStatus !== $currentStatus) {
                        $allowedTransitions = [
                            'pending' => ['paid', 'cancelled'],
                            'paid' => ['processing'],
                            'processing' => ['shipped'],
                            'shipped' => ['delivered', 'completed'],
                            'delivered' => ['completed'],
                            'completed' => [],
                            'cancelled' => [],
                        ];

                        if (! in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
                            throw new \DomainException("Perubahan status dari {$currentStatus} ke {$newStatus} tidak valid.");
                        }
                    }
                }

                $lockedOrder->update($validated);
            });

            return $this->success(
                $order->refresh()->load(['buyer', 'seller', 'details.product', 'payment']),
                'Pesanan berhasil diperbarui.'
            );
        } catch (\DomainException $exception) {
            return $this->error($exception->getMessage(), 422);
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memperbarui pesanan.');
        }
    }

    /**
     * Remove the specified order.
     */
    public function destroy(Order $order): JsonResponse
    {
        try {
            DB::transaction(function () use ($order) {
                if ($order->status === 'pending') {
                    foreach ($order->details as $detail) {
                        Product::where('id', $detail->product_id)->increment('stock', $detail->quantity);
                    }
                }
                $order->delete();
            });

            return $this->success(null, 'Pesanan berhasil dihapus.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menghapus pesanan.');
        }
    }
}
