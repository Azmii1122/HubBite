<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMenuRequest;
use App\Http\Requests\Admin\UpdateMenuRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use App\Services\Menu\AdminMenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(
        private readonly AdminMenuService $menuService,
    ) {}

    /**
     * Display all menus across all stores for admin moderation.
     */
    public function index(Request $request): View
    {
        $storeId = $request->filled('store_id') ? (int) $request->query('store_id') : null;

        $data = $this->menuService->listAll(
            (string) $request->query('search', ''),
            (string) $request->query('category', 'semua'),
            $storeId,
            (string) $request->query('availability', 'semua'),
        );

        return view('admin.menus.index', $data);
    }

    /**
     * Show the form for creating a new menu for any store.
     */
    public function create(Request $request): View
    {
        $stores = Store::orderBy('store_name')->get();
        $categories = Category::orderBy('name')->get();
        $preselectedStoreId = $request->filled('store_id') ? (int) $request->query('store_id') : null;

        return view('admin.menus.create', compact('stores', 'categories', 'preselectedStoreId'));
    }

    /**
     * Store a newly created menu in storage.
     */
    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $menu = $this->menuService->create($request->validated(), $request->file('image'));

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu '{$menu->name}' berhasil ditambahkan ke {$menu->store?->store_name}.");
    }

    /**
     * Show the form for editing any menu.
     */
    public function edit(Menu $menu): View
    {
        $menu->load(['category', 'store']);
        $stores = Store::orderBy('store_name')->get();
        $categories = Category::orderBy('name')->get();

        return view('admin.menus.edit', compact('menu', 'stores', 'categories'));
    }

    /**
     * Update the specified menu in storage.
     */
    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $updated = $this->menuService->update($menu, $request->validated(), $request->file('image'));

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu '{$updated->name}' berhasil diperbarui.");
    }

    /**
     * Toggle availability status of any menu.
     */
    public function toggleAvailability(Request $request, Menu $menu): JsonResponse|RedirectResponse
    {
        $result = $this->menuService->toggleAvailability($menu);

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

    /**
     * Soft delete the specified menu from storage.
     */
    public function destroy(Menu $menu): RedirectResponse
    {
        $menuName = $this->menuService->delete($menu);

        return redirect()
            ->route('admin.menus.index')
            ->with('success', "Menu '{$menuName}' berhasil dihapus dari sistem.");
    }
}
