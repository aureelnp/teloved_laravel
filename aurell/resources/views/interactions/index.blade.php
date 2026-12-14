@extends('layouts.app')

@section('title', 'Wishlist, Foto Produk, Ulasan & Chat — Teloved')

@section('content')
<div id="interactions-view-root" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="pb-8 border-b border-stone-200">
        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-stone-100 text-stone-700 tracking-wide uppercase">
            Interaksi & Media
        </span>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900 mt-2">
            Wishlist, Galeri Foto, Ulasan & Chat
        </h1>
        <p class="text-sm text-stone-500 mt-1 max-w-2xl">
            Pusat pengelolaan interaksi pengguna Teloved: penyimpanan wishlist, galeri foto produk, ulasan terverifikasi, dan percakapan Buyer-Seller.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-8">
        <!-- Wishlist Card -->
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-stone-900">Wishlist Buyer</h2>
            <form id="wishlist-form" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <select id="wl-user-id" required class="px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                <select id="wl-product-id" required class="px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                <button type="submit" class="px-4 py-2 bg-stone-900 text-white rounded-xl text-xs font-semibold hover:bg-stone-800">+ Simpan Wishlist</button>
            </form>
            <div id="wishlists-list" class="space-y-2 max-h-72 overflow-y-auto"></div>
        </div>

        <!-- Product Photos Card -->
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-stone-900">Galeri Foto Produk</h2>
            <form id="photo-form" class="space-y-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <select id="photo-product-id" required class="px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                    <input type="url" id="photo-url" required placeholder="https://images.unsplash.com/..." class="px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                </div>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-xs text-stone-700">
                        <input type="checkbox" id="photo-is-primary" class="rounded border-stone-300">
                        <span>Jadikan Foto Utama</span>
                    </label>
                    <button type="submit" class="px-4 py-2 bg-stone-900 text-white rounded-xl text-xs font-semibold hover:bg-stone-800">+ Tambah Foto</button>
                </div>
            </form>
            <div id="photos-list" class="space-y-2 max-h-64 overflow-y-auto"></div>
        </div>

        <!-- Reviews Card -->
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-stone-900">Rating & Ulasan Terbaru</h2>
                <a href="{{ route('orders.view') }}" class="text-xs font-semibold text-stone-600 hover:text-stone-900">Beri ulasan via Pesanan →</a>
            </div>
            <div id="reviews-list" class="space-y-2 max-h-80 overflow-y-auto"></div>
        </div>

        <!-- Chat Card -->
        <div class="bg-white rounded-2xl border border-stone-200/80 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-stone-900">Chat Buyer & Seller</h2>
            <form id="conversation-form" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                <select id="chat-buyer-id" required class="px-2.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                <select id="chat-seller-id" required class="px-2.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                <select id="chat-product-id" class="px-2.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                <button type="submit" class="px-3 py-2 bg-stone-900 text-white rounded-xl text-xs font-semibold hover:bg-stone-800">+ Buat Chat</button>
            </form>
            <form id="message-form" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2 border-t border-stone-100">
                <select id="msg-conversation-id" required class="px-2.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                <select id="msg-sender-id" required class="px-2.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></select>
                <input type="text" id="msg-body" required placeholder="Tulis pesan..." class="px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                <button type="submit" class="px-3 py-2 bg-emerald-600 text-white rounded-xl text-xs font-semibold hover:bg-emerald-500">Kirim</button>
            </form>
            <div id="conversations-list" class="space-y-2 max-h-60 overflow-y-auto"></div>
        </div>
    </div>
</div>
@endsection
