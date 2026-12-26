<?php

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('redirects guests to login when accessing admin voucher management', function () {
    $this->get(route('admin.vouchers.index'))
        ->assertRedirect(route('login'));
});

test('forbids non-admin users from accessing admin voucher management routes', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $voucher = Voucher::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.vouchers.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.vouchers.generate-code'))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('admin.vouchers.toggle', $voucher))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.vouchers.destroy', $voucher))
        ->assertForbidden();
})->with([
    'buyer' => User::ROLE_BUYER,
    'merchant' => User::ROLE_MERCHANT,
]);

test('lists vouchers and filters active, inactive, and searched records accurately', function () {
    $admin = User::factory()->admin()->create();

    Voucher::factory()->create([
        'code' => 'HB-AKTIF01',
        'name' => 'Voucher Aktif Kampus',
        'is_active' => true,
        'created_by' => $admin->user_id,
    ]);

    Voucher::factory()->inactive()->create([
        'code' => 'HB-MATI01',
        'name' => 'Voucher Dimatikan',
        'created_by' => $admin->user_id,
    ]);

    Voucher::factory()->expired()->create([
        'code' => 'HB-EXPIRED01',
        'name' => 'Voucher Kedaluwarsa',
        'created_by' => $admin->user_id,
    ]);

    Voucher::factory()->exhausted()->create([
        'code' => 'HB-HABIS01',
        'name' => 'Voucher Kuota Habis',
        'created_by' => $admin->user_id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.vouchers.index'))
        ->assertOk()
        ->assertSee('HB-AKTIF01')
        ->assertSee('HB-MATI01')
        ->assertSee('HB-EXPIRED01')
        ->assertSee('HB-HABIS01');

    $this->actingAs($admin)
        ->get(route('admin.vouchers.index', ['status' => 'active']))
        ->assertOk()
        ->assertSee('HB-AKTIF01')
        ->assertDontSee('HB-MATI01')
        ->assertDontSee('HB-EXPIRED01')
        ->assertDontSee('HB-HABIS01');

    $this->actingAs($admin)
        ->get(route('admin.vouchers.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertSee('HB-MATI01')
        ->assertSee('HB-EXPIRED01')
        ->assertSee('HB-HABIS01')
        ->assertDontSee('HB-AKTIF01');

    $this->actingAs($admin)
        ->get(route('admin.vouchers.index', ['search' => 'EXPIRED01']))
        ->assertOk()
        ->assertSee('HB-EXPIRED01')
        ->assertDontSee('HB-AKTIF01');
});

test('generates a unique voucher code via admin generator endpoint', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->postJson(route('admin.vouchers.generate-code'), [
        'prefix' => 'PROMO',
        'length' => 6,
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($response->json('code'))->toMatch('/^PROMO-[A-Z0-9]{6}$/');
});

test('creates vouchers with custom normalized code and auto-generated code in the database', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.vouchers.create'))
        ->assertOk()
        ->assertSee('Generate Voucher Baru');

    $this->actingAs($admin)
        ->post(route('admin.vouchers.store'), [
            'code' => '  hb-hemat20  ',
            'name' => 'Diskon Hemat 20%',
            'description' => 'Promo khusus mahasiswa',
            'discount_type' => Voucher::TYPE_PERCENTAGE,
            'discount_value' => 20,
            'min_order_amount' => 15000,
            'max_discount' => 10000,
            'usage_limit' => 50,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.vouchers.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('vouchers', [
        'code' => 'HB-HEMAT20',
        'name' => 'Diskon Hemat 20%',
        'discount_type' => Voucher::TYPE_PERCENTAGE,
        'discount_value' => 20,
        'min_order_amount' => 15000,
        'max_discount' => 10000,
        'usage_limit' => 50,
        'is_active' => 1,
        'created_by' => $admin->user_id,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.vouchers.store'), [
            'code' => '',
            'name' => 'Voucher Auto Generate',
            'discount_type' => Voucher::TYPE_FIXED,
            'discount_value' => 5000,
            'is_active' => '0',
        ])
        ->assertRedirect(route('admin.vouchers.index'));

    $autoVoucher = Voucher::where('name', 'Voucher Auto Generate')->first();

    expect($autoVoucher)->not->toBeNull()
        ->and($autoVoucher->code)->toMatch('/^HB-[A-Z0-9]{8}$/')
        ->and($autoVoucher->is_active)->toBeFalse();
});

test('updates an existing voucher and persists changes to the database', function () {
    $admin = User::factory()->admin()->create();
    $voucher = Voucher::factory()->percentage(15, 8000)->create([
        'code' => 'HB-LAMA15',
        'name' => 'Promo Lama',
        'is_active' => true,
        'created_by' => $admin->user_id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.vouchers.edit', $voucher))
        ->assertOk()
        ->assertSee('HB-LAMA15');

    $this->actingAs($admin)
        ->put(route('admin.vouchers.update', $voucher), [
            'code' => 'hb-baru10k',
            'name' => 'Promo Baru Rp 10.000',
            'description' => 'Diperbarui oleh admin',
            'discount_type' => Voucher::TYPE_FIXED,
            'discount_value' => 10000,
            'min_order_amount' => 25000,
            'max_discount' => 5000,
            'usage_limit' => 200,
            'is_active' => '0',
        ])
        ->assertRedirect(route('admin.vouchers.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('vouchers', [
        'id' => $voucher->id,
        'code' => 'HB-BARU10K',
        'name' => 'Promo Baru Rp 10.000',
        'discount_type' => Voucher::TYPE_FIXED,
        'discount_value' => 10000,
        'min_order_amount' => 25000,
        'max_discount' => null,
        'usage_limit' => 200,
        'is_active' => 0,
    ]);
});

test('toggles voucher active status between active and inactive in the database', function () {
    $admin = User::factory()->admin()->create();
    $voucher = Voucher::factory()->create([
        'code' => 'HB-TOGGLE01',
        'is_active' => true,
        'created_by' => $admin->user_id,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.vouchers.index'))
        ->patch(route('admin.vouchers.toggle', $voucher))
        ->assertRedirect(route('admin.vouchers.index'))
        ->assertSessionHas('success');

    expect($voucher->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patchJson(route('admin.vouchers.toggle', $voucher))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('is_active', true);

    expect($voucher->fresh()->is_active)->toBeTrue();
});

test('deletes a voucher permanently from the database', function () {
    $admin = User::factory()->admin()->create();
    $voucher = Voucher::factory()->create([
        'code' => 'HB-HAPUS01',
        'created_by' => $admin->user_id,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.vouchers.destroy', $voucher))
        ->assertRedirect(route('admin.vouchers.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($voucher);
});

test('validates required and constrained fields when storing vouchers', function () {
    $admin = User::factory()->admin()->create();
    Voucher::factory()->create(['code' => 'HB-DUPLIKAT']);

    $this->actingAs($admin)
        ->post(route('admin.vouchers.store'), [])
        ->assertSessionHasErrors([
            'name' => 'Nama voucher wajib diisi.',
            'discount_type' => 'Tipe diskon wajib dipilih.',
            'discount_value' => 'Nilai diskon wajib diisi.',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.vouchers.store'), [
            'code' => 'HB-DUPLIKAT',
            'name' => 'Voucher Salah',
            'discount_type' => Voucher::TYPE_PERCENTAGE,
            'discount_value' => 150,
            'starts_at' => '2026-12-30 10:00:00',
            'expires_at' => '2026-12-25 10:00:00',
        ])
        ->assertSessionHasErrors([
            'code' => 'Kode voucher ini sudah digunakan. Silakan gunakan atau generate kode lain.',
            'discount_value' => 'Diskon persentase tidak boleh melebihi 100%.',
            'expires_at' => 'Tanggal kedaluwarsa harus sama atau setelah tanggal mulai.',
        ]);

    expect(Voucher::count())->toBe(1);
});
