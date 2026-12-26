<?php

namespace App\Http\Controllers\Api\Menu;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMenuRequest;
use App\Http\Requests\Admin\UpdateMenuRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Services\Menu\AdminMenuService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMenuController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdminMenuService $menuService,
    ) {}

    /**
     * List all menus across all stores with search, store/category/availability filters, and summary counts.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);
        $storeId = $request->filled('store_id') ? (int) $request->query('store_id') : null;

        $result = $this->menuService->listAll(
            (string) $request->query('search', ''),
            (string) $request->query('category', 'semua'),
            $storeId,
            (string) $request->query('availability', 'semua'),
            $perPage,
        );

        return $this->paginatedResponse(
            $result['menus'],
            MenuResource::class,
            'Daftar seluruh menu berhasil diambil.',
            [
                'categories' => CategoryResource::collection($result['categories'])->resolve(),
                'category_counts' => $result['categoryCounts'],
                'summary_counts' => $result['summaryCounts'],
            ],
        );
    }

    /**
     * Create a new menu for a specified store.
     */
    public function store(StoreMenuRequest $request): JsonResponse
    {
        $menu = $this->menuService->create($request->validated(), $request->file('image'));

        return $this->createdResponse(
            MenuResource::make($menu)->resolve(),
            "Menu '{$menu->name}' berhasil ditambahkan.",
        );
    }

    /**
     * Show a single menu detail with category and store info.
     */
    public function show(Menu $menu): JsonResponse
    {
        return $this->successResponse(
            MenuResource::make($menu->load(['category', 'store.user']))->resolve(),
            'Detail menu berhasil diambil.',
        );
    }

    /**
     * Update an existing menu.
     */
    public function update(UpdateMenuRequest $request, Menu $menu): JsonResponse
    {
        $updated = $this->menuService->update($menu, $request->validated(), $request->file('image'));

        return $this->successResponse(
            MenuResource::make($updated)->resolve(),
            "Menu '{$updated->name}' berhasil diperbarui.",
        );
    }

    /**
     * Toggle availability status of a menu.
     */
    public function toggleAvailability(Menu $menu): JsonResponse
    {
        $result = $this->menuService->toggleAvailability($menu);

        return $this->successResponse(
            MenuResource::make($result['menu'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Soft delete a menu.
     */
    public function destroy(Menu $menu): JsonResponse
    {
        $menuName = $this->menuService->delete($menu);

        return $this->successResponse(
            null,
            "Menu '{$menuName}' berhasil dihapus dari sistem.",
        );
    }
}
