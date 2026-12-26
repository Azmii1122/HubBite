<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('redirects guests to login when accessing admin menu moderation', function () {
    $this->get(route('admin.menus.index'))
        ->assertRedirect(route('login'));
});

test('forbids non-admin users from accessing admin menu moderation routes', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $menu = Menu::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.menus.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('admin.menus.toggle', $menu))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.menus.destroy', $menu))
        ->assertForbidden();
})->with([
    'buyer' => User::ROLE_BUYER,
    'merchant' => User::ROLE_MERCHANT,
]);

test('lists menus across all stores and filters by store, category, availability, and search', function () {
    $admin = User::factory()->admin()->create();
    $storeA = Store::factory()->create(['store_name' => 'Dafka Kitchen']);
    $storeB = Store::factory()->create(['store_name' => 'Warung Geprek']);
    $catFood = Category::create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat']);
    $catDrink = Category::create(['name' => 'Minuman Segar', 'slug' => 'minuman-segar']);

    Menu::factory()->forCategory($catFood)->create([
        'store_id' => $storeA->id,
        'name' => 'Nasi Goreng Kampus',
        'availability_status' => true,
        'stock' => 20,
    ]);

    Menu::factory()->forCategory($catDrink)->unavailable()->create([
        'store_id' => $storeB->id,
        'name' => 'Es Teh Jumbo',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.menus.index'))
        ->assertOk()
        ->assertSee('Nasi Goreng Kampus')
        ->assertSee('Dafka Kitchen')
        ->assertSee('Es Teh Jumbo')
        ->assertSee('Warung Geprek');

    $this->actingAs($admin)
        ->get(route('admin.menus.index', ['store_id' => $storeB->id]))
        ->assertOk()
        ->assertSee('Es Teh Jumbo')
        ->assertDontSee('Nasi Goreng Kampus');

    $this->actingAs($admin)
        ->get(route('admin.menus.index', ['category' => 'makanan-berat']))
        ->assertOk()
        ->assertSee('Nasi Goreng Kampus')
        ->assertDontSee('Es Teh Jumbo');

    $this->actingAs($admin)
        ->get(route('admin.menus.index', ['availability' => 'unavailable']))
        ->assertOk()
        ->assertSee('Es Teh Jumbo')
        ->assertDontSee('Nasi Goreng Kampus');

    $this->actingAs($admin)
        ->get(route('admin.menus.index', ['search' => 'Dafka']))
        ->assertOk()
        ->assertSee('Nasi Goreng Kampus')
        ->assertDontSee('Es Teh Jumbo');
});

test('allows admin to create a menu for any selected store', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create(['store_name' => 'Kantin Teknik']);
    $category = Category::create(['name' => 'Paket Hemat', 'slug' => 'paket-hemat']);

    $this->actingAs($admin)
        ->get(route('admin.menus.create', ['store_id' => $store->id]))
        ->assertOk()
        ->assertSee('Tambah Menu Baru');

    $this->actingAs($admin)
        ->post(route('admin.menus.store'), [
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Paket Ayam Katsu Admin',
            'description' => 'Ayam katsu krispi dengan nasi dan es teh.',
            'price' => 22000,
            'discount_price' => 19000,
            'stock' => 35,
            'availability_status' => '1',
            'is_bestseller' => '1',
            'is_popular_campus' => '1',
        ])
        ->assertRedirect(route('admin.menus.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('menus', [
        'store_id' => $store->id,
        'category_id' => $category->id,
        'name' => 'Paket Ayam Katsu Admin',
        'price' => 22000,
        'discount_price' => 19000,
        'stock' => 35,
        'availability_status' => 1,
        'is_bestseller' => 1,
        'is_popular_campus' => 1,
    ]);
});

test('allows admin to edit any menu including reassigning store and updating price or stock', function () {
    $admin = User::factory()->admin()->create();
    $storeA = Store::factory()->create();
    $storeB = Store::factory()->create();
    $catA = Category::create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat']);
    $catB = Category::create(['name' => 'Camilan', 'slug' => 'camilan']);
    $menu = Menu::factory()->forCategory($catA)->create([
        'store_id' => $storeA->id,
        'name' => 'Menu Awal',
        'price' => 15000,
        'stock' => 10,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.menus.edit', $menu))
        ->assertOk()
        ->assertSee('Menu Awal');

    $this->actingAs($admin)
        ->put(route('admin.menus.update', $menu), [
            'store_id' => $storeB->id,
            'category_id' => $catB->id,
            'name' => 'Menu Diperbarui Admin',
            'description' => 'Deskripsi baru',
            'price' => 18500,
            'stock' => 40,
            'availability_status' => '0',
            'is_bestseller' => '0',
            'is_popular_campus' => '1',
        ])
        ->assertRedirect(route('admin.menus.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('menus', [
        'id' => $menu->id,
        'store_id' => $storeB->id,
        'category_id' => $catB->id,
        'name' => 'Menu Diperbarui Admin',
        'price' => 18500,
        'stock' => 40,
        'availability_status' => 0,
        'is_popular_campus' => 1,
    ]);
});

test('allows admin to toggle menu availability status and updates stock in database', function () {
    $admin = User::factory()->admin()->create();
    $menu = Menu::factory()->create([
        'availability_status' => true,
        'stock' => 20,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.menus.index'))
        ->patch(route('admin.menus.toggle', $menu))
        ->assertRedirect(route('admin.menus.index'))
        ->assertSessionHas('success');

    $menu->refresh();
    expect($menu->availability_status)->toBeFalse()
        ->and($menu->stock)->toBe(0);

    $this->actingAs($admin)
        ->patchJson(route('admin.menus.toggle', $menu))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('availability_status', true)
        ->assertJsonPath('stock', 10);

    $menu->refresh();
    expect($menu->availability_status)->toBeTrue()
        ->and($menu->stock)->toBe(10);
});

test('allows admin to soft delete any menu from the catalog', function () {
    $admin = User::factory()->admin()->create();
    $menu = Menu::factory()->create(['name' => 'Menu Dihapus Admin']);

    $this->actingAs($admin)
        ->delete(route('admin.menus.destroy', $menu))
        ->assertRedirect(route('admin.menus.index'))
        ->assertSessionHas('success');

    $this->assertSoftDeleted('menus', ['id' => $menu->id]);
});

test('validates required menu fields when admin creates a menu', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.menus.store'), [])
        ->assertSessionHasErrors([
            'store_id' => 'Toko / warung pemilik menu wajib dipilih.',
            'name' => 'Nama menu wajib diisi.',
            'category_id' => 'Kategori menu wajib dipilih.',
            'price' => 'Harga menu wajib diisi.',
            'stock' => 'Jumlah stok wajib diisi.',
            'availability_status' => 'Status ketersediaan wajib dipilih.',
        ]);

    expect(Menu::count())->toBe(0);
});
