<?php

namespace App\Services\Menu;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AdminMenuService
{
    /**
     * List all menus across every registered store with filters, search, category counts, and summary stats.
     *
     * @return array{
     *     menus: LengthAwarePaginator,
     *     categories: Collection<int, Category>,
     *     stores: Collection<int, Store>,
     *     selectedCategory: string,
     *     selectedStoreId: ?int,
     *     selectedAvailability: string,
     *     searchQuery: string,
     *     categoryCounts: array<string, int>,
     *     summaryCounts: array<string, int>
     * }
     */
    public function listAll(
        string $search = '',
        string $categorySlug = 'semua',
        ?int $storeId = null,
        string $availability = 'semua',
        int $perPage = 12,
    ): array {
        $searchQuery = trim($search);
        $selectedCategory = trim($categorySlug) !== '' ? trim($categorySlug) : 'semua';
        $selectedStoreId = $storeId !== null && $storeId > 0 ? $storeId : null;
        $selectedAvailability = $this->normalizeAvailabilityFilter($availability);

        $categories = Category::orderBy('name')->get();
        $stores = Store::orderBy('store_name')->get();

        $query = Menu::with(['category', 'store.user']);

        if ($selectedStoreId !== null) {
            $query->where('store_id', $selectedStoreId);
        }

        if ($searchQuery !== '') {
            $query->where(function (Builder $q) use ($searchQuery): void {
                $q->where('name', 'like', "%{$searchQuery}%")
                    ->orWhere('description', 'like', "%{$searchQuery}%")
                    ->orWhereHas('store', function (Builder $storeQuery) use ($searchQuery): void {
                        $storeQuery->where('store_name', 'like', "%{$searchQuery}%");
                    });
            });
        }

        if ($selectedCategory !== 'semua') {
            $query->whereHas('category', function (Builder $q) use ($selectedCategory): void {
                $q->where('slug', $selectedCategory);
            });
        }

        if ($selectedAvailability === 'available') {
            $query->where('availability_status', true)->where('stock', '>', 0);
        } elseif ($selectedAvailability === 'unavailable') {
            $query->where(function (Builder $q): void {
                $q->where('availability_status', false)->orWhere('stock', '<=', 0);
            });
        }

        $menus = $query->latest()->paginate($perPage)->withQueryString();

        $baseCountQuery = Menu::query()->when(
            $selectedStoreId !== null,
            fn (Builder $q) => $q->where('store_id', $selectedStoreId),
        );

        $categoryCounts = [
            'semua' => (clone $baseCountQuery)->count(),
        ];

        $rawCategoryCounts = (clone $baseCountQuery)
            ->selectRaw('category_id, COUNT(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        foreach ($categories as $cat) {
            $categoryCounts[$cat->slug] = (int) ($rawCategoryCounts[$cat->id] ?? 0);
        }

        $summaryCounts = [
            'total' => Menu::count(),
            'available' => Menu::where('availability_status', true)->where('stock', '>', 0)->count(),
            'unavailable' => Menu::where(function (Builder $q): void {
                $q->where('availability_status', false)->orWhere('stock', '<=', 0);
            })->count(),
            'stores' => $stores->count(),
        ];

        return compact(
            'menus',
            'categories',
            'stores',
            'selectedCategory',
            'selectedStoreId',
            'selectedAvailability',
            'searchQuery',
            'categoryCounts',
            'summaryCounts',
        );
    }

    /**
     * Create a menu for any store as Admin.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, ?UploadedFile $imageFile = null): Menu
    {
        $imagePath = $this->resolveImagePath($validated['name'], $imageFile, $validated['image_url'] ?? null);

        $menu = Menu::create([
            'store_id' => (int) $validated['store_id'],
            'category_id' => (int) $validated['category_id'],
            'name' => trim((string) $validated['name']),
            'slug' => Str::slug((string) $validated['name']).'-'.Str::lower(Str::random(4)),
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'price' => (float) $validated['price'],
            'discount_price' => isset($validated['discount_price']) && $validated['discount_price'] !== ''
                ? (float) $validated['discount_price']
                : null,
            'stock' => (int) $validated['stock'],
            'availability_status' => (bool) $validated['availability_status'],
            'is_bestseller' => array_key_exists('is_bestseller', $validated) ? (bool) $validated['is_bestseller'] : false,
            'is_popular_campus' => array_key_exists('is_popular_campus', $validated) ? (bool) $validated['is_popular_campus'] : false,
            'image' => $imagePath,
        ]);

        return $menu->load(['category', 'store.user']);
    }

    /**
     * Update any menu as Admin.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Menu $menu, array $validated, ?UploadedFile $imageFile = null): Menu
    {
        $imagePath = $this->resolveImagePath(
            (string) $validated['name'],
            $imageFile,
            $validated['image_url'] ?? null,
            $menu->getRawOriginal('image'),
        );

        $menu->update([
            'store_id' => (int) $validated['store_id'],
            'category_id' => (int) $validated['category_id'],
            'name' => trim((string) $validated['name']),
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'price' => (float) $validated['price'],
            'discount_price' => isset($validated['discount_price']) && $validated['discount_price'] !== ''
                ? (float) $validated['discount_price']
                : null,
            'stock' => (int) $validated['stock'],
            'availability_status' => (bool) $validated['availability_status'],
            'is_bestseller' => array_key_exists('is_bestseller', $validated)
                ? (bool) $validated['is_bestseller']
                : $menu->is_bestseller,
            'is_popular_campus' => array_key_exists('is_popular_campus', $validated)
                ? (bool) $validated['is_popular_campus']
                : $menu->is_popular_campus,
            'image' => $imagePath,
        ]);

        return $menu->fresh(['category', 'store.user']);
    }

    /**
     * Toggle availability status of any menu as Admin (matching Seller Menu Management behavior).
     *
     * @return array{menu: Menu, message: string}
     */
    public function toggleAvailability(Menu $menu): array
    {
        $newStatus = ! $menu->availability_status;

        $menu->update([
            'availability_status' => $newStatus,
            'stock' => $newStatus ? max($menu->stock, 10) : 0,
        ]);

        $statusLabel = $newStatus ? 'Tersedia' : 'Habis / Nonaktif';

        return [
            'menu' => $menu->fresh(['category', 'store.user']),
            'message' => "Status ketersediaan menu '{$menu->name}' diubah menjadi {$statusLabel}.",
        ];
    }

    /**
     * Soft delete any menu as Admin.
     */
    public function delete(Menu $menu): string
    {
        $menuName = $menu->name;
        $menu->delete();

        return $menuName;
    }

    private function normalizeAvailabilityFilter(string $availability): string
    {
        return match (strtolower(trim($availability))) {
            'available', 'tersedia' => 'available',
            'unavailable', 'habis', 'nonaktif' => 'unavailable',
            default => 'semua',
        };
    }

    private function resolveImagePath(
        string $menuName,
        ?UploadedFile $imageFile,
        ?string $imageUrl,
        ?string $existingPath = null,
    ): ?string {
        if ($imageFile !== null) {
            $destinationPath = public_path('uploads/menus');
            if (! File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $fileName = time().'_'.Str::slug($menuName).'.'.$imageFile->getClientOriginalExtension();
            $imageFile->move($destinationPath, $fileName);

            return 'uploads/menus/'.$fileName;
        }

        if (! empty($imageUrl)) {
            return $imageUrl;
        }

        return $existingPath;
    }
}
