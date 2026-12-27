<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('root page renders customer dashboard for guests with login prompts', function () {
    $merchantUser = User::factory()->merchant()->create();
    $category = Category::create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat']);
    $store = Store::create([
        'user_id' => $merchantUser->user_id,
        'store_name' => 'Dafka Kitchen',
        'slug' => 'dafka-kitchen',
        'address' => 'Kantin A',
        'contact' => '08123456789',
    ]);
    Menu::create([
        'store_id' => $store->id,
        'category_id' => $category->id,
        'name' => 'Nasi Goreng Spesial',
        'slug' => 'nasi-goreng-spesial',
        'price' => 18000,
        'stock' => 25,
        'availability_status' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Dafka Kitchen')
        ->assertSee('Nasi Goreng Spesial')
        ->assertSee('Masuk')
        ->assertSee('Lihat & Pesan', false)
        ->assertDontSee('openProductDetail(');
});

test('guests are redirected to login when accessing warung detail, checkout, or orders', function () {
    $merchantUser = User::factory()->merchant()->create();
    $store = Store::create([
        'user_id' => $merchantUser->user_id,
        'store_name' => 'Dafka Kitchen',
        'slug' => 'dafka-kitchen',
    ]);

    $this->get(route('customer.warung.show', $store->slug))->assertRedirect(route('login'));
    $this->get(route('customer.checkout.index'))->assertRedirect(route('login'));
    $this->get(route('customer.orders.index'))->assertRedirect(route('login'));
});

test('non-floating auth pages render successfully', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk ke HubBite')
        ->assertSee('Kembali ke Beranda');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Daftar di HubBite')
        ->assertSee('Kembali ke Beranda');

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Lupa Kata Sandi?');
});
