<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('redirects guests to login when accessing admin seller moderation', function () {
    $this->get(route('admin.stores.index'))
        ->assertRedirect(route('login'));
});

test('forbids non-admin users from accessing admin seller moderation routes', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $store = Store::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.stores.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.stores.show', $store))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.stores.destroy', $store))
        ->assertForbidden();
})->with([
    'buyer' => User::ROLE_BUYER,
    'merchant' => User::ROLE_MERCHANT,
]);

test('lists all registered stores and filters by status and search query', function () {
    $admin = User::factory()->admin()->create();
    $ownerA = User::factory()->merchant()->create([
        'username' => 'Ibu Sari',
        'email' => 'sari@hubbite.test',
    ]);
    $ownerB = User::factory()->merchant()->create([
        'username' => 'Pak Budi',
        'email' => 'budi@hubbite.test',
    ]);

    Store::factory()->create([
        'user_id' => $ownerA->user_id,
        'store_name' => 'Warung Bu Sari',
        'store_status' => 'open',
        'is_live' => true,
        'is_verified' => true,
    ]);

    Store::factory()->closed()->unverified()->offline()->create([
        'user_id' => $ownerB->user_id,
        'store_name' => 'Kedai Kopi Budi',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.stores.index'))
        ->assertOk()
        ->assertSee('Warung Bu Sari')
        ->assertSee('Ibu Sari')
        ->assertSee('Kedai Kopi Budi')
        ->assertSee('Pak Budi');

    $this->actingAs($admin)
        ->get(route('admin.stores.index', ['status' => 'unverified']))
        ->assertOk()
        ->assertSee('Kedai Kopi Budi')
        ->assertDontSee('Warung Bu Sari');

    $this->actingAs($admin)
        ->get(route('admin.stores.index', ['search' => 'sari@hubbite.test']))
        ->assertOk()
        ->assertSee('Warung Bu Sari')
        ->assertDontSee('Kedai Kopi Budi');
});

test('shows complete store detail including owner identity and store menus', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->merchant()->create([
        'username' => 'Dafka Owner',
        'email' => 'dafka@hubbite.test',
    ]);
    $category = Category::create([
        'name' => 'Makanan Berat',
        'slug' => 'makanan-berat',
    ]);
    $store = Store::factory()->create([
        'user_id' => $owner->user_id,
        'store_name' => 'Dafka Kitchen Central',
        'address' => 'Kantin Gedung A Lt. 1',
        'contact' => '081234567890',
    ]);
    Menu::factory()->forCategory($category)->create([
        'store_id' => $store->id,
        'name' => 'Nasi Goreng Andalan',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.stores.show', $store))
        ->assertOk()
        ->assertSee('Dafka Kitchen Central')
        ->assertSee('Dafka Owner')
        ->assertSee('dafka@hubbite.test')
        ->assertSee('Kantin Gedung A Lt. 1')
        ->assertSee('081234567890')
        ->assertSee('Nasi Goreng Andalan');
});

test('allows admin to manually create a new store and persist it to database', function () {
    $admin = User::factory()->admin()->create();
    $merchant = User::factory()->merchant()->create(['username' => 'Seller Baru']);

    $this->actingAs($admin)
        ->get(route('admin.stores.create'))
        ->assertOk()
        ->assertSee('Tambah Toko Manual');

    $this->actingAs($admin)
        ->post(route('admin.stores.store'), [
            'user_id' => $merchant->user_id,
            'store_name' => 'Kantin Nusantara Manual',
            'campus_hub' => 'Campus Hub - Barat',
            'category' => 'Masakan Rumahan',
            'description' => 'Ditambahkan manual oleh admin.',
            'address' => 'Gedung Fakultas Teknik',
            'contact' => '081299998888',
            'opening_time' => '07:30',
            'closing_time' => '20:30',
            'store_status' => 'open',
            'crowd_status' => 'medium',
            'is_live' => '1',
            'is_verified' => '1',
            'allow_delivery' => '1',
            'is_popular' => '0',
        ])
        ->assertRedirect(route('admin.stores.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('stores', [
        'user_id' => $merchant->user_id,
        'store_name' => 'Kantin Nusantara Manual',
        'slug' => 'kantin-nusantara-manual',
        'campus_hub' => 'Campus Hub - Barat',
        'store_status' => 'open',
        'crowd_status' => 'medium',
        'is_live' => 1,
        'is_verified' => 1,
    ]);
});

test('allows admin to edit and update an existing store in database', function () {
    $admin = User::factory()->admin()->create();
    $oldOwner = User::factory()->merchant()->create();
    $newOwner = User::factory()->merchant()->create(['username' => 'Pemilik Baru']);
    $store = Store::factory()->create([
        'user_id' => $oldOwner->user_id,
        'store_name' => 'Warung Lama',
        'slug' => 'warung-lama',
        'is_verified' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.stores.edit', $store))
        ->assertOk()
        ->assertSee('Warung Lama');

    $this->actingAs($admin)
        ->put(route('admin.stores.update', $store), [
            'user_id' => $newOwner->user_id,
            'store_name' => 'Warung Baru Terverifikasi',
            'slug' => 'warung-baru-terverifikasi',
            'campus_hub' => 'Campus Hub - Timur',
            'category' => 'Ayam & Sambal',
            'address' => 'Jl. Sukapura No. 99',
            'contact' => '081355556666',
            'opening_time' => '09:00',
            'closing_time' => '22:00',
            'store_status' => 'closed',
            'crowd_status' => 'high',
            'is_live' => '0',
            'is_verified' => '1',
            'allow_delivery' => '0',
            'is_popular' => '1',
        ])
        ->assertRedirect(route('admin.stores.show', $store))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('stores', [
        'id' => $store->id,
        'user_id' => $newOwner->user_id,
        'store_name' => 'Warung Baru Terverifikasi',
        'slug' => 'warung-baru-terverifikasi',
        'store_status' => 'closed',
        'crowd_status' => 'high',
        'is_live' => 0,
        'is_verified' => 1,
        'allow_delivery' => 0,
        'is_popular' => 1,
    ]);
});

test('allows admin to delete a store permanently from database', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create(['store_name' => 'Warung Akan Dihapus']);

    $this->actingAs($admin)
        ->delete(route('admin.stores.destroy', $store))
        ->assertRedirect(route('admin.stores.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($store);
});

test('validates required store fields when admin creates a store', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.stores.store'), [])
        ->assertSessionHasErrors([
            'store_name' => 'Nama toko / warung wajib diisi.',
            'opening_time' => 'Jam buka wajib diisi.',
            'closing_time' => 'Jam tutup wajib diisi.',
            'store_status' => 'Status operasional toko wajib dipilih.',
            'crowd_status' => 'Status keramaian toko wajib dipilih.',
        ]);

    expect(Store::count())->toBe(0);
});
