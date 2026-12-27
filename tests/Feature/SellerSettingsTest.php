<?php

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('seller can manage 2-tab settings (account/password and operational/banner) via api and banner appears on customer warung', function () {
    $merchant = User::factory()->merchant()->create([
        'username' => 'Pemilik Lama',
        'email' => 'seller@hubbite.test',
        'password' => Hash::make('oldpassword'),
    ]);
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Awal',
        'slug' => 'warung-awal',
        'address' => 'Kantin Lama',
        'contact' => '0811111111',
        'opening_time' => '08:00',
        'closing_time' => '20:00',
    ]);

    Sanctum::actingAs($merchant);

    // Get combined settings
    $this->getJson('/api/seller/settings')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.account.email', 'seller@hubbite.test')
        ->assertJsonPath('data.store.store_name', 'Warung Awal');

    // Get owner account profile (Tab 1)
    $this->getJson('/api/seller/settings/account')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.account.email', 'seller@hubbite.test')
        ->assertJsonPath('data.contact', '0811111111')
        ->assertJsonPath('data.store_id', $store->id);

    // Tab 1: Update owner identity & contact
    $this->putJson('/api/seller/settings/account', [
        'username' => 'Pemilik Baru',
        'email' => 'sellerbaru@hubbite.test',
        'contact' => '081299998888',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.account.username', 'Pemilik Baru')
        ->assertJsonPath('data.store.contact', '081299998888');

    // Tab 1: Update password via PATCH (and PUT remains supported)
    $this->patchJson('/api/seller/settings/password', [
        'current_password' => 'oldpassword',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Hash::check('newpassword123', $merchant->fresh()->password))->toBeTrue();

    $this->putJson('/api/seller/settings/password', [
        'current_password' => 'newpassword123',
        'password' => 'newerpassword123',
        'password_confirmation' => 'newerpassword123',
    ])
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Hash::check('newerpassword123', $merchant->fresh()->password))->toBeTrue();

    // Tab 2: Update operational & banner URL
    $bannerUrl = 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1200&q=80';

    $this->putJson('/api/seller/settings', [
        'store_name' => 'Warung Baru Spesial',
        'description' => 'Sajian hangat setiap hari',
        'address' => 'Gedung TULT Lt. 1',
        'opening_time' => '07:30',
        'closing_time' => '21:30',
        'banner_image_url' => $bannerUrl,
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.store_name', 'Warung Baru Spesial')
        ->assertJsonPath('data.banner_image', $bannerUrl);

    // Customer sees updated banner & hours on warung detail (Web & API)
    $this->actingAs($buyer)
        ->get(route('customer.warung.show', $store->slug))
        ->assertOk()
        ->assertSee($bannerUrl)
        ->assertSee('07:30 - 21:30 WIB');

    Sanctum::actingAs($buyer);
    $this->getJson("/api/customer/warung/{$store->slug}")
        ->assertOk()
        ->assertJsonPath('data.warung.banner_image', $bannerUrl)
        ->assertJsonPath('data.warung.opening_time', '07:30');
});

test('seller can update account, password, and operational settings via web 2-tab page', function () {
    $merchant = User::factory()->merchant()->create([
        'password' => Hash::make('password'),
    ]);
    $store = Store::create([
        'user_id' => $merchant->user_id,
        'store_name' => 'Warung Web',
        'slug' => 'warung-web',
        'address' => 'Kantin B',
        'contact' => '08123456',
        'opening_time' => '08:00',
        'closing_time' => '20:00',
    ]);

    $this->actingAs($merchant)
        ->get(route('seller.settings.index'))
        ->assertOk()
        ->assertSee('Akun &amp; Identitas Pemilik', false)
        ->assertSee('Operasional &amp; Banner Toko', false);

    $this->actingAs($merchant)
        ->put(route('seller.settings.account'), [
            'name' => 'Owner Web Updated',
            'email' => 'ownerweb@hubbite.test',
            'contact' => '0899887766',
        ])
        ->assertRedirect(route('seller.settings.index', ['tab' => 'account']));

    expect($merchant->fresh()->username)->toBe('Owner Web Updated')
        ->and($store->fresh()->contact)->toBe('0899887766');

    $this->actingAs($merchant)
        ->put(route('seller.settings.password'), [
            'current_password' => 'password',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])
        ->assertRedirect(route('seller.settings.index', ['tab' => 'account']));

    expect(Hash::check('newsecret123', $merchant->fresh()->password))->toBeTrue();

    $bannerUrl = 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1200';
    $this->actingAs($merchant)
        ->put(route('seller.settings.update'), [
            'store_name' => 'Warung Web Baru',
            'description' => 'Deskripsi terbaru',
            'address' => 'Kantin Utama',
            'opening_time' => '09:00',
            'closing_time' => '22:00',
            'banner_image_url' => $bannerUrl,
        ])
        ->assertRedirect(route('seller.settings.index', ['tab' => 'operational']));

    expect($store->fresh()->store_name)->toBe('Warung Web Baru')
        ->and($store->fresh()->banner_image)->toBe($bannerUrl);
});
