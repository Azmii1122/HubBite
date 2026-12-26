<?php

namespace App\Services\Voucher;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Generate a unique uppercase voucher code checked against the database.
     */
    public function generateUniqueCode(string $prefix = 'HB', int $length = 8): string
    {
        $sanitizedPrefix = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($prefix))) ?? '';
        $sanitizedPrefix = substr($sanitizedPrefix !== '' ? $sanitizedPrefix : 'HB', 0, 10);
        $randomLength = min(max($length, 4), 16);
        $alphabetLength = strlen(self::CODE_ALPHABET);

        do {
            $randomPart = '';
            for ($i = 0; $i < $randomLength; $i++) {
                $randomPart .= self::CODE_ALPHABET[random_int(0, $alphabetLength - 1)];
            }

            $candidate = "{$sanitizedPrefix}-{$randomPart}";
        } while (Voucher::where('code', $candidate)->exists());

        return $candidate;
    }

    /**
     * List vouchers with search, active/inactive filter, pagination, and summary counts.
     *
     * @return array{
     *     vouchers: LengthAwarePaginator,
     *     statusCounts: array<string, int>,
     *     discountTypes: array<string, string>,
     *     search: string,
     *     selectedStatus: string
     * }
     */
    public function list(string $search = '', string $status = 'semua', int $perPage = 10): array
    {
        $search = trim($search);
        $selectedStatus = $this->normalizeStatusFilter($status);
        $discountTypes = Voucher::discountTypes();

        $query = Voucher::with('creator');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        if ($selectedStatus === 'active') {
            $query->currentlyActive();
        } elseif ($selectedStatus === 'inactive') {
            $query->currentlyInactive();
        }

        $vouchers = $query->latest()->paginate($perPage)->withQueryString();

        $statusCounts = [
            'semua' => Voucher::count(),
            'active' => Voucher::currentlyActive()->count(),
            'inactive' => Voucher::currentlyInactive()->count(),
        ];

        return compact('vouchers', 'statusCounts', 'discountTypes', 'search', 'selectedStatus');
    }

    /**
     * Create a new voucher record in the database.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(User $actor, array $validated): Voucher
    {
        $code = ! empty($validated['code'])
            ? strtoupper(trim((string) $validated['code']))
            : $this->generateUniqueCode();

        $discountType = (string) $validated['discount_type'];

        $voucher = Voucher::create([
            'code' => $code,
            'name' => trim((string) $validated['name']),
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'discount_type' => $discountType,
            'discount_value' => (float) $validated['discount_value'],
            'min_order_amount' => isset($validated['min_order_amount']) && $validated['min_order_amount'] !== ''
                ? (float) $validated['min_order_amount']
                : 0,
            'max_discount' => $discountType === Voucher::TYPE_PERCENTAGE
                && isset($validated['max_discount'])
                && $validated['max_discount'] !== ''
                ? (float) $validated['max_discount']
                : null,
            'usage_limit' => isset($validated['usage_limit']) && $validated['usage_limit'] !== ''
                ? (int) $validated['usage_limit']
                : null,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'created_by' => $actor->user_id,
        ]);

        return $voucher->load('creator');
    }

    /**
     * Update an existing voucher in the database.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Voucher $voucher, array $validated): Voucher
    {
        $discountType = (string) $validated['discount_type'];

        $voucher->update([
            'code' => strtoupper(trim((string) $validated['code'])),
            'name' => trim((string) $validated['name']),
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'discount_type' => $discountType,
            'discount_value' => (float) $validated['discount_value'],
            'min_order_amount' => isset($validated['min_order_amount']) && $validated['min_order_amount'] !== ''
                ? (float) $validated['min_order_amount']
                : 0,
            'max_discount' => $discountType === Voucher::TYPE_PERCENTAGE
                && isset($validated['max_discount'])
                && $validated['max_discount'] !== ''
                ? (float) $validated['max_discount']
                : null,
            'usage_limit' => isset($validated['usage_limit']) && $validated['usage_limit'] !== ''
                ? (int) $validated['usage_limit']
                : null,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => array_key_exists('is_active', $validated)
                ? (bool) $validated['is_active']
                : $voucher->is_active,
        ]);

        return $voucher->fresh(['creator']);
    }

    /**
     * Toggle voucher active flag and persist to database.
     *
     * @return array{voucher: Voucher, is_active: bool, message: string}
     */
    public function toggleActive(Voucher $voucher): array
    {
        $nextState = ! $voucher->is_active;

        $voucher->update([
            'is_active' => $nextState,
        ]);

        $fresh = $voucher->fresh(['creator']);
        $stateText = $nextState ? 'diaktifkan' : 'dinonaktifkan';

        return [
            'voucher' => $fresh,
            'is_active' => $nextState,
            'message' => "Voucher '{$fresh->code}' berhasil {$stateText}.",
        ];
    }

    /**
     * Delete a voucher permanently from the database.
     */
    public function delete(Voucher $voucher): string
    {
        $code = $voucher->code;
        $voucher->delete();

        return $code;
    }

    /**
     * List currently active and usable vouchers for buyers on checkout.
     *
     * @return Collection<int, Voucher>
     */
    public function listAvailableForCustomer(): Collection
    {
        return Voucher::currentlyActive()
            ->latest()
            ->get();
    }

    /**
     * Validate a voucher code against a checkout subtotal and compute the discount.
     *
     * @return array{voucher: Voucher, discount_amount: float, message: string}
     *
     * @throws ValidationException
     */
    public function validateForCheckout(string $code, float $subtotal, bool $lockForUpdate = false): array
    {
        $normalizedCode = strtoupper(trim($code));

        if ($normalizedCode === '') {
            throw ValidationException::withMessages([
                'voucher_code' => ['Kode voucher wajib diisi.'],
            ]);
        }

        $voucher = Voucher::where('code', $normalizedCode)
            ->when($lockForUpdate, fn (Builder $q) => $q->lockForUpdate())
            ->first();

        if (! $voucher) {
            throw ValidationException::withMessages([
                'voucher_code' => ["Kode voucher '{$normalizedCode}' tidak ditemukan."],
            ]);
        }

        if (! $voucher->is_active) {
            throw ValidationException::withMessages([
                'voucher_code' => ["Voucher '{$voucher->code}' sedang tidak aktif."],
            ]);
        }

        if ($voucher->isNotStarted()) {
            throw ValidationException::withMessages([
                'voucher_code' => ["Voucher '{$voucher->code}' belum mulai berlaku."],
            ]);
        }

        if ($voucher->isExpired()) {
            throw ValidationException::withMessages([
                'voucher_code' => ["Voucher '{$voucher->code}' sudah kedaluwarsa."],
            ]);
        }

        if ($voucher->isExhausted()) {
            throw ValidationException::withMessages([
                'voucher_code' => ["Kuota pemakaian voucher '{$voucher->code}' sudah habis."],
            ]);
        }

        if ($subtotal < (float) $voucher->min_order_amount) {
            $formattedMin = number_format((float) $voucher->min_order_amount, 0, ',', '.');

            throw ValidationException::withMessages([
                'voucher_code' => ["Minimal belanja untuk voucher '{$voucher->code}' adalah Rp {$formattedMin}."],
            ]);
        }

        $discountAmount = $voucher->calculateDiscount($subtotal);
        $formattedDiscount = number_format($discountAmount, 0, ',', '.');

        return [
            'voucher' => $voucher,
            'discount_amount' => $discountAmount,
            'message' => "Voucher '{$voucher->code}' berhasil diterapkan! Hemat Rp {$formattedDiscount}.",
        ];
    }

    private function normalizeStatusFilter(string $status): string
    {
        return match (strtolower(trim($status))) {
            'active', 'aktif' => 'active',
            'inactive', 'nonaktif', 'tidak_aktif' => 'inactive',
            default => 'semua',
        };
    }
}
