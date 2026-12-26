<?php

namespace App\Models;

use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory;

    public const TYPE_FIXED = 'fixed';

    public const TYPE_PERCENTAGE = 'percentage';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_EXHAUSTED = 'exhausted';

    protected $table = 'vouchers';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'discount_type' => self::TYPE_FIXED,
        'min_order_amount' => 0,
        'used_count' => 0,
        'is_active' => true,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'min_order_amount',
        'max_discount',
        'usage_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'voucher_id', 'id');
    }

    /**
     * Scope vouchers that are enabled and currently usable.
     *
     * @param  Builder<Voucher>  $query
     * @return Builder<Voucher>
     */
    #[Scope]
    protected function currentlyActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
            })
            ->where(function (Builder $q): void {
                $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
            });
    }

    /**
     * Scope vouchers that are disabled, expired, scheduled for the future, or exhausted.
     *
     * @param  Builder<Voucher>  $query
     * @return Builder<Voucher>
     */
    #[Scope]
    protected function currentlyInactive(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $q) use ($now): void {
            $q->where('is_active', false)
                ->orWhere(function (Builder $sub) use ($now): void {
                    $sub->whereNotNull('starts_at')->where('starts_at', '>', $now);
                })
                ->orWhere(function (Builder $sub) use ($now): void {
                    $sub->whereNotNull('expires_at')->where('expires_at', '<', $now);
                })
                ->orWhere(function (Builder $sub): void {
                    $sub->whereNotNull('usage_limit')->whereColumn('used_count', '>=', 'usage_limit');
                });
        });
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isNotStarted(): bool
    {
        return $this->starts_at !== null && $this->starts_at->isFuture();
    }

    public function isExhausted(): bool
    {
        return $this->usage_limit !== null && $this->used_count >= $this->usage_limit;
    }

    public function isCurrentlyActive(): bool
    {
        return $this->is_active
            && ! $this->isExpired()
            && ! $this->isNotStarted()
            && ! $this->isExhausted();
    }

    public function effectiveStatus(): string
    {
        if (! $this->is_active) {
            return self::STATUS_INACTIVE;
        }

        if ($this->isExpired()) {
            return self::STATUS_EXPIRED;
        }

        if ($this->isNotStarted()) {
            return self::STATUS_SCHEDULED;
        }

        if ($this->isExhausted()) {
            return self::STATUS_EXHAUSTED;
        }

        return self::STATUS_ACTIVE;
    }

    public function effectiveStatusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_SCHEDULED => 'Terjadwal',
            self::STATUS_EXHAUSTED => 'Kuota Habis',
            default => 'Nonaktif',
        };
    }

    public function formattedDiscount(): string
    {
        if ($this->discount_type === self::TYPE_PERCENTAGE) {
            $percent = rtrim(rtrim(number_format((float) $this->discount_value, 2, '.', ''), '0'), '.');

            return "{$percent}%";
        }

        return 'Rp '.number_format((float) $this->discount_value, 0, ',', '.');
    }

    /**
     * Calculate the Rupiah discount amount for a given order subtotal.
     */
    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        if ($this->discount_type === self::TYPE_PERCENTAGE) {
            $raw = round(($subtotal * (float) $this->discount_value) / 100, 2);

            if ($this->max_discount !== null) {
                $raw = min($raw, (float) $this->max_discount);
            }

            return round(min($raw, $subtotal), 2);
        }

        return round(min((float) $this->discount_value, $subtotal), 2);
    }

    /**
     * @return array<string, string>
     */
    public static function discountTypes(): array
    {
        return [
            self::TYPE_FIXED => 'Potongan Nominal (Rp)',
            self::TYPE_PERCENTAGE => 'Potongan Persentase (%)',
        ];
    }
}
