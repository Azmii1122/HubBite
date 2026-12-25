<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\StoreMenuRequest;
use App\Http\Requests\Seller\UpdateMenuRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Services\Menu\MenuService;
use App\Services\Store\StoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly MenuService $menuService,
    ) {}

    /**
     * Display a listing of menus with filter and search.
     */
    public function index(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->menuService->listForStore(
            $store,
            (string) $request->query('search', ''),
            (string) $request->query('category', 'semua'),
        );

        return view('seller.menus.index', array_merge(['store' => $store], $data));
    }

    /**
     * Show the form for creating a new menu.
     */
    public function create(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $categories = Category::all();

        return view('seller.menus.create', compact('store', 'categories'));
    }

    /**
     * Store a newly created menu in storage.
     */
    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $menu = $this->menuService->create($store, $request->validated(), $request->file('image'));

        return redirect()
            ->route('seller.menus.index')
            ->with('success', "Menu '{$menu->name}' berhasil ditambahkan ke daftar menu.");
    }

    /**
     * Show the form for editing the specified menu.
     */
    public function edit(Request $request, Menu $menu): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $this->menuService->ensureOwnedByStore($store, $menu);
        $categories = Category::all();

        return view('seller.menus.edit', compact('store', 'menu', 'categories'));
    }

    /**
     * Update the specified menu in storage.
     */
    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $updatedMenu = $this->menuService->update($store, $menu, $request->validated(), $request->file('image'));

        return redirect()
            ->route('seller.menus.index')
            ->with('success', "Menu '{$updatedMenu->name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified menu (soft delete).
     */
    public function destroy(Request $request, Menu $menu): RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $menuName = $this->menuService->delete($store, $menu);

        return redirect()
            ->route('seller.menus.index')
            ->with('success', "Menu '{$menuName}' berhasil dihapus dari daftar menu.");
    }

    /**
     * Toggle availability status of the menu.
     */
    public function toggleAvailability(Request $request, Menu $menu): JsonResponse|RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $result = $this->menuService->toggleAvailability($store, $menu);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'menu_id' => $result['menu']->id,
                'availability_status' => $result['menu']->availability_status,
                'stock' => $result['menu']->stock,
                'message' => $result['message'],
            ]);
        }

        return back()->with('success', $result['message']);
    }
}
