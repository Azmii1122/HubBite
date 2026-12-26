<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('returns 401 when unauthenticated requests call admin store or menu moderation api', function () {
    $this->getJson('/api/admin/stores')->assertUnauthorized();
    $this->getJson('/api/admin/menus')->assertUnauthorized();
});

test('returns 403 when non-admin users call admin store or menu moderation api', function () {
    $merchant = User::factory()->merchant()->create();
    Sanctum::actingAs($merchant);

    $this->getJson('/api/admin/stores')->assertForbidden();
    $this->getJson('/api/admin/menus')->assertForbidden();
});

test('allows admin to moderate stores and menus across all stores via api', function () {
    $admin = User::factory()->admin()->create();
    $merchant = User::factory()->merchant()->create(['username' => 'Merchant API']);
    $category = Category::create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat']);

    Sanctum::actingAs($admin);

    // 1. Store Moderation API CRUD
    $createStore = $this->postJson('/api/admin/stores', [
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung API Admin',
        'campus_hub' => 'Campus Hub - Selatan',
        'category' => 'Aneka Masakan',
        'address' => 'Kantin Gedung D',
        'contact' => '081234560000',
        'opening_time' => '08:00',
        'closing_time' => '21:00',
        'store_status' => 'open',
        'crowd_status' => 'low',
        'is_live' => true,
        'is_verified' => true,
    ]);

    $createStore
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.store_name', 'Warung API Admin')
        ->assertJsonPath('data.owner.username', 'Merchant API');

    $storeId = $createStore->json('data.id');

    $this->getJson('/api/admin/stores?search=Warung+API')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.status_counts.open', 1);

    $this->getJson("/api/admin/stores/{$storeId}")
        ->assertOk()
        ->assertJsonPath('data.owner.email', $merchant->email);

    $this->putJson("/api/admin/stores/{$storeId}", [
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung API Updated',
        'opening_time' => '09:00',
        'closing_time' => '22:00',
        'store_status' => 'closed',
        'crowd_status' => 'medium',
        'is_live' => false,
        'is_verified' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.store_name', 'Warung API Updated')
        ->assertJsonPath('data.store_status', 'closed');

    // 2. Menu Moderation API CRUD + Toggle
    $createMenu = $this->postJson('/api/admin/menus', [
        'store_id' => $storeId,
        'category_id' => $category->id,
        'name' => 'Mie Ayam API',
        'price' => 17000,
        'stock' => 25,
        'availability_status' => true,
    ]);

    $createMenu
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Mie Ayam API')
        ->assertJsonPath('data.store.id', $storeId);

    $menuId = $createMenu->json('data.id');

    $this->getJson("/api/admin/menus?store_id={$storeId}&category=makanan-berat")
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.summary_counts.available', 1);

    $this->getJson("/api/admin/menus/{$menuId}")
        ->assertOk()
        ->assertJsonPath('data.name', 'Mie Ayam API');

    $this->putJson("/api/admin/menus/{$menuId}", [
        'store_id' => $storeId,
        'category_id' => $category->id,
        'name' => 'Mie Ayam Bakso API',
        'price' => 21000,
        'stock' => 30,
        'availability_status' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Mie Ayam Bakso API')
        ->assertJsonPath('data.price', 21000);

    $this->patchJson("/api/admin/menus/{$menuId}/toggle")
        ->assertOk()
        ->assertJsonPath('data.availability_status', false)
        ->assertJsonPath('data.stock', 0);

    $this->deleteJson("/api/admin/menus/{$menuId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->assertSoftDeleted('menus', ['id' => $menuId]);

    $this->deleteJson("/api/admin/stores/{$storeId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseMissing('stores', ['id' => $storeId]);
});

test('returns 422 when admin moderation api receives invalid payloads', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->postJson('/api/admin/stores', [
        'store_name' => '',
        'store_status' => 'invalid',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['store_name', 'store_status']);

    $this->postJson('/api/admin/menus', [
        'store_id' => 99999,
        'name' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['store_id', 'name', 'category_id', 'price', 'stock']);

    expect(Store::count())->toBe(0)
        ->and(Menu::count())->toBe(0);
});
