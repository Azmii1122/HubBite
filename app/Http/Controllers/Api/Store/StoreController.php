<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoreResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Profile\ProfileService;
use App\Services\Store\StoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreService $storeService,
        private readonly ProfileService $profileService,
    ) {}

    /**
     * Show the authenticated seller's store details & settings.
     */
    public function show(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        return $this->successResponse(
            StoreResource::make($store)->resolve(),
            'Data toko berhasil diambil.',
        );
    }

    /**
     * Show combined seller settings (owner account + store operational info).
     */
    public function settings(Request $request): JsonResponse
    {
        $user = $request->user();
        $store = $this->storeService->requireStoreForUser($user);

        return $this->successResponse([
            'account' => UserResource::make($user)->resolve(),
            'store' => StoreResource::make($store)->resolve(),
        ], 'Pengaturan toko berhasil diambil.');
    }

    /**
     * Update store operational status (open/closed).
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'store_status' => ['required', 'in:open,closed'],
        ]);

        $result = $this->storeService->updateStatus($store, $validated['store_status']);

        return $this->successResponse(
            StoreResource::make($result['store'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Update store crowd status (low/medium/high).
     */
    public function updateCrowd(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'crowd_status' => ['required', 'in:low,medium,high'],
        ]);

        $result = $this->storeService->updateCrowd($store, $validated['crowd_status']);

        return $this->successResponse(
            StoreResource::make($result['store'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Toggle Go Live operational state.
     */
    public function goLive(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $result = $this->storeService->toggleGoLive($store);

        if (! $result['success']) {
            return $this->errorResponse(
                $result['message'],
                422,
                ['reasons' => $result['reasons']],
            );
        }

        return $this->successResponse(
            StoreResource::make($result['store'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Tab 1: Show store owner identity & store contact.
     */
    public function showAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        $store = $this->storeService->requireStoreForUser($user);

        return $this->successResponse([
            'account' => UserResource::make($user)->resolve(),
            'contact' => $store->contact,
            'store_id' => $store->id,
            'store_name' => $store->store_name,
        ], 'Profil pemilik toko berhasil diambil.');
    }

    /**
     * Tab 1: Update store owner identity & store contact.
     */
    public function updateAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        $store = $this->storeService->requireStoreForUser($user);

        $validated = $request->validate([
            'username' => ['required_without:name', 'string', 'max:255'],
            'name' => ['required_without:username', 'string', 'max:255'],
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

        $result = $this->storeService->updateOwnerAccount($user, $store, $validated);

        return $this->successResponse([
            'account' => UserResource::make($result['user'])->resolve(),
            'store' => StoreResource::make($result['store'])->resolve(),
        ], 'Identitas pemilik dan kontak toko berhasil diperbarui.');
    }

    /**
     * Tab 1: Update store owner password.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $this->profileService->updatePassword($request->user(), $validated['password']);

        return $this->successResponse(null, 'Kata sandi akun toko berhasil diperbarui.');
    }

    /**
     * Tab 2: Update store operational settings (store name, description, address, hours, banner).
     */
    public function updateSettings(Request $request): JsonResponse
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

        $updatedStore = $this->storeService->updateSettings(
            $store,
            $validated,
            $request->file('banner_image'),
        );

        return $this->successResponse(
            StoreResource::make($updatedStore)->resolve(),
            'Pengaturan operasional toko berhasil disimpan dan diperbarui.',
        );
    }
}
