@extends('layouts.app')

@section('title', 'Pesanan, Pembayaran & Ulasan — Teloved')

@section('content')
<div id="orders-view-root" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 pb-8 border-b border-stone-200">
        <div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-stone-100 text-stone-700 tracking-wide uppercase">
                Transaksi & Pembayaran
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900 mt-2">
                Manajemen Pesanan, Pembayaran & Review
            </h1>
            <p class="text-sm text-stone-500 mt-1 max-w-2xl">
                Alur lengkap checkout dengan reservasi stok, simulasi pembayaran (Transfer, QRIS, E-Wallet), pembaruan status pengiriman, hingga ulasan produk.
            </p>
        </div>
        <button type="button" id="btn-add-order" class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-stone-900 text-white text-xs font-medium hover:bg-stone-800 shadow-sm transition">
            <span>+ Buat Pesanan (Checkout)</span>
        </button>
    </div>

    <div id="orders-list" class="mt-8 space-y-4"></div>

    <!-- Modal Checkout Order -->
    <div id="order-modal" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="fixed inset-0 bg-stone-900/40 backdrop-blur-xs" data-close-order-modal></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-stone-200 animate-fade-in-scale">
                <h3 class="text-base font-bold text-stone-900 mb-4">Buat Pesanan Baru (Checkout)</h3>
                <form id="order-form" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Pembeli (Buyer)</label>
                        <select id="order-buyer-id" required class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Produk Preloved</label>
                        <select id="order-product-id" required class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Jumlah</label>
                        <input type="number" id="order-quantity" min="1" value="1" required class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Alamat Pengiriman</label>
                        <textarea id="order-address" rows="2" required placeholder="Jl. Telekomunikasi No. 1, Bandung" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-stone-100">
                        <button type="button" data-close-order-modal class="px-4 py-2 text-xs font-semibold text-stone-600 bg-stone-100 rounded-xl">Batal</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-stone-900 rounded-xl">Buat Pesanan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Payment -->
    <div id="payment-modal" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="fixed inset-0 bg-stone-900/40 backdrop-blur-xs" data-close-payment-modal></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-stone-200 animate-fade-in-scale">
                <h3 class="text-base font-bold text-stone-900">Proses Pembayaran</h3>
                <p class="text-xs text-stone-500 mt-1 mb-4" id="payment-order-label">-</p>
                <form id="payment-form" class="space-y-4">
                    <input type="hidden" id="payment-order-id">
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Metode Pembayaran</label>
                        <select id="payment-method" required class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="e_wallet">E-Wallet</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-stone-100">
                        <button type="button" data-close-payment-modal class="px-4 py-2 text-xs font-semibold text-stone-600 bg-stone-100 rounded-xl">Batal</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-stone-900 rounded-xl">Bayar Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Review -->
    <div id="review-modal" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="fixed inset-0 bg-stone-900/40 backdrop-blur-xs" data-close-review-modal></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-stone-200 animate-fade-in-scale">
                <h3 class="text-base font-bold text-stone-900">Beri Rating & Ulasan</h3>
                <p class="text-xs text-stone-500 mt-1 mb-4" id="review-product-label">-</p>
                <form id="review-form" class="space-y-4">
                    <input type="hidden" id="review-order-id">
                    <input type="hidden" id="review-user-id">
                    <input type="hidden" id="review-product-id">
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Rating (1 - 5)</label>
                        <select id="review-rating" required class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                            <option value="5">★★★★★ (5 - Sangat Baik)</option>
                            <option value="4">★★★★☆ (4 - Baik)</option>
                            <option value="3">★★★☆☆ (3 - Cukup)</option>
                            <option value="2">★★☆☆☆ (2 - Kurang)</option>
                            <option value="1">★☆☆☆☆ (1 - Buruk)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Ulasan</label>
                        <textarea id="review-comment" rows="3" placeholder="Bagikan pengalaman Anda..." class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-stone-100">
                        <button type="button" data-close-review-modal class="px-4 py-2 text-xs font-semibold text-stone-600 bg-stone-100 rounded-xl">Batal</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-stone-900 rounded-xl">Kirim Ulasan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
