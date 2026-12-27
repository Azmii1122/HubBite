<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('shows only currently active vouchers on customer checkout page', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

    Voucher::factory()->create([
        'code' => 'HB-AKTIFBUYER',
        'name' => 'Promo Aktif Pembeli',
        'is_active' => true,
    ]);
    Voucher::factory()->inactive()->create([
        'code' => 'HB-NONAKTIFBUYER',
        'name' => 'Promo Nonaktif Pembeli',
    ]);
    Voucher::factory()->expired()->create([
        'code' => 'HB-EXPIREDBUYER',
        'name' => 'Promo Expired Pembeli',
    ]);

    $this->actingAs($buyer)
        ->get(route('customer.checkout.index'))
        ->assertOk()
        ->assertSee('HB-AKTIFBUYER')
        ->assertDontSee('HB-NONAKTIFBUYER')
        ->assertDontSee('HB-EXPIREDBUYER');
});

test('validates and applies fixed and percentage vouchers during web checkout and increments used_count', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    $category = Category::create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat']);
    $store = Store::factory()->create();
    $menu = Menu::factory()->forCategory($category)->create([
        'store_id' => $store->id,
        'price' => 20000,
    ]);

    $voucher = Voucher::factory()->percentage(25, 8000)->create([
        'code' => 'HB-HEMAT25',
        'min_order_amount' => 30000,
        'usage_limit' => 1,
        'used_count' => 0,
        'is_active' => true,
    ]);

    // Preview voucher (25% of 40.000 = 10.000, capped at max_discount = 8.000)
    $this->actingAs($buyer)
        ->postJson(route('customer.checkout.apply-voucher'), [
            'voucher_code' => 'hb-hemat25',
            'subtotal' => 40000,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.voucher.code', 'HB-HEMAT25')
        ->assertJsonPath('data.discount_amount', 8000)
        ->assertJsonPath('data.final_subtotal', 32000);

    // Checkout with voucher applied (subtotal 40.000 - discount 8.000 + delivery 3.000 = 35.000)
    $checkoutResponse = $this->actingAs($buyer)->postJson(route('customer.checkout.process'), [
        'customer_name' => 'Budi Pembeli',
        'delivery_address' => 'Asrama Gedung 1',
        'delivery_type' => 'reguler',
        'delivery_fee' => 3000,
        'payment_method' => 'tunai',
        'voucher_code' => 'HB-HEMAT25',
        'items' => [
            [
                'menu_id' => $menu->id,
                'quantity' => 2,
            ],
        ],
        'subtotal' => 40000,
        'total' => 35000,
    ]);

    $checkoutResponse
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('voucher_code', 'HB-HEMAT25')
        ->assertJsonPath('discount_amount', 8000)
        ->assertJsonPath('total', 35000);

    $orderCode = $checkoutResponse->json('order_code');
    $order = Order::where('order_code', $orderCode)->firstOrFail();

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'voucher_id' => $voucher->id,
        'voucher_code' => 'HB-HEMAT25',
        'subtotal' => 40000,
        'discount_amount' => 8000,
        'total' => 35000,
    ]);

    $this->assertDatabaseHas('payments', [
        'order_id' => $order->id,
        'amount' => 35000,
    ]);

    expect($voucher->fresh()->used_count)->toBe(1)
        ->and($voucher->fresh()->isExhausted())->toBeTrue();

    // Receipt & order history show voucher code and discount
    $this->actingAs($buyer)
        ->get(route('customer.checkout.success', $orderCode))
        ->assertOk()
        ->assertSee('HB-HEMAT25')
        ->assertSee('8.000');

    $this->actingAs($buyer)
        ->get(route('customer.orders.index'))
        ->assertOk()
        ->assertSee('HB-HEMAT25')
        ->assertSee('8.000');

    // Second attempt must fail because usage_limit=1 is now exhausted
    $this->actingAs($buyer)
        ->postJson(route('customer.checkout.process'), [
            'customer_name' => 'Budi Pembeli',
            'delivery_address' => 'Asrama Gedung 1',
            'delivery_type' => 'reguler',
            'delivery_fee' => 3000,
            'payment_method' => 'tunai',
            'voucher_code' => 'HB-HEMAT25',
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'quantity' => 2,
                ],
            ],
            'subtotal' => 40000,
            'total' => 35000,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('status', 'error')
        ->assertJsonPath('message', "Kuota pemakaian voucher 'HB-HEMAT25' sudah habis.");

    expect(Order::count())->toBe(1);
});

