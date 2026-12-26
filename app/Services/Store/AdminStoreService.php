<?php

namespace App\Services\Store;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AdminStoreService
{
    /**
     * List all registered stores for admin moderation with search, status filter, pagination, and summary counts.
     *
     * @return array{
     *     stores: LengthAwarePaginator,
     *     statusCounts: array<string, int>,
     *     search: string,
     *     selectedStatus: string
     * }
     */
    public function list(string $search = '', string $status = 'semua', int $perPage = 10): array
    {
        $search = trim($search);
        $selectedStatus = $this->normalizeStatusFilter($status);

        $query = Store::with('user')
            ->withCount(['menus', 'orders', 'reviews']);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('store_name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('campus_hub', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('contact', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $ownerQuery) use ($search): void {
                        $ownerQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        match ($selectedStatus) {
            'open' => $query->where('store_status', 'open'),
            'closed' => $query->where('store_status', 'closed'),
            'live' => $query->where('is_live', true),
            'verified' => $query->where('is_verified', true),
            'unverified' => $query->where('is_verified', false),
            default => null,
        };

        $stores = $query->latest()->paginate($perPage)->withQueryString();

        $statusCounts = [
            'semua' => Store::count(),
            'open' => Store::where('store_status', 'open')->count(),
            'closed' => Store::where('store_status', 'closed')->count(),
            'live' => Store::where('is_live', true)->count(),
            'verified' => Store::where('is_verified', true)->count(),
            'unverified' => Store::where('is_verified', false)->count(),
        ];

        return compact('stores', 'statusCounts', 'search', 'selectedStatus');
    }

    /**
     * Get detailed store information including owner, menus, and moderation stats.
     *
     * @return array{
     *     store: Store,
     *     activeMenusCount: int,
     *     completedOrdersCount: int
     * }
     */
    public function detail(Store $store): array
    {
        $store->load([
            'user',
            'menus' => fn ($q) => $q->with('category')->latest(),
        ])->loadCount(['menus', 'orders', 'reviews']);

        $activeMenusCount = $store->menus()->where('availability_status', true)->count();
        $completedOrdersCount = $store->orders()->where('order_status', Order::STATUS_COMPLETED)->count();

        return compact('store', 'activeMenusCount', 'completedOrdersCount');
    }

    /**
     * Retrieve merchant users (plus current assigned owner if different) for store owner assignment.
     *
     * @return Collection<int, User>
     */
    public function availableOwners(?int $currentOwnerId = null): Collection
    {
        return User::query()
            ->withCount('stores')
            ->where(function (Builder $q) use ($currentOwnerId): void {
                $q->where('role', User::ROLE_MERCHANT);

                if ($currentOwnerId !== null) {
                    $q->orWhere('user_id', $currentOwnerId);
                }
            })
            ->orderBy('username')
            ->get();
    }

    /**
     * Manually create a new store from Admin panel.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(
        array $validated,
        ?UploadedFile $avatarFile = null,
        ?UploadedFile $bannerFile = null,
    ): Store {
        $storeName = trim((string) $validated['store_name']);
        $slug = $this->resolveUniqueSlug($storeName, $validated['slug'] ?? null);

        $avatarPath = $this->resolveImagePath(
            'uploads/avatars',
            $storeName.'-avatar',
            $avatarFile,
            $validated['avatar_url'] ?? null,
        );

        $bannerPath = $this->resolveImagePath(
            'uploads/banners',
            $storeName.'-banner',
            $bannerFile,
            $validated['banner_image_url'] ?? null,
        );

        $store = Store::create([
            'user_id' => ! empty($validated['user_id']) ? (int) $validated['user_id'] : null,
            'store_name' => $storeName,
            'slug' => $slug,
            'campus_hub' => ! empty($validated['campus_hub']) ? trim((string) $validated['campus_hub']) : 'Campus Hub - Central',
            'category' => ! empty($validated['category']) ? trim((string) $validated['category']) : 'Aneka Makanan',
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'address' => isset($validated['address']) && trim((string) $validated['address']) !== ''
                ? trim((string) $validated['address'])
                : null,
            'contact' => isset($validated['contact']) && trim((string) $validated['contact']) !== ''
                ? trim((string) $validated['contact'])
                : null,
            'opening_time' => (string) ($validated['opening_time'] ?? '08:00'),
            'closing_time' => (string) ($validated['closing_time'] ?? '21:00'),
            'store_status' => (string) ($validated['store_status'] ?? 'open'),
            'crowd_status' => (string) ($validated['crowd_status'] ?? 'low'),
            'is_live' => array_key_exists('is_live', $validated) ? (bool) $validated['is_live'] : false,
            'is_verified' => array_key_exists('is_verified', $validated) ? (bool) $validated['is_verified'] : true,
            'allow_delivery' => array_key_exists('allow_delivery', $validated) ? (bool) $validated['allow_delivery'] : true,
            'is_popular' => array_key_exists('is_popular', $validated) ? (bool) $validated['is_popular'] : false,
            'distance' => ! empty($validated['distance']) ? trim((string) $validated['distance']) : '1.0 km',
            'delivery_time' => ! empty($validated['delivery_time']) ? trim((string) $validated['delivery_time']) : '15-25 min',
            'avatar' => $avatarPath,
            'banner_image' => $bannerPath,
        ]);

        return $store->load('user')->loadCount(['menus', 'orders', 'reviews']);
    }

    /**
     * Update an existing store from Admin panel.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(
        Store $store,
        array $validated,
        ?UploadedFile $avatarFile = null,
        ?UploadedFile $bannerFile = null,
    ): Store {
        $storeName = trim((string) $validated['store_name']);
        $slug = ! empty($validated['slug'])
            ? $this->resolveUniqueSlug($storeName, (string) $validated['slug'], $store->id)
            : $store->slug;

        $avatarPath = $this->resolveImagePath(
            'uploads/avatars',
            $storeName.'-avatar',
            $avatarFile,
            $validated['avatar_url'] ?? null,
            $store->getRawOriginal('avatar'),
        );

        $bannerPath = $this->resolveImagePath(
            'uploads/banners',
            $storeName.'-banner',
            $bannerFile,
            $validated['banner_image_url'] ?? null,
            $store->getRawOriginal('banner_image'),
        );

        $store->update([
            'user_id' => array_key_exists('user_id', $validated)
                ? (! empty($validated['user_id']) ? (int) $validated['user_id'] : null)
                : $store->user_id,
            'store_name' => $storeName,
            'slug' => $slug,
            'campus_hub' => ! empty($validated['campus_hub']) ? trim((string) $validated['campus_hub']) : $store->campus_hub,
            'category' => ! empty($validated['category']) ? trim((string) $validated['category']) : $store->category,
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'address' => isset($validated['address']) && trim((string) $validated['address']) !== ''
                ? trim((string) $validated['address'])
                : null,
            'contact' => isset($validated['contact']) && trim((string) $validated['contact']) !== ''
                ? trim((string) $validated['contact'])
                : null,
            'opening_time' => (string) ($validated['opening_time'] ?? $store->opening_time),
            'closing_time' => (string) ($validated['closing_time'] ?? $store->closing_time),
            'store_status' => (string) ($validated['store_status'] ?? $store->store_status),
            'crowd_status' => (string) ($validated['crowd_status'] ?? $store->crowd_status),
            'is_live' => array_key_exists('is_live', $validated) ? (bool) $validated['is_live'] : $store->is_live,
            'is_verified' => array_key_exists('is_verified', $validated) ? (bool) $validated['is_verified'] : $store->is_verified,
            'allow_delivery' => array_key_exists('allow_delivery', $validated) ? (bool) $validated['allow_delivery'] : $store->allow_delivery,
            'is_popular' => array_key_exists('is_popular', $validated) ? (bool) $validated['is_popular'] : $store->is_popular,
            'distance' => ! empty($validated['distance']) ? trim((string) $validated['distance']) : $store->distance,
            'delivery_time' => ! empty($validated['delivery_time']) ? trim((string) $validated['delivery_time']) : $store->delivery_time,
            'avatar' => $avatarPath,
            'banner_image' => $bannerPath,
        ]);

        return $store->fresh(['user'])->loadCount(['menus', 'orders', 'reviews']);
    }

    /**
     * Permanently delete a store from the database.
     */
    public function delete(Store $store): string
    {
        $storeName = $store->store_name;
        $store->delete();

        return $storeName;
    }

    private function normalizeStatusFilter(string $status): string
    {
        return match (strtolower(trim($status))) {
            'open', 'buka' => 'open',
            'closed', 'tutup' => 'closed',
            'live' => 'live',
            'verified', 'terverifikasi' => 'verified',
            'unverified', 'belum_verifikasi' => 'unverified',
            default => 'semua',
        };
    }

    private function resolveUniqueSlug(string $storeName, ?string $customSlug = null, ?int $ignoreStoreId = null): string
    {
        $base = Str::slug($customSlug ?: $storeName);
        if ($base === '') {
            $base = 'toko-hubbite';
        }

        $candidate = $base;
        $counter = 2;

        while (
            Store::where('slug', $candidate)
                ->when($ignoreStoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreStoreId))
                ->exists()
        ) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    private function resolveImagePath(
        string $directory,
        string $baseName,
        ?UploadedFile $file,
        ?string $imageUrl,
        ?string $existingPath = null,
    ): ?string {
        if ($file !== null) {
            $destinationPath = public_path($directory);
            if (! File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $fileName = time().'_'.Str::slug($baseName).'.'.$file->getClientOriginalExtension();
            $file->move($destinationPath, $fileName);

            return $directory.'/'.$fileName;
        }

        if (! empty($imageUrl)) {
            return $imageUrl;
        }

        return $existingPath;
    }
}
