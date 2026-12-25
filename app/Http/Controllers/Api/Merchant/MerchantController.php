<?php

namespace App\Http\Controllers\Api\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Http\Resources\StoreResource;
use App\Services\Merchant\MerchantCatalogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly MerchantCatalogService $catalogService,
    ) {}

    /**
     * Return customer dashboard catalog (best sellers, popular campus menus, merchants).
     */
    public function dashboard(Request $request): JsonResponse
    {
        $catalog = $this->catalogService->getDashboardCatalog(
            (string) $request->query('q', ''),
        );

        return $this->successResponse([
            'search' => $catalog['search'],
            'best_sellers' => MenuResource::collection($catalog['bestSellers'])->resolve(),
            'popular_campus' => MenuResource::collection($catalog['popularCampus'])->resolve(),
            'merchants' => StoreResource::collection($catalog['merchants'])->resolve(),
        ], 'Katalog dashboard berhasil diambil.');
    }

    /**
     * Return warung detail, active menus, and other warung recommendations.
     */
    public function show(string $slug): JsonResponse
    {
        $detail = $this->catalogService->getMerchantDetail($slug, strict: true);

        return $this->successResponse([
            'warung' => StoreResource::make($detail['warung'])->resolve(),
            'menus' => MenuResource::collection($detail['products'])->resolve(),
            'other_warungs' => StoreResource::collection($detail['otherWarungs'])->resolve(),
        ], 'Detail warung berhasil diambil.');
    }
}