test('rejects invalid, inactive, expired, scheduled, and below-minimum vouchers with clear messages', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

    Voucher::factory()->inactive()->create(['code' => 'HB-OFF']);
    Voucher::factory()->expired()->create(['code' => 'HB-EXP']);
    Voucher::factory()->scheduled()->create(['code' => 'HB-SOON']);
    Voucher::factory()->create([
        'code' => 'HB-MIN50K',
        'min_order_amount' => 50000,
        'discount_value' => 5000,
    ]);

    $this->actingAs($buyer)
        ->postJson(route('customer.checkout.apply-voucher'), [
            'voucher_code' => 'HB-TIDAKADA',
            'subtotal' => 20000,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Kode voucher 'HB-TIDAKADA' tidak ditemukan.");

    $this->actingAs($buyer)
        ->postJson(route('customer.checkout.apply-voucher'), [
            'voucher_code' => 'HB-OFF',
            'subtotal' => 20000,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Voucher 'HB-OFF' sedang tidak aktif.");

    $this->actingAs($buyer)
        ->postJson(route('customer.checkout.apply-voucher'), [
            'voucher_code' => 'HB-EXP',
            'subtotal' => 20000,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Voucher 'HB-EXP' sudah kedaluwarsa.");

    $this->actingAs($buyer)
        ->postJson(route('customer.checkout.apply-voucher'), [
            'voucher_code' => 'HB-SOON',
            'subtotal' => 20000,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Voucher 'HB-SOON' belum mulai berlaku.");

    $this->actingAs($buyer)
        ->postJson(route('customer.checkout.apply-voucher'), [
            'voucher_code' => 'HB-MIN50K',
            'subtotal' => 20000,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Minimal belanja untuk voucher 'HB-MIN50K' adalah Rp 50.000.");
});

test('allows buyer to list active vouchers, preview discount, and checkout with voucher via api', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    $category = Category::create(['name' => 'Makanan Berat', 'slug' => 'makanan-berat']);
    $store = Store::factory()->create();
    $menu = Menu::factory()->forCategory($category)->create([
        'store_id' => $store->id,
        'price' => 18000,
    ]);

    $voucher = Voucher::factory()->create([
        'code' => 'HB-API5K',
        'discount_type' => Voucher::TYPE_FIXED,
        'discount_value' => 5000,
        'min_order_amount' => 15000,
        'usage_limit' => 10,
        'used_count' => 0,
        'is_active' => true,
    ]);
    Voucher::factory()->inactive()->create(['code' => 'HB-APIOFF']);

    Sanctum::actingAs($buyer);

    $this->getJson('/api/customer/vouchers')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'HB-API5K');

    $this->postJson('/api/customer/checkout/apply-voucher', [
        'voucher_code' => 'HB-API5K',
        'subtotal' => 18000,
    ])
        ->assertOk()
        ->assertJsonPath('data.discount_amount', 5000)
        ->assertJsonPath('data.final_subtotal', 13000);

    $this->postJson('/api/customer/checkout/process', [
        'customer_name' => 'Pembeli API',
        'delivery_address' => 'Gedung TULT',
        'delivery_type' => 'pickup',
        'delivery_fee' => 0,
        'payment_method' => 'qris',
        'voucher_code' => 'HB-API5K',
        'items' => [
            [
                'menu_id' => $menu->id,
                'quantity' => 1,
            ],
        ],
        'subtotal' => 18000,
        'total' => 13000,
    ])
        ->assertCreated()
        ->assertJsonPath('data.voucher_code', 'HB-API5K')
        ->assertJsonPath('data.discount_amount', 5000)
        ->assertJsonPath('data.total', 13000);

    expect($voucher->fresh()->used_count)->toBe(1);
});
