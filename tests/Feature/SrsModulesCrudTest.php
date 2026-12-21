<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SrsModulesCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_role_status_category_electronic_and_product_moderation(): void
    {
        $userRes = $this->postJson('/api/users', [
            'name' => 'Seller Teloved',
            'email' => 'seller@teloved.test',
            'role' => 'seller',
            'status' => 'active',
            'password' => 'secret123',
        ])->assertCreated();

        $sellerId = $userRes->json('data.id');
        $this->assertSame('seller', $userRes->json('data.role'));

        $catRes = $this->postJson('/api/categories', [
            'name' => 'Elektronik Preloved',
            'slug' => 'elektronik-preloved',
            'is_electronic' => true,
        ])->assertCreated();

        $catId = $catRes->json('data.id');
        $this->assertTrue($catRes->json('data.is_electronic'));

        $prodRes = $this->postJson('/api/products', [
            'user_id' => $sellerId,
            'category_id' => $catId,
            'name' => 'Kamera Mirrorless',
            'slug' => 'kamera-mirrorless',
            'price' => 3500000,
            'stock' => 2,
            'serial_number' => 'SN-123456',
            'video_url' => 'https://example.com/video.mp4',
        ])->assertCreated();

        $productId = $prodRes->json('data.id');

        $this->patchJson("/api/products/{$productId}/moderate", [
            'moderation_status' => 'approved',
        ])->assertOk()
            ->assertJsonPath('data.moderation_status', 'approved')
            ->assertJsonPath('data.is_active', true);
    }

    public function test_wishlist_crud_and_duplicate_prevention(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = Product::factory()->create();
        $otherProduct = Product::factory()->create();

        $create = $this->postJson('/api/wishlists', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
        ])->assertCreated();

        $wishlistId = $create->json('data.id');

        // Duplicate should fail
        $this->postJson('/api/wishlists', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
        ])->assertUnprocessable();

        // Read
        $this->getJson("/api/wishlists?user_id={$buyer->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Update
        $this->putJson("/api/wishlists/{$wishlistId}", [
            'product_id' => $otherProduct->id,
        ])->assertOk()
            ->assertJsonPath('data.product_id', $otherProduct->id);

        $this->assertDatabaseHas('wishlists', [
            'id' => $wishlistId,
            'product_id' => $otherProduct->id,
        ]);

        // Delete
        $this->deleteJson("/api/wishlists/{$wishlistId}")
            ->assertOk();

        $this->assertDatabaseMissing('wishlists', ['id' => $wishlistId]);
    }

    public function test_checkout_payment_order_flow_and_review(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = Product::factory()->create([
            'user_id' => $seller->id,
            'price' => 100000,
            'stock' => 5,
        ]);

        // 1. Checkout reserves stock
        $orderRes = $this->postJson('/api/orders', [
            'buyer_id' => $buyer->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'shipping_address' => 'Jl. Telekomunikasi No. 1, Bandung',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $orderId = $orderRes->json('data.id');
        $this->assertSame(3, $product->fresh()->stock);

        // 2. Payment updates order status to paid
        $this->postJson('/api/payments', [
            'order_id' => $orderId,
            'method' => 'qris',
            'payment_status' => 'paid',
        ])->assertCreated()
            ->assertJsonPath('data.payment_status', 'paid');

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'paid']);

        // 3. Review fails before completed
        $this->postJson('/api/reviews', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'order_id' => $orderId,
            'rating' => 5,
            'comment' => 'Mantap',
        ])->assertUnprocessable();

        // 4. Seller & Buyer status progression
        $this->putJson("/api/orders/{$orderId}", ['status' => 'processing'])->assertOk();
        $this->putJson("/api/orders/{$orderId}", ['status' => 'shipped'])->assertOk();
        $this->putJson("/api/orders/{$orderId}", ['status' => 'completed'])->assertOk();

        // 5. Review succeeds after completed, duplicate prevented, then update & delete
        $reviewRes = $this->postJson('/api/reviews', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'order_id' => $orderId,
            'rating' => 5,
            'comment' => 'Barang sesuai ekspektasi!',
        ])->assertCreated();

        $reviewId = $reviewRes->json('data.id');

        $this->postJson('/api/reviews', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'order_id' => $orderId,
            'rating' => 4,
        ])->assertStatus(409);

        $this->putJson("/api/reviews/{$reviewId}", [
            'rating' => 4,
            'comment' => 'Pengiriman cepat, kondisi bagus.',
        ])->assertOk()->assertJsonPath('data.rating', 4);

        $this->deleteJson("/api/reviews/{$reviewId}")->assertOk();
        $this->assertDatabaseMissing('reviews', ['id' => $reviewId]);

        // 6. Payment read, update, delete
        $paymentId = $this->getJson("/api/payments?order_id={$orderId}")
            ->assertOk()
            ->json('data.0.id');

        $this->putJson("/api/payments/{$paymentId}", [
            'method' => 'transfer',
        ])->assertOk()->assertJsonPath('data.method', 'transfer');

        $this->deleteJson("/api/payments/{$paymentId}")->assertOk();
        $this->assertDatabaseMissing('payments', ['id' => $paymentId]);
    }

    public function test_order_cancellation_restores_stock(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = Product::factory()->create([
            'user_id' => $seller->id,
            'stock' => 4,
        ]);

        $orderRes = $this->postJson('/api/orders', [
            'buyer_id' => $buyer->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'shipping_address' => 'Bandung Selatan',
        ])->assertCreated();

        $orderId = $orderRes->json('data.id');
        $this->assertSame(1, $product->fresh()->stock);

        $this->putJson("/api/orders/{$orderId}", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_product_photos_and_chat_crud(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $outsider = User::factory()->create(['role' => 'buyer']);
        $product = Product::factory()->create(['user_id' => $seller->id]);
        $secondProduct = Product::factory()->create(['user_id' => $seller->id]);

        // Product photos: Create, Read, Update, Delete
        $photo1 = $this->postJson('/api/product-photos', [
            'product_id' => $product->id,
            'photo_url' => 'https://example.com/1.jpg',
            'is_primary' => true,
        ])->assertCreated();

        $photo2 = $this->postJson('/api/product-photos', [
            'product_id' => $product->id,
            'photo_url' => 'https://example.com/2.jpg',
            'is_primary' => true,
        ])->assertCreated();

        $this->assertDatabaseHas('product_photos', ['id' => $photo1->json('data.id'), 'is_primary' => false]);
        $this->assertDatabaseHas('product_photos', ['id' => $photo2->json('data.id'), 'is_primary' => true]);

        $this->getJson("/api/product-photos?product_id={$product->id}")->assertOk()->assertJsonCount(2, 'data');

        $this->putJson("/api/product-photos/{$photo1->json('data.id')}", [
            'photo_url' => 'https://example.com/1-updated.jpg',
            'is_primary' => true,
        ])->assertOk()->assertJsonPath('data.photo_url', 'https://example.com/1-updated.jpg');

        $this->deleteJson("/api/product-photos/{$photo2->json('data.id')}")->assertOk();
        $this->assertDatabaseMissing('product_photos', ['id' => $photo2->json('data.id')]);

        // Conversation: Create, Read, Update, Delete
        $conv = $this->postJson('/api/conversations', [
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
        ])->assertCreated();

        $convId = $conv->json('data.id');

        $this->getJson("/api/conversations/{$convId}")->assertOk();
        $this->putJson("/api/conversations/{$convId}", [
            'product_id' => $secondProduct->id,
        ])->assertOk()->assertJsonPath('data.product_id', $secondProduct->id);

        // Messages: Create, Read, Update, Delete
        $msg = $this->postJson('/api/messages', [
            'conversation_id' => $convId,
            'sender_id' => $buyer->id,
            'body' => 'Halo kak, barang masih ready?',
        ])->assertCreated();

        $msgId = $msg->json('data.id');

        $this->getJson("/api/messages?conversation_id={$convId}")->assertOk()->assertJsonCount(1, 'data');

        $this->putJson("/api/messages/{$msgId}", [
            'body' => 'Halo kak, apakah masih ready?',
        ])->assertOk()->assertJsonPath('data.body', 'Halo kak, apakah masih ready?');

        $this->postJson('/api/messages', [
            'conversation_id' => $convId,
            'sender_id' => $outsider->id,
            'body' => 'Pesan penyusup',
        ])->assertStatus(403);

        $this->deleteJson("/api/messages/{$msgId}")->assertOk();
        $this->assertDatabaseMissing('messages', ['id' => $msgId]);

        $this->deleteJson("/api/conversations/{$convId}")->assertOk();
        $this->assertDatabaseMissing('conversations', ['id' => $convId]);
    }

    public function test_new_frontend_pages_render(): void
    {
        $this->get('/orders')->assertOk()->assertSee('orders-view-root');
        $this->get('/interactions')->assertOk()->assertSee('interactions-view-root');
    }
}
