<?php

use App\Models\Order;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('buyer can submit, edit, and delete review on web and seller sees it on reviews page', function () {
    $merchant = User::factory()->merchant()->create();
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER, 'username' => 'Dina Mahasiswa']);
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Kantin Juara',
        'slug' => 'kantin-juara',
    ]);

    $order = Order::create([
        'order_code' => 'HB-WEB-REV1',
        'order_number' => '#ORD-WR1',
        'user_id' => $buyer->user_id,
        'store_id' => $store->id,
        'customer_name' => $buyer->username,
        'delivery_address' => 'Asrama',
        'order_status' => Order::STATUS_COMPLETED,
        'subtotal' => 25000,
        'total' => 25000,
        'completed_at' => now(),
    ]);

    $this->actingAs($buyer)
        ->post(route('customer.orders.review.store', $order), [
            'rating' => 5,
            'comment' => 'Porsinya banyak dan enak!',
        ])
        ->assertRedirect(route('customer.orders.index'));

    $review = Review::where('order_id', $order->id)->firstOrFail();

    $this->actingAs($merchant)
        ->get(route('seller.reviews.index'))
        ->assertOk()
        ->assertSee('Reviews &amp; Ratings', false)
        ->assertSee('Dina Mahasiswa')
        ->assertSee('Porsinya banyak dan enak!');

    $this->actingAs($buyer)
        ->put(route('customer.reviews.update', $review), [
            'rating' => 4,
            'comment' => 'Sedikit pedas tapi tetap enak',
        ])
        ->assertRedirect(route('customer.orders.index'));

    expect($review->fresh()->rating)->toBe(4)
        ->and($review->fresh()->comment)->toBe('Sedikit pedas tapi tetap enak');

    $this->actingAs($buyer)
        ->delete(route('customer.reviews.destroy', $review))
        ->assertRedirect(route('customer.orders.index'));

    $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
});
