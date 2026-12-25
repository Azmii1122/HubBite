<?php

use App\Models\Order;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('buyer can create, update, and delete rating with optional comment on completed order via api', function () {
    $merchant = User::factory()->merchant()->create();
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER, 'username' => 'Rina Pembeli']);
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Enak',
        'slug' => 'warung-enak',
    ]);

    $completedOrder = Order::create([
        'order_code' => 'HB-REV-001',
        'order_number' => '#ORD-RV01',
        'user_id' => $buyer->user_id,
        'store_id' => $store->id,
        'customer_name' => $buyer->username,
        'delivery_address' => 'Kampus',
        'order_status' => Order::STATUS_COMPLETED,
        'subtotal' => 20000,
        'total' => 20000,
        'completed_at' => now(),
    ]);

    Sanctum::actingAs($buyer);

    // Create rating without comment (optional comment)
    $createResponse = $this->postJson("/api/customer/orders/{$completedOrder->id}/review", [
        'rating' => 5,
    ]);

    $createResponse
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.rating', 5)
        ->assertJsonPath('data.comment', null);

    $reviewId = $createResponse->json('data.id');
    expect((float) $store->fresh()->rating)->toBe(5.0);

    // Duplicate review on same order rejected
    $this->postJson("/api/customer/orders/{$completedOrder->id}/review", [
        'rating' => 4,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    // Update rating & add comment
    $this->putJson("/api/customer/reviews/{$reviewId}", [
        'rating' => 4,
        'comment' => 'Ayamnya renyah dan sambalnya mantap!',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.rating', 4)
        ->assertJsonPath('data.comment', 'Ayamnya renyah dan sambalnya mantap!');

    expect((float) $store->fresh()->rating)->toBe(4.0);

    // List customer's reviews
    $this->getJson('/api/customer/reviews')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Seller sees incoming review & summary via API
    Sanctum::actingAs($merchant);

    $this->getJson('/api/seller/reviews')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.summary.average_rating', 4)
        ->assertJsonPath('meta.summary.total_reviews', 1)
        ->assertJsonPath('data.0.comment', 'Ayamnya renyah dan sambalnya mantap!');

    // Buyer deletes review
    Sanctum::actingAs($buyer);

    $this->deleteJson("/api/customer/reviews/{$reviewId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Review::find($reviewId))->toBeNull()
        ->and((float) $store->fresh()->rating)->toBe(0.0);
});

test('buyer cannot rate non-completed orders or submit invalid rating values via api', function (string $status) {
    $merchant = User::factory()->merchant()->create();
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Status',
        'slug' => 'warung-status',
    ]);

    $order = Order::create([
        'order_code' => 'HB-STAT-'.strtoupper($status),
        'order_number' => '#ORD-ST1',
        'user_id' => $buyer->user_id,
        'store_id' => $store->id,
        'customer_name' => $buyer->username,
        'delivery_address' => 'Kampus',
        'order_status' => $status,
        'subtotal' => 15000,
        'total' => 15000,
    ]);

    Sanctum::actingAs($buyer);

    $this->postJson("/api/customer/orders/{$order->id}/review", [
        'rating' => 5,
        'comment' => 'Seharusnya gagal',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);
})->with([
    'new' => [Order::STATUS_NEW],
    'cooking' => [Order::STATUS_COOKING],
    'ready' => [Order::STATUS_READY],
    'declined' => [Order::STATUS_DECLINED],
    'cancelled' => [Order::STATUS_CANCELLED],
]);

test('rating is required and must be between 1 and 5, and other buyers cannot modify reviews', function () {
    $merchant = User::factory()->merchant()->create();
    $buyerA = User::factory()->create(['role' => User::ROLE_BUYER]);
    $buyerB = User::factory()->create(['role' => User::ROLE_BUYER]);
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Validasi',
        'slug' => 'warung-validasi',
    ]);

    $order = Order::create([
        'order_code' => 'HB-VAL-001',
        'order_number' => '#ORD-VL1',
        'user_id' => $buyerA->user_id,
        'store_id' => $store->id,
        'customer_name' => $buyerA->username,
        'delivery_address' => 'Kampus',
        'order_status' => Order::STATUS_COMPLETED,
        'subtotal' => 18000,
        'total' => 18000,
    ]);

    Sanctum::actingAs($buyerA);

    // Empty rating fails
    $this->postJson("/api/customer/orders/{$order->id}/review", [
        'comment' => 'Hanya komentar tanpa bintang',
    ])->assertUnprocessable()->assertJsonValidationErrors('rating');

    // Out-of-range rating fails
    $this->postJson("/api/customer/orders/{$order->id}/review", [
        'rating' => 6,
    ])->assertUnprocessable()->assertJsonValidationErrors('rating');

    // Valid review by Buyer A
    $review = Review::create([
        'order_id' => $order->id,
        'user_id' => $buyerA->user_id,
        'store_id' => $store->id,
        'rating' => 5,
        'comment' => 'Mantap',
    ]);

    // Buyer B cannot update or delete Buyer A's review
    Sanctum::actingAs($buyerB);

    $this->putJson("/api/customer/reviews/{$review->id}", ['rating' => 1])
        ->assertForbidden();

    $this->deleteJson("/api/customer/reviews/{$review->id}")
        ->assertForbidden();
});
