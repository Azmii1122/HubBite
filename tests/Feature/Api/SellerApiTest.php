<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('seller can manage store, menus, order workflow, and analytics via api', function () {
    $merchantUser = User::factory()->merchant()->create();
    $category = Category::create(['name' => 'Paket Hemat', 'slug' => 'paket-hemat']);
    $store = Store::create([
        'user_id' => $merchantUser->user_id,
        'store_name' => 'Warung Geprek',
        'slug' => 'warung-geprek',
        'address' => 'Sukapura',
        'contact' => '08123456789',
        'opening_time' => '08:00',
        'closing_time' => '21:00',
        'store_status' => 'open',
        'crowd_status' => 'low',
        'is_live' => false,
    ]);

    Sanctum::actingAs($merchantUser);

    $this->getJson('/api/seller/dashboard')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.store.store_name', 'Warung Geprek');

    $this->getJson('/api/seller/store')
        ->assertOk()
        ->assertJsonPath('data.slug', 'warung-geprek');

    $this->patchJson('/api/seller/store/status', ['store_status' => 'closed'])
        ->assertOk()
        ->assertJsonPath('data.store_status', 'closed');

    $this->patchJson('/api/seller/store/crowd', ['crowd_status' => 'high'])
        ->assertOk()
        ->assertJsonPath('data.crowd_status', 'high');

    $this->putJson('/api/seller/settings', [
        'store_name' => 'Warung Geprek Mantap',
        'address' => 'Jl. Telekomunikasi No. 1',
        'description' => 'Ayam geprek terenak',
        'contact' => '08129999999',
        'opening_time' => '09:00',
        'closing_time' => '22:00',
    ])
        ->assertOk()
        ->assertJsonPath('data.store_name', 'Warung Geprek Mantap');

    $createMenuResponse = $this->postJson('/api/seller/menus', [
        'name' => 'Ayam Geprek Jumbo',
        'category_id' => $category->id,
        'price' => 22000,
        'description' => 'Pedas mantap',
        'stock' => 15,
        'availability_status' => true,
    ]);

    $createMenuResponse
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Ayam Geprek Jumbo');

    $menuId = $createMenuResponse->json('data.id');

    $this->patchJson('/api/seller/store/go-live')
        ->assertOk()
        ->assertJsonPath('data.is_live', true);

    $this->getJson('/api/seller/menus')
        ->assertOk()
        ->assertJsonCount(1, 'data.menus');

    $this->getJson("/api/seller/menus/{$menuId}")
        ->assertOk()
        ->assertJsonPath('data.id', $menuId);

    $this->putJson("/api/seller/menus/{$menuId}", [
        'name' => 'Ayam Geprek Keju',
        'category_id' => $category->id,
        'price' => 25000,
        'description' => 'Dengan keju lumer',
        'stock' => 20,
        'availability_status' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Ayam Geprek Keju');

    $this->patchJson("/api/seller/menus/{$menuId}/toggle")
        ->assertOk()
        ->assertJsonPath('data.availability_status', false);

    $order = Order::create([
        'order_code' => 'HB-API-S01',
        'order_number' => '#ORD-AS01',
        'store_id' => $store->id,
        'customer_name' => 'Budi',
        'delivery_address' => 'Kampus',
        'order_status' => Order::STATUS_NEW,
        'subtotal' => 25000,
        'total' => 25000,
    ]);

    $this->getJson('/api/seller/orders')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 1);

    $this->getJson("/api/seller/orders/{$order->id}")
        ->assertOk()
        ->assertJsonPath('data.order_code', 'HB-API-S01');

    $this->patchJson("/api/seller/orders/{$order->id}/status", ['status' => 'completed'])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    $this->patchJson("/api/seller/orders/{$order->id}/status", ['status' => 'cooking'])
        ->assertOk()
        ->assertJsonPath('data.order_status', Order::STATUS_COOKING);

    $this->patchJson("/api/seller/orders/{$order->id}/status", ['status' => 'ready'])
        ->assertOk()
        ->assertJsonPath('data.order_status', Order::STATUS_READY);

    $this->patchJson("/api/seller/orders/{$order->id}/status", ['status' => 'completed'])
        ->assertOk()
        ->assertJsonPath('data.order_status', Order::STATUS_COMPLETED);

    $this->getJson('/api/seller/analytics')
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->getJson('/api/seller/analytics/kitchen')
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->getJson('/api/seller/analytics/optimization')
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->deleteJson("/api/seller/menus/{$menuId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Menu::find($menuId))->toBeNull();
});

test('buyer is forbidden from accessing seller api endpoints', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    Sanctum::actingAs($buyer);

    $this->getJson('/api/seller/dashboard')
        ->assertForbidden()
        ->assertJsonPath('success', false);
});

test('seller can decline new order and cancel cooking order via delete endpoint while blocking invalid states and other stores', function () {
    $merchant = User::factory()->merchant()->create();
    $otherMerchant = User::factory()->merchant()->create();

    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Vito',
        'slug' => 'warung-vito',
        'address' => 'Sukapura',
        'contact' => '08120000001',
        'opening_time' => '08:00',
        'closing_time' => '21:00',
    ]);

    $otherStore = Store::create([
        'user_id' => $otherMerchant->user_id,
        'store_name' => 'Warung Lain',
        'slug' => 'warung-lain',
        'address' => 'Sukabirus',
        'contact' => '08120000002',
        'opening_time' => '08:00',
        'closing_time' => '21:00',
    ]);

    $newOrder = Order::create([
        'order_code' => 'HB-DEL-01',
        'order_number' => '#ORD-DL01',
        'store_id' => $store->id,
        'customer_name' => 'Andi',
        'delivery_address' => 'Asrama',
        'order_status' => Order::STATUS_NEW,
        'subtotal' => 20000,
        'total' => 20000,
    ]);

    $cookingOrder = Order::create([
        'order_code' => 'HB-DEL-02',
        'order_number' => '#ORD-DL02',
        'store_id' => $store->id,
        'customer_name' => 'Budi',
        'delivery_address' => 'TULT',
        'order_status' => Order::STATUS_COOKING,
        'subtotal' => 30000,
        'total' => 30000,
    ]);

    $completedOrder = Order::create([
        'order_code' => 'HB-DEL-03',
        'order_number' => '#ORD-DL03',
        'store_id' => $store->id,
        'customer_name' => 'Citra',
        'delivery_address' => 'GKU',
        'order_status' => Order::STATUS_COMPLETED,
        'subtotal' => 15000,
        'total' => 15000,
    ]);

    $otherStoreOrder = Order::create([
        'order_code' => 'HB-DEL-04',
        'order_number' => '#ORD-DL04',
        'store_id' => $otherStore->id,
        'customer_name' => 'Dedi',
        'delivery_address' => 'FIF',
        'order_status' => Order::STATUS_NEW,
        'subtotal' => 18000,
        'total' => 18000,
    ]);

    Sanctum::actingAs($merchant);

    $this->deleteJson("/api/seller/orders/{$newOrder->id}", [
        'decline_reason' => 'Stok ayam habis.',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.order_status', Order::STATUS_DECLINED)
        ->assertJsonPath('data.decline_reason', 'Stok ayam habis.');

    $this->deleteJson("/api/seller/orders/{$cookingOrder->id}", [
        'decline_reason' => 'Gas dapur habis mendadak.',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.order_status', Order::STATUS_CANCELLED)
        ->assertJsonPath('data.decline_reason', 'Gas dapur habis mendadak.');

    $this->deleteJson("/api/seller/orders/{$completedOrder->id}")
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    $this->deleteJson("/api/seller/orders/{$otherStoreOrder->id}")
        ->assertForbidden()
        ->assertJsonPath('success', false);
});
