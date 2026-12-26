<?php

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('returns 401 when unauthenticated requests call admin voucher api', function () {
    $this->getJson('/api/admin/vouchers')
        ->assertUnauthorized();
});

test('returns 403 when non-admin users call admin voucher api', function () {
    $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    Sanctum::actingAs($buyer);

    $this->getJson('/api/admin/vouchers')
        ->assertForbidden()
        ->assertJsonPath('success', false);

    $this->postJson('/api/admin/vouchers/generate-code')
        ->assertForbidden();
});

test('allows admin to generate, create, filter, update, toggle, and delete vouchers via api', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $generatedResponse = $this->postJson('/api/admin/vouchers/generate-code', [
        'prefix' => 'API',
        'length' => 6,
    ]);

    $generatedResponse
        ->assertOk()
        ->assertJsonPath('success', true);

    $generatedCode = $generatedResponse->json('data.code');
    expect($generatedCode)->toMatch('/^API-[A-Z0-9]{6}$/');

    $createResponse = $this->postJson('/api/admin/vouchers', [
        'code' => $generatedCode,
        'name' => 'Diskon API 15%',
        'discount_type' => Voucher::TYPE_PERCENTAGE,
        'discount_value' => 15,
        'min_order_amount' => 20000,
        'max_discount' => 12000,
        'usage_limit' => 40,
        'is_active' => true,
    ]);

    $createResponse
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.code', $generatedCode)
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.effective_status', Voucher::STATUS_ACTIVE);

    $voucherId = $createResponse->json('data.id');

    $this->assertDatabaseHas('vouchers', [
        'id' => $voucherId,
        'code' => $generatedCode,
        'is_active' => 1,
    ]);

    $this->getJson('/api/admin/vouchers?status=active')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.status_counts.active', 1)
        ->assertJsonPath('meta.status_counts.inactive', 0);

    $this->patchJson("/api/admin/vouchers/{$voucherId}/toggle")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.effective_status', Voucher::STATUS_INACTIVE);

    $this->assertDatabaseHas('vouchers', [
        'id' => $voucherId,
        'is_active' => 0,
    ]);

    $this->getJson('/api/admin/vouchers?status=inactive')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.status_counts.active', 0)
        ->assertJsonPath('meta.status_counts.inactive', 1);

    $this->getJson("/api/admin/vouchers/{$voucherId}")
        ->assertOk()
        ->assertJsonPath('data.code', $generatedCode);

    $this->putJson("/api/admin/vouchers/{$voucherId}", [
        'code' => 'HB-UPDATED',
        'name' => 'Diskon API Diperbarui',
        'discount_type' => Voucher::TYPE_FIXED,
        'discount_value' => 7500,
        'min_order_amount' => 15000,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'HB-UPDATED')
        ->assertJsonPath('data.discount_value', 7500)
        ->assertJsonPath('data.is_active', true);

    $this->assertDatabaseHas('vouchers', [
        'id' => $voucherId,
        'code' => 'HB-UPDATED',
        'discount_value' => 7500,
        'is_active' => 1,
    ]);

    $this->deleteJson("/api/admin/vouchers/{$voucherId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseMissing('vouchers', ['id' => $voucherId]);
});

test('returns 422 when voucher api receives invalid discount percentage', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->postJson('/api/admin/vouchers', [
        'name' => 'Persen Tidak Valid',
        'discount_type' => Voucher::TYPE_PERCENTAGE,
        'discount_value' => 120,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['discount_value']);

    expect(Voucher::count())->toBe(0);
});
