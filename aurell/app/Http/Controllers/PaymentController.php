<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    use ApiResponse;

    /**
     * Display a paginated listing of payments.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::query()->with(['order.buyer', 'order.seller']);

        if ($request->filled('order_id')) {
            $query->where('order_id', $request->input('order_id'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        $payments = $query->latest('id')->paginate((int) $request->input('per_page', 15));

        return $this->paginated($payments, 'Daftar pembayaran berhasil diambil.');
    }

    /**
     * Store a newly created payment and sync order status if paid.
     */
    public function store(StorePaymentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $payment = DB::transaction(function () use ($validated) {
                $order = Order::query()->lockForUpdate()->findOrFail($validated['order_id']);

                if ($order->status !== 'pending') {
                    throw new \DomainException('Pembayaran hanya dapat dilakukan untuk pesanan berstatus pending.');
                }

                if ($order->expired_at && $order->expired_at->isPast()) {
                    throw new \DomainException('Pesanan telah melewati batas waktu pembayaran (kedaluwarsa).');
                }

                $paymentStatus = $validated['payment_status'] ?? 'paid';

                $payment = Payment::create([
                    'order_id' => $order->id,
                    'method' => $validated['method'],
                    'payment_status' => $paymentStatus,
                    'amount' => $order->total_amount,
                    'reference_code' => 'PAY-'.strtoupper(Str::random(10)),
                    'paid_at' => $paymentStatus === 'paid' ? now() : null,
                ]);

                if ($paymentStatus === 'paid') {
                    $order->update(['status' => 'paid']);
                }

                return $payment;
            });

            return $this->success(
                $payment->refresh()->load('order'),
                'Pembayaran berhasil diproses.',
                201
            );
        } catch (\DomainException $exception) {
            return $this->error($exception->getMessage(), 422);
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memproses pembayaran.');
        }
    }

    /**
     * Display the specified payment.
     */
    public function show(Payment $payment): JsonResponse
    {
        return $this->success($payment->load('order'), 'Detail pembayaran berhasil diambil.');
    }

    /**
     * Update the specified payment.
     */
    public function update(UpdatePaymentRequest $request, Payment $payment): JsonResponse
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated, $payment) {
                $data = $validated;
                if (($validated['payment_status'] ?? null) === 'paid' && ! $payment->paid_at) {
                    $data['paid_at'] = now();
                    $payment->order()->update(['status' => 'paid']);
                }

                $payment->update($data);
            });

            return $this->success($payment->refresh()->load('order'), 'Pembayaran berhasil diperbarui.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal memperbarui pembayaran.');
        }
    }

    /**
     * Remove the specified payment.
     */
    public function destroy(Payment $payment): JsonResponse
    {
        try {
            $payment->delete();

            return $this->success(null, 'Data pembayaran berhasil dihapus.');
        } catch (\Throwable $exception) {
            return $this->handleException($exception, 'Gagal menghapus data pembayaran.');
        }
    }
}
