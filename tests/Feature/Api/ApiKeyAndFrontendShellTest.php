<?php

use App\Models\Menu;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('api health endpoint works without x-api-key header', function () {
    $this->withoutHeader('x-api-key')
        ->getJson('/api/health')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'ok');
});

test('api endpoints reject missing or invalid x-api-key header with 401', function () {
    $this->withoutHeader('x-api-key')
        ->getJson('/api/public/catalog')
        ->assertUnauthorized()
        ->assertJsonPath('success', false);

    $this->withHeader('x-api-key', 'wrong-key')
        ->getJson('/api/public/catalog')
        ->assertUnauthorized()
        ->assertJsonPath('success', false);
});

test('public catalog returns merchants and menus with valid x-api-key', function () {
    $merchant = User::factory()->merchant()->create();
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Publik',
        'slug' => 'warung-publik',
        'address' => 'Kantin Pusat',
        'contact' => '08123456789',
        'opening_time' => '08:00',
        'closing_time' => '21:00',
        'store_status' => 'open',
        'is_live' => true,
    ]);
    Menu::factory()->create([
        'store_id' => $store->id,
        'name' => 'Nasi Goreng Kampus',
        'price' => 18000,
        'availability_status' => true,
        'is_bestseller' => true,
    ]);

    $this->getJson('/api/public/catalog')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.merchants.0.store_name', 'Warung Publik');
});

test('customer can confirm payment via patch and cancel pending order via delete', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    $merchant = User::factory()->merchant()->create();
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Checkout',
        'slug' => 'warung-checkout',
        'address' => 'Sukapura',
        'contact' => '08123456789',
        'opening_time' => '08:00',
        'closing_time' => '21:00',
    ]);

    $orderToConfirm = Order::create([
        'order_code' => 'HB-PATCH-01',
        'order_number' => '#ORD-PT01',
        'user_id' => $buyer->user_id,
        'store_id' => $store->id,
        'customer_name' => $buyer->username,
        'delivery_address' => 'TULT',
        'payment_method' => 'qris',
        'payment_status' => 'pending',
        'order_status' => Order::STATUS_NEW,
        'subtotal' => 20000,
        'total' => 20000,
    ]);

    $orderToCancel = Order::create([
        'order_code' => 'HB-CANCEL-01',
        'order_number' => '#ORD-CN01',
        'user_id' => $buyer->user_id,
        'store_id' => $store->id,
        'customer_name' => $buyer->username,
        'delivery_address' => 'TULT',
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'order_status' => Order::STATUS_NEW,
        'subtotal' => 20000,
        'total' => 20000,
    ]);

    Sanctum::actingAs($buyer);

    $this->patchJson("/api/customer/checkout/confirm/{$orderToConfirm->order_code}")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.payment_status', 'paid');

    $this->deleteJson("/api/customer/checkout/{$orderToCancel->order_code}")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.order_status', Order::STATUS_CANCELLED);
});

test('frontend shell routes render cleanly with api-key meta tag', function (string $uri) {
    $this->get($uri)
        ->assertOk()
        ->assertSee('name="api-key"', false);
})->with([
    '/',
    '/login',
    '/register',
    '/profile',
    '/customer/dashboard',
    '/customer/checkout',
    '/customer/orders',
    '/seller/dashboard',
    '/seller/menus',
    '/seller/orders',
    '/seller/reviews',
    '/seller/analytics',
    '/seller/settings',
    '/admin/users',
    '/admin/stores',
    '/admin/menus',
    '/admin/orders',
    '/admin/vouchers',
]);
