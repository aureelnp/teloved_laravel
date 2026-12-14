/**
 * Teloved Interactions Module
 * Handles Wishlists, Product Photos, Reviews, and Chats
 */

import { Api } from './api.js';
import { Toast } from './toast.js';
import { formatRupiah, formatDate } from './utils.js';

export const InteractionsPage = {
    users: [],
    products: [],
    wishlists: [],
    photos: [],
    reviews: [],
    conversations: [],

    async init() {
        const root = document.getElementById('interactions-view-root');
        if (!root) return;

        this.bindEvents();
        await Promise.all([
            this.loadUsers(),
            this.loadProducts(),
        ]);
        await Promise.all([
            this.fetchWishlists(),
            this.fetchPhotos(),
            this.fetchReviews(),
            this.fetchConversations(),
        ]);
    },

    bindEvents() {
        document.getElementById('wishlist-form')?.addEventListener('submit', (e) => this.handleWishlistSubmit(e));
        document.getElementById('photo-form')?.addEventListener('submit', (e) => this.handlePhotoSubmit(e));
        document.getElementById('conversation-form')?.addEventListener('submit', (e) => this.handleConversationSubmit(e));
        document.getElementById('message-form')?.addEventListener('submit', (e) => this.handleMessageSubmit(e));
    },

    async loadUsers() {
        try {
            const res = await Api.getUsers({ per_page: 50 });
            this.users = res.data || [];
            const opts = '<option value="">-- Pilih User --</option>' +
                this.users.map(u => `<option value="${u.id}">${u.name}</option>`).join('');

            ['wl-user-id', 'chat-buyer-id', 'chat-seller-id', 'msg-sender-id'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.innerHTML = opts;
            });
        } catch (err) {
            console.error(err);
        }
    },

    async loadProducts() {
        try {
            const res = await Api.getProducts({ per_page: 100 });
            this.products = res.data || [];
            const opts = '<option value="">-- Pilih Produk --</option>' +
                this.products.map(p => `<option value="${p.id}">${p.name} (${formatRupiah(p.price)})</option>`).join('');

            ['wl-product-id', 'photo-product-id', 'chat-product-id'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.innerHTML = opts;
            });
        } catch (err) {
            console.error(err);
        }
    },

    async fetchWishlists() {
        try {
            const res = await Api.getWishlists({ per_page: 30 });
            this.wishlists = res.data || [];
            const list = document.getElementById('wishlists-list');
            if (!list) return;

            if (this.wishlists.length === 0) {
                list.innerHTML = '<p class="text-xs text-stone-400">Belum ada produk di wishlist.</p>';
                return;
            }

            list.innerHTML = this.wishlists.map(w => `
                <div class="flex items-center justify-between p-3 rounded-xl bg-stone-50 border border-stone-100">
                    <div>
                        <p class="text-xs font-semibold text-stone-900">${w.product?.name || 'Produk'}</p>
                        <p class="text-[11px] text-stone-500">User: ${w.user?.name || '-'} • ${formatRupiah(w.product?.price || 0)}</p>
                    </div>
                    <button type="button" onclick="window.InteractionsPage.deleteWishlist(${w.id})" class="text-xs text-rose-600 hover:underline">Hapus</button>
                </div>
            `).join('');
        } catch (err) {
            console.error(err);
        }
    },

    async handleWishlistSubmit(e) {
        e.preventDefault();
        try {
            const res = await Api.createWishlist({
                user_id: Number(document.getElementById('wl-user-id').value),
                product_id: Number(document.getElementById('wl-product-id').value),
            });
            Toast.success(res.message || 'Ditambahkan ke wishlist.');
            await this.fetchWishlists();
        } catch (err) {
            Toast.error(err.message);
        }
    },

    async deleteWishlist(id) {
        try {
            await Api.deleteWishlist(id);
            Toast.success('Dihapus dari wishlist.');
            await this.fetchWishlists();
        } catch (err) {
            Toast.error(err.message);
        }
    },

    async fetchPhotos() {
        try {
            const res = await Api.getProductPhotos({ per_page: 30 });
            this.photos = res.data || [];
            const list = document.getElementById('photos-list');
            if (!list) return;

            if (this.photos.length === 0) {
                list.innerHTML = '<p class="text-xs text-stone-400">Belum ada foto produk tambahan.</p>';
                return;
            }

            list.innerHTML = this.photos.map(p => `
                <div class="flex items-center justify-between p-3 rounded-xl bg-stone-50 border border-stone-100 gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="${p.photo_url}" alt="Foto" class="w-10 h-10 rounded-lg object-cover bg-stone-200 shrink-0" onerror="this.style.display='none'">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-stone-900 truncate">${p.product?.name || 'Produk'}</p>
                            <p class="text-[11px] text-stone-400 truncate">${p.photo_url} ${p.is_primary ? '(Utama)' : ''}</p>
                        </div>
                    </div>
                    <button type="button" onclick="window.InteractionsPage.deletePhoto(${p.id})" class="text-xs text-rose-600 hover:underline shrink-0">Hapus</button>
                </div>
            `).join('');
        } catch (err) {
            console.error(err);
        }
    },

    async handlePhotoSubmit(e) {
        e.preventDefault();
        try {
            const res = await Api.createProductPhoto({
                product_id: Number(document.getElementById('photo-product-id').value),
                photo_url: document.getElementById('photo-url').value.trim(),
                is_primary: document.getElementById('photo-is-primary').checked,
            });
            Toast.success(res.message || 'Foto produk ditambahkan.');
            document.getElementById('photo-url').value = '';
            await this.fetchPhotos();
        } catch (err) {
            Toast.error(err.message);
        }
    },

    async deletePhoto(id) {
        try {
            await Api.deleteProductPhoto(id);
            Toast.success('Foto produk dihapus.');
            await this.fetchPhotos();
        } catch (err) {
            Toast.error(err.message);
        }
    },

    async fetchReviews() {
        try {
            const res = await Api.getReviews({ per_page: 20 });
            this.reviews = res.data || [];
            const list = document.getElementById('reviews-list');
            if (!list) return;

            if (this.reviews.length === 0) {
                list.innerHTML = '<p class="text-xs text-stone-400">Belum ada ulasan produk.</p>';
                return;
            }

            list.innerHTML = this.reviews.map(r => `
                <div class="p-3 rounded-xl bg-stone-50 border border-stone-100">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-stone-900">${r.product?.name || 'Produk'}</span>
                        <span class="text-xs font-bold text-amber-600">★ ${r.rating}/5</span>
                    </div>
                    <p class="text-xs text-stone-600 mt-1">${r.comment || '-'}</p>
                    <p class="text-[11px] text-stone-400 mt-1">Oleh ${r.user?.name || '-'} • ${formatDate(r.created_at)}</p>
                </div>
            `).join('');
        } catch (err) {
            console.error(err);
        }
    },

    async fetchConversations() {
        try {
            const res = await Api.getConversations({ per_page: 20 });
            this.conversations = res.data || [];

            const select = document.getElementById('msg-conversation-id');
            if (select) {
                select.innerHTML = '<option value="">-- Pilih Percakapan --</option>' +
                    this.conversations.map(c => `<option value="${c.id}">#${c.id}: ${c.buyer?.name} ↔ ${c.seller?.name}</option>`).join('');
            }

            const list = document.getElementById('conversations-list');
            if (!list) return;

            if (this.conversations.length === 0) {
                list.innerHTML = '<p class="text-xs text-stone-400">Belum ada percakapan.</p>';
                return;
            }

            list.innerHTML = this.conversations.map(c => `
                <div class="p-3 rounded-xl bg-stone-50 border border-stone-100 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-stone-900">#${c.id} ${c.buyer?.name} ↔ ${c.seller?.name}</span>
                        <span class="text-[11px] text-stone-400">${c.product?.name || 'Umum'}</span>
                    </div>
                    <div class="space-y-1 pl-2 border-l-2 border-stone-200">
                        ${(c.messages || []).map(m => `<p class="text-xs text-stone-600"><strong>User #${m.sender_id}:</strong> ${m.body}</p>`).join('') || '<p class="text-[11px] text-stone-400">Belum ada pesan.</p>'}
                    </div>
                </div>
            `).join('');
        } catch (err) {
            console.error(err);
        }
    },

    async handleConversationSubmit(e) {
        e.preventDefault();
        try {
            const prodVal = document.getElementById('chat-product-id').value;
            const res = await Api.createConversation({
                buyer_id: Number(document.getElementById('chat-buyer-id').value),
                seller_id: Number(document.getElementById('chat-seller-id').value),
                product_id: prodVal ? Number(prodVal) : null,
            });
            Toast.success(res.message || 'Percakapan dibuat.');
            await this.fetchConversations();
        } catch (err) {
            Toast.error(err.message);
        }
    },

    async handleMessageSubmit(e) {
        e.preventDefault();
        try {
            const res = await Api.createMessage({
                conversation_id: Number(document.getElementById('msg-conversation-id').value),
                sender_id: Number(document.getElementById('msg-sender-id').value),
                body: document.getElementById('msg-body').value.trim(),
            });
            Toast.success(res.message || 'Pesan terkirim.');
            document.getElementById('msg-body').value = '';
            await this.fetchConversations();
        } catch (err) {
            Toast.error(err.message);
        }
    },
};

window.InteractionsPage = InteractionsPage;
