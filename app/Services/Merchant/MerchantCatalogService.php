<?php

namespace App\Services\Merchant;

use App\Models\Menu;
use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;

class MerchantCatalogService
{
    /**
     * Retrieve dashboard catalog data for customers.
     *
     * @return array{
     *     bestSellers: Collection<int, Menu>,
     *     popularCampus: Collection<int, Menu>,
     *     merchants: Collection<int, Store>,
     *     search: string
     * }
     */
    public function getDashboardCatalog(string $search = ''): array
    {
        $search = trim($search);

        $bestSellersQuery = Menu::with(['store', 'category'])
            ->where('availability_status', true);

        if ($search !== '') {
            $bestSellersQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $bestSellers = $bestSellersQuery->orderByDesc('is_bestseller')->get();

        $popularCampus = Menu::with(['store', 'category'])
            ->where('availability_status', true)
            ->orderByDesc('is_popular_campus')
            ->take(6)
            ->get();

        $merchantsQuery = Store::query();
        if ($search !== '') {
            $merchantsQuery->where('store_name', 'like', "%{$search}%");
        }

        $merchants = $merchantsQuery->orderByDesc('is_popular')->get();

        return compact('bestSellers', 'popularCampus', 'merchants', 'search');
    }

    /**
     * Retrieve a single warung/merchant by slug or numeric ID along with its active menus.
     *
     * @return array{
     *     warung: Store,
     *     products: Collection<int, Menu>,
     *     otherWarungs: Collection<int, Store>
     * }
     */
    public function getMerchantDetail(string $slug, bool $strict = false): array
    {
        $warung = Store::where('slug', $slug)->first();

        if (! $warung && is_numeric($slug)) {
            $warung = Store::find((int) $slug);
        }

        if (! $warung) {
            if ($strict) {
                abort(404, 'Warung tidak ditemukan.');
            }

            $warung = Store::firstOrFail();
        }

        $products = Menu::with('category')
            ->where('store_id', $warung->id)
            ->where('availability_status', true)
            ->get();

        $otherWarungs = Store::where('id', '!=', $warung->id)->take(4)->get();

        return compact('warung', 'products', 'otherWarungs');
    }
}
