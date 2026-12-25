<?php

namespace App\Services\Menu;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MenuService
{
    /**
     * List menus for a store with optional search and category filter.
     *
     * @return array{
     *     categories: Collection<int, Category>,
     *     menus: Collection<int, Menu>,
     *     selectedCategory: string,
     *     searchQuery: string,
     *     categoryCounts: array<string, int>
     * }
     */
    public function listForStore(Store $store, string $search = '', string $categorySlug = 'semua'): array
    {
        $categories = Category::all();

        $query = Menu::with('category')
            ->where('store_id', $store->id);

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($categorySlug !== '' && $categorySlug !== 'semua') {
            $query->whereHas('category', function ($q) use ($categorySlug): void {
                $q->where('slug', $categorySlug);
            });
        }

        $menus = $query->latest()->get();

        $categoryCounts = [
            'semua' => Menu::where('store_id', $store->id)->count(),
        ];

        foreach ($categories as $cat) {
            $categoryCounts[$cat->slug] = Menu::where('store_id', $store->id)
                ->where('category_id', $cat->id)
                ->count();
        }

        return [
            'categories' => $categories,
            'menus' => $menus,
            'selectedCategory' => $categorySlug !== '' ? $categorySlug : 'semua',
            'searchQuery' => $search,
            'categoryCounts' => $categoryCounts,
        ];
    }

    /**
     * Create a new menu for a store.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(Store $store, array $validated, ?UploadedFile $imageFile = null): Menu
    {
        $imagePath = $this->resolveImagePath($validated['name'], $imageFile, $validated['image_url'] ?? null);

        $menu = Menu::create([
            'store_id' => $store->id,
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'availability_status' => $validated['availability_status'],
            'image' => $imagePath,
        ]);

        return $menu->load('category');
    }

    /**
     * Ensure menu belongs to the given store.
     */
    public function ensureOwnedByStore(Store $store, Menu $menu): void
    {
        if ($menu->store_id !== $store->id) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    /**
     * Update an existing store menu.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Store $store, Menu $menu, array $validated, ?UploadedFile $imageFile = null): Menu
    {
        $this->ensureOwnedByStore($store, $menu);

        $imagePath = $this->resolveImagePath(
            $validated['name'],
            $imageFile,
            $validated['image_url'] ?? null,
            $menu->getRawOriginal('image'),
        );

        $menu->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'availability_status' => $validated['availability_status'],
            'image' => $imagePath,
        ]);

        return $menu->fresh('category');
    }

    /**
     * Soft delete a store menu.
     */
    public function delete(Store $store, Menu $menu): string
    {
        $this->ensureOwnedByStore($store, $menu);

        $menuName = $menu->name;
        $menu->delete();

        return $menuName;
    }

    /**
     * Toggle menu availability status and adjust stock.
     *
     * @return array{menu: Menu, message: string}
     */
    public function toggleAvailability(Store $store, Menu $menu): array
    {
        $this->ensureOwnedByStore($store, $menu);

        $newStatus = ! $menu->availability_status;
        $menu->update([
            'availability_status' => $newStatus,
            'stock' => $newStatus ? max($menu->stock, 10) : 0,
        ]);

        $statusLabel = $newStatus ? 'Tersedia' : 'Habis';

        return [
            'menu' => $menu->fresh('category'),
            'message' => "Status ketersediaan menu '{$menu->name}' diubah menjadi {$statusLabel}.",
        ];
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
