<?php

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('admin can manage users and orders via api', function () {
    $admin = User::factory()->admin()->create();
    $merchant = User::factory()->merchant()->create();
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Dafka Kitchen',
        'slug' => 'dafka-kitchen',
    ]);

    Sanctum::actingAs($admin);

    $createUserResponse = $this->postJson('/api/admin/users', [
        'username' => 'Siti Pembeli',
        'email' => 'siti@hubbite.test',
        'role' => User::ROLE_BUYER,
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ]);

    $createUserResponse
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.email', 'siti@hubbite.test');

    $userId = $createUserResponse->json('data.user_id');

    $this->getJson('/api/admin/users?search=Siti')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 1);

    $this->getJson("/api/admin/users/{$userId}")
        ->assertOk()
        ->assertJsonPath('data.username', 'Siti Pembeli');

    $this->putJson("/api/admin/users/{$userId}", [
        'username' => 'Siti Merchant',
        'email' => 'siti@hubbite.test',
        'role' => User::ROLE_MERCHANT,
    ])
        ->assertOk()
        ->assertJsonPath('data.role', User::ROLE_MERCHANT);

    $this->putJson("/api/admin/users/{$admin->user_id}", [
        'username' => $admin->username,
        'email' => $admin->email,
        'role' => User::ROLE_BUYER,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    $this->deleteJson("/api/admin/users/{$admin->user_id}")
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    $this->deleteJson("/api/admin/users/{$userId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $createOrderResponse = $this->postJson('/api/admin/orders', [
        'store_id' => $store->id,
        'customer_name' => 'Test Buyer API',
        'item_name' => 'Mie Goreng Spesial',
        'total_price' => 20000,
    ]);

    $createOrderResponse
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.customer_name', 'Test Buyer API');

    $orderId = $createOrderResponse->json('data.id');

    $this->getJson('/api/admin/orders?search=Test+Buyer+API')
        ->assertOk()
        ->assertJsonPath('meta.total', 1);

    $this->getJson("/api/admin/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('data.id', $orderId);

    $this->putJson("/api/admin/orders/{$orderId}", [
        'order_status' => Order::STATUS_COMPLETED,
        'payment_status' => 'paid',
    ])
        ->assertOk()
        ->assertJsonPath('data.order_status', Order::STATUS_COMPLETED)
        ->assertJsonPath('data.payment_status', 'paid');

    $this->deleteJson("/api/admin/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseMissing('orders', ['id' => $orderId]);
});

test('non-admin users cannot access admin api endpoints', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    Sanctum::actingAs($buyer);

    $this->getJson('/api/admin/users')
        ->assertForbidden()
        ->assertJsonPath('success', false);

    $this->getJson('/api/admin/orders')
        ->assertForbidden()
        ->assertJsonPath('success', false);
});
