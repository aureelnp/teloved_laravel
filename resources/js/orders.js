/**
 * Teloved Orders, Payments & Reviews Module
 */

import { Api } from './api.js';
import { Toast } from './toast.js';
import { formatRupiah, formatDate } from './utils.js';

export const OrdersPage = {
    orders: [],
    users: [],
    products: [],

    async init() {
        const root = document.getElementById('orders-view-root');
        if (!root) return;

        this.bindEvents();
        await Promise.all([
            this.loadUsers(),
            this.loadProducts(),
            this.fetchOrders(),
        ]);
    },

    bindEvents() {
        document.getElementById('btn-add-order')?.addEventListener('click', () => {
            document.getElementById('order-modal')?.classList.remove('hidden');
        });
        document.querySelectorAll('[data-close-order-modal]').forEach(btn => {
            btn.addEventListener('click', () => document.getElementById('order-modal')?.classList.add('hidden'));
        });
        document.querySelectorAll('[data-close-payment-modal]').forEach(btn => {
            btn.addEventListener('click', () => document.getElementById('payment-modal')?.classList.add('hidden'));
        });
        document.querySelectorAll('[data-close-review-modal]').forEach(btn => {
            btn.addEventListener('click', () => document.getElementById('review-modal')?.classList.add('hidden'));
        });

        document.getElementById('order-form')?.addEventListener('submit', (e) => this.handleOrderSubmit(e));
        document.getElementById('payment-form')?.addEventListener('submit', (e) => this.handlePaymentSubmit(e));
        document.getElementById('review-form')?.addEventListener('submit', (e) => this.handleReviewSubmit(e));
    },

    async loadUsers() {
        try {
            const res = await Api.getUsers({ per_page: 50 });
            this.users = res.data || [];
            const select = document.getElementById('order-buyer-id');
            if (select) {
                select.innerHTML = '<option value="">-- Pilih Pembeli --</option>' +
                    this.users.map(u => `<option value="${u.id}">${u.name} (${u.role || 'buyer'})</option>`).join('');
            }
        } catch (err) {
            console.error(err);
        }
    },

    async loadProducts() {
        try {
            const res = await Api.getProducts({ per_page: 100 });
            this.products = res.data || [];
            const select = document.getElementById('order-product-id');
            if (select) {
                select.innerHTML = '<option value="">-- Pilih Produk --</option>' +
                    this.products.map(p => `<option value="${p.id}">${p.name} — ${formatRupiah(p.price)} (Stok: ${p.stock})</option>`).join('');
            }
        } catch (err) {
            console.error(err);
        }
    },

    async fetchOrders() {
        try {
            const res = await Api.getOrders({ per_page: 50 });
            this.orders = res.data || [];
            this.renderOrders();
        } catch (err) {
            Toast.error(err.message || 'Gagal memuat daftar pesanan.');
        }
    },

    getStatusBadge(status) {
        const map = {
            pending: 'bg-amber-50 text-amber-700 border-amber-200',
            paid: 'bg-sky-50 text-sky-700 border-sky-200',
            processing: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            shipped: 'bg-purple-50 text-purple-700 border-purple-200',
            delivered: 'bg-teal-50 text-teal-700 border-teal-200',
            completed: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            cancelled: 'bg-rose-50 text-rose-700 border-rose-200',
        };
        const cls = map[status] || 'bg-stone-100 text-stone-700 border-stone-200';
        return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase border ${cls}">${status}</span>`;
    },

    renderOrders() {
        const container = document.getElementById('orders-list');
        if (!container) return;

        if (this.orders.length === 0) {
            container.innerHTML = `
                <div class="bg-white rounded-2xl border border-stone-200/80 p-12 text-center">
                    <p class="text-sm font-semibold text-stone-900">Belum ada pesanan</p>
                    <p class="text-xs text-stone-500 mt-1">Klik "Buat Pesanan (Checkout)" untuk membuat transaksi baru.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = this.orders.map(order => {
            const detail = order.details?.[0];
            const product = detail?.product;
            const payment = order.payment;

            let actions = '';
            if (order.status === 'pending') {
                actions += `
                    <button type="button" onclick="window.OrdersPage.openPaymentModal(${order.id}, '${order.order_number}', ${order.total_amount})" class="px-3 py-1.5 rounded-xl bg-stone-900 text-white text-xs font-medium hover:bg-stone-800 transition">Bayar Sekarang</button>
                    <button type="button" onclick="window.OrdersPage.updateStatus(${order.id}, 'cancelled')" class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-600 text-xs font-medium hover:bg-rose-100 transition">Batalkan</button>
                `;
            } else if (order.status === 'paid') {
                actions += `<button type="button" onclick="window.OrdersPage.updateStatus(${order.id}, 'processing')" class="px-3 py-1.5 rounded-xl bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-500 transition">Proses (Seller)</button>`;
            } else if (order.status === 'processing') {
                actions += `<button type="button" onclick="window.OrdersPage.updateStatus(${order.id}, 'shipped')" class="px-3 py-1.5 rounded-xl bg-purple-600 text-white text-xs font-medium hover:bg-purple-500 transition">Kirim Barang</button>`;
            } else if (order.status === 'shipped') {
                actions += `<button type="button" onclick="window.OrdersPage.updateStatus(${order.id}, 'completed')" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-500 transition">Konfirmasi Selesai</button>`;
            } else if (order.status === 'completed' && product) {
                actions += `<button type="button" onclick="window.OrdersPage.openReviewModal(${order.id}, ${order.buyer_id}, ${product.id}, '${product.name.replace(/'/g, "\\'")}')" class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-xs font-medium hover:bg-amber-100 transition">Beri Rating & Review</button>`;
            }

            return `
                <div class="bg-white rounded-2xl border border-stone-200/80 p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-mono text-xs font-bold text-stone-900">${order.order_number}</span>
                            ${this.getStatusBadge(order.status)}
                            ${payment ? `<span class="text-[11px] text-stone-500 bg-stone-100 px-2 py-0.5 rounded-md">Bayar: ${payment.method.toUpperCase()} (${payment.payment_status})</span>` : ''}
                        </div>
                        <p class="text-sm font-semibold text-stone-900">
                            ${product ? product.name : 'Produk Preloved'} <span class="text-stone-400 font-normal">× ${detail?.quantity || 1}</span>
                        </p>
                        <p class="text-xs text-stone-500">
                            Pembeli: <strong class="text-stone-700">${order.buyer?.name || '-'}</strong> • Penjual: <strong class="text-stone-700">${order.seller?.name || '-'}</strong> • ${formatDate(order.created_at)}
                        </p>
                        <p class="text-xs text-stone-400">Alamat: ${order.shipping_address}</p>
                    </div>

                    <div class="flex flex-col sm:items-end gap-3 shrink-0">
                        <div class="text-left sm:text-right">
                            <span class="text-[11px] text-stone-400 uppercase tracking-wider block">Total Tagihan</span>
                            <span class="text-lg font-bold text-stone-900">${formatRupiah(order.total_amount)}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            ${actions}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    },

    async handleOrderSubmit(e) {
        e.preventDefault();
        const payload = {
            buyer_id: Number(document.getElementById('order-buyer-id').value),
            product_id: Number(document.getElementById('order-product-id').value),
            quantity: Number(document.getElementById('order-quantity').value),
            shipping_address: document.getElementById('order-address').value.trim(),
        };

        try {
            const res = await Api.createOrder(payload);
            Toast.success(res.message || 'Pesanan berhasil dibuat.');
            document.getElementById('order-modal')?.classList.add('hidden');
            document.getElementById('order-form')?.reset();
            await Promise.all([this.fetchOrders(), this.loadProducts()]);
        } catch (err) {
            Toast.error(err.message || 'Gagal membuat pesanan.');
        }
    },

    openPaymentModal(orderId, orderNumber, amount) {
        document.getElementById('payment-order-id').value = orderId;
        document.getElementById('payment-order-label').textContent = `${orderNumber} (${formatRupiah(amount)})`;
        document.getElementById('payment-modal')?.classList.remove('hidden');
    },

    async handlePaymentSubmit(e) {
        e.preventDefault();
        const payload = {
            order_id: Number(document.getElementById('payment-order-id').value),
            method: document.getElementById('payment-method').value,
            payment_status: 'paid',
        };

        try {
            const res = await Api.createPayment(payload);
            Toast.success(res.message || 'Pembayaran berhasil.');
            document.getElementById('payment-modal')?.classList.add('hidden');
            await this.fetchOrders();
        } catch (err) {
            Toast.error(err.message || 'Gagal memproses pembayaran.');
        }
    },

    async updateStatus(orderId, status) {
        try {
            const res = await Api.updateOrder(orderId, { status });
            Toast.success(res.message || 'Status pesanan diperbarui.');
            await Promise.all([this.fetchOrders(), this.loadProducts()]);
        } catch (err) {
            Toast.error(err.message || 'Gagal memperbarui status.');
        }
    },

    openReviewModal(orderId, userId, productId, productName) {
        document.getElementById('review-order-id').value = orderId;
        document.getElementById('review-user-id').value = userId;
        document.getElementById('review-product-id').value = productId;
        document.getElementById('review-product-label').textContent = productName;
        document.getElementById('review-modal')?.classList.remove('hidden');
    },

    async handleReviewSubmit(e) {
        e.preventDefault();
        const payload = {
            order_id: Number(document.getElementById('review-order-id').value),
            user_id: Number(document.getElementById('review-user-id').value),
            product_id: Number(document.getElementById('review-product-id').value),
            rating: Number(document.getElementById('review-rating').value),
            comment: document.getElementById('review-comment').value.trim() || null,
        };

        try {
            const res = await Api.createReview(payload);
            Toast.success(res.message || 'Ulasan berhasil disimpan.');
            document.getElementById('review-modal')?.classList.add('hidden');
            document.getElementById('review-form')?.reset();
        } catch (err) {
            Toast.error(err.message || 'Gagal menyimpan ulasan.');
        }
    },
};

window.OrdersPage = OrdersPage;
