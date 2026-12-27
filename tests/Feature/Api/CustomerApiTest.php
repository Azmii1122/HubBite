<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('buyer can browse catalog, view warung, checkout, confirm payment, and inspect orders via api', function () {
    $merchantUser = User::factory()->merchant()->create();
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER, 'username' => 'Andi Pembeli']);

    $category = Category::create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat']);
    $store = Store::create([
        'user_id' => $merchantUser->user_id,
        'store_name' => 'Dafka Kitchen',
        'slug' => 'dafka-kitchen',
        'address' => 'Kantin A',
        'contact' => '08123456789',
    ]);
    $menu = Menu::create([
        'store_id' => $store->id,
        'category_id' => $category->id,
        'name' => 'Nasi Goreng Spesial',
        'slug' => 'nasi-goreng-spesial',
        'price' => 18000,
        'stock' => 25,
        'availability_status' => true,
    ]);

    Sanctum::actingAs($buyer);

    $this->getJson('/api/customer/dashboard?q=Nasi')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.best_sellers.0.name', 'Nasi Goreng Spesial');

    $this->getJson('/api/customer/warung/dafka-kitchen')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.warung.store_name', 'Dafka Kitchen')
        ->assertJsonCount(1, 'data.menus');

    $checkoutResponse = $this->postJson('/api/customer/checkout/process', [
        'customer_name' => $buyer->username,
        'delivery_address' => 'Asrama Putra Gedung 2',
        'delivery_type' => 'reguler',
        'delivery_fee' => 3000,
        'notes' => 'Tidak pedas',
        'payment_method' => 'tunai',
        'items' => [
            [
                'menu_id' => $menu->id,
                'store_id' => $store->id,
                'name' => $menu->name,
                'price' => 18000,
                'quantity' => 2,
            ],
        ],
        'subtotal' => 36000,
        'total' => 39000,
    ]);

    $checkoutResponse
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.payment_status', 'pending')
        ->assertJsonPath('data.total', 39000);

    $orderCode = $checkoutResponse->json('data.order_code');
    $orderId = $checkoutResponse->json('data.id');

    $this->postJson("/api/customer/checkout/confirm/{$orderCode}")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.payment_status', 'paid');

    $this->getJson("/api/customer/checkout/success/{$orderCode}")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.order_code', $orderCode);

    $this->getJson('/api/customer/orders')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data');

    $this->getJson("/api/customer/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.order_code', $orderCode);
});

test('non-buyer role is forbidden from customer api endpoints', function () {
    $merchant = User::factory()->merchant()->create();
    Sanctum::actingAs($merchant);

    $this->getJson('/api/customer/dashboard')
        ->assertForbidden()
        ->assertJsonPath('success', false);
});

test('buyer cannot view another buyer order via api', function () {
    $merchantUser = User::factory()->merchant()->create();
    $buyerA = User::factory()->create(['role' => User::ROLE_BUYER]);
    $buyerB = User::factory()->create(['role' => User::ROLE_BUYER]);

    $store = Store::create([
        'user_id' => $merchantUser->user_id,
        'store_name' => 'Warung A',
        'slug' => 'warung-a',
    ]);

    $order = Order::create([
        'order_code' => 'HB-OWN-01',
        'order_number' => '#ORD-OWN1',
        'user_id' => $buyerA->user_id,
        'store_id' => $store->id,
        'customer_name' => 'Buyer A',
        'delivery_address' => 'Kampus',
        'order_status' => Order::STATUS_NEW,
        'subtotal' => 15000,
        'total' => 15000,
    ]);

    Sanctum::actingAs($buyerB);

    $this->getJson("/api/customer/orders/{$order->id}")
        ->assertForbidden()
        ->assertJsonPath('success', false);
});
