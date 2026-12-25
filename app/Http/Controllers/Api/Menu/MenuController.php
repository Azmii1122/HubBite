<?php

namespace App\Http\Controllers\Api\Menu;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\StoreMenuRequest;
use App\Http\Requests\Seller\UpdateMenuRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Services\Menu\MenuService;
use App\Services\Store\StoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreService $storeService,
        private readonly MenuService $menuService,
    ) {}

    /**
     * List seller menus with category counts and optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $result = $this->menuService->listForStore(
            $store,
            (string) $request->query('search', ''),
            (string) $request->query('category', 'semua'),
        );

        return $this->successResponse([
            'menus' => MenuResource::collection($result['menus'])->resolve(),
            'categories' => CategoryResource::collection($result['categories'])->resolve(),
            'category_counts' => $result['categoryCounts'],
        ], 'Daftar menu berhasil diambil.');
    }

    /**
     * Create a new menu item for the seller's store.
     */
    public function store(StoreMenuRequest $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $menu = $this->menuService->create(
            $store,
            $request->validated(),
            $request->file('image'),
        );

        return $this->createdResponse(
            MenuResource::make($menu)->resolve(),
            "Menu '{$menu->name}' berhasil ditambahkan ke daftar menu.",
        );
    }

    /**
     * Show a single menu item owned by the seller's store.
     */
    public function show(Request $request, Menu $menu): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $this->menuService->ensureOwnedByStore($store, $menu);

        return $this->successResponse(
            MenuResource::make($menu->load('category'))->resolve(),
            'Detail menu berhasil diambil.',
        );
    }

    /**
     * Update an existing menu item.
     */
    public function update(UpdateMenuRequest $request, Menu $menu): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $updatedMenu = $this->menuService->update(
            $store,
            $menu,
            $request->validated(),
            $request->file('image'),
        );

        return $this->successResponse(
            MenuResource::make($updatedMenu)->resolve(),
            "Menu '{$updatedMenu->name}' berhasil diperbarui.",
        );
    }

    /**
     * Soft delete a menu item.
     */
    public function destroy(Request $request, Menu $menu): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $menuName = $this->menuService->delete($store, $menu);

        return $this->successResponse(
            null,
            "Menu '{$menuName}' berhasil dihapus dari daftar menu.",
        );
    }

    /**
     * Toggle menu availability status.
     */
    public function toggleAvailability(Request $request, Menu $menu): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $result = $this->menuService->toggleAvailability($store, $menu);

        return $this->successResponse(
            MenuResource::make($result['menu'])->resolve(),
            $result['message'],
        );
    }
}
