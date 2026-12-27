<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Profile\ProfileService;
use App\Services\Store\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly ProfileService $profileService,
    ) {}

    /**
     * Display the 2-tab store settings page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $store = $this->storeService->requireStoreForUser($user);

        return view('seller.settings.index', compact('user', 'store'));
    }

    /**
     * Tab 1: Update owner identity and store contact.
     */
    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $store = $this->storeService->requireStoreForUser($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->user_id, 'user_id'),
            ],
            'contact' => ['required', 'string', 'max:50'],
        ]);

        $this->storeService->updateOwnerAccount($user, $store, $validated);

        return redirect()
            ->route('seller.settings.index', ['tab' => 'account'])
            ->with('success', 'Identitas pemilik dan kontak toko berhasil diperbarui.');
    }

    /**
     * Tab 1: Update owner password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $this->profileService->updatePassword($request->user(), $validated['password']);

        return redirect()
            ->route('seller.settings.index', ['tab' => 'account'])
            ->with('success', 'Kata sandi akun toko berhasil diperbarui.');
    }

    /**
     * Tab 2: Update store operational settings and banner.
     */
    public function update(Request $request): RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'contact' => ['nullable', 'string', 'max:50'],
            'opening_time' => ['required', 'string', 'max:10'],
            'closing_time' => ['required', 'string', 'max:10'],
            'banner_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'banner_image_url' => ['nullable', 'url', 'max:1000'],
        ]);

        $this->storeService->updateSettings($store, $validated, $request->file('banner_image'));

        return redirect()
            ->route('seller.settings.index', ['tab' => 'operational'])
            ->with('success', 'Pengaturan operasional dan banner toko berhasil disimpan.');
    }
}
