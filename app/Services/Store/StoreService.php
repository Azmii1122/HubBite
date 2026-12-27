<?php

namespace App\Services\Store;

use App\Models\Store;
use App\Models\User;
use App\Services\Profile\ProfileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class StoreService
{
    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    /**
     * Resolve the store belonging to a merchant user or abort with 404.
     */
    public function requireStoreForUser(User $user): Store
    {
        $store = $user->store;

        if (! $store) {
            abort(404, 'Store tidak ditemukan untuk akun merchant ini.');
        }

        return $store;
    }

    /**
     * Update operational status (open/closed).
     *
     * @return array{store: Store, message: string}
     */
    public function updateStatus(Store $store, string $status): array
    {
        $store->update(['store_status' => $status]);

        $statusText = $status === 'open' ? 'Buka (Open)' : 'Tutup (Closed)';

        return [
            'store' => $store->fresh(),
            'message' => "Status toko berhasil diubah menjadi {$statusText}.",
        ];
    }

    /**
     * Update store crowd status (low/medium/high).
     *
     * @return array{store: Store, message: string}
     */
    public function updateCrowd(Store $store, string $crowdStatus): array
    {
        $store->update(['crowd_status' => $crowdStatus]);

        $crowdLabel = match ($crowdStatus) {
            'low' => 'Low (Sepi)',
            'medium' => 'Medium (Sedang)',
            'high' => 'High (Ramai)',
            default => $crowdStatus,
        };

        return [
            'store' => $store->fresh(),
            'message' => "Status keramaian toko berhasil diperbarui ke {$crowdLabel}.",
        ];
    }

    /**
     * Toggle Go Live operational state with requirement checks.
     *
     * @return array{success: bool, is_live: bool, store: Store, message: string, reasons: array<int, string>}
     */
    public function toggleGoLive(Store $store): array
    {
        if ($store->is_live) {
            $store->update(['is_live' => false]);

            return [
                'success' => true,
                'is_live' => false,
                'store' => $store->fresh(),
                'message' => 'Toko sekarang dalam mode Offline (Dijeda). Pesanan baru sementara tidak diterima.',
                'reasons' => [],
            ];
        }

        $check = $store->validateGoLiveRequirements();
        if (! $check['can_go_live']) {
            $reasonList = implode(' ', $check['reasons']);

            return [
                'success' => false,
                'is_live' => false,
                'store' => $store,
                'message' => "Tidak dapat Go Live: {$reasonList}",
                'reasons' => $check['reasons'],
            ];
        }

        $store->update(['is_live' => true]);

        return [
            'success' => true,
            'is_live' => true,
            'store' => $store->fresh(),
            'message' => 'Toko Anda sekarang AKTIF (Go Live)! Pelanggan dapat memesan menu Anda.',
            'reasons' => [],
        ];
    }

    /**
     * Tab 1: Update store owner identity (username, email) and store contact.
     *
     * @param  array<string, mixed>  $validated
     * @return array{user: User, store: Store}
     */
    public function updateOwnerAccount(User $user, Store $store, array $validated): array
    {
        return DB::transaction(function () use ($user, $store, $validated): array {
            $updatedUser = $this->profileService->updateProfile($user, [
                'username' => $validated['username'] ?? $validated['name'] ?? $user->username,
                'email' => $validated['email'],
            ]);

            $store->update([
                'contact' => $validated['contact'],
            ]);

            return [
                'user' => $updatedUser,
                'store' => $store->fresh(),
            ];
        });
    }

    /**
     * Tab 2: Update store operational settings (name, description, address, hours, optional contact & banner).
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateSettings(Store $store, array $validated, ?UploadedFile $bannerFile = null): Store
    {
        $bannerPath = $this->resolveBannerPath(
            $validated['store_name'],
            $bannerFile,
            $validated['banner_image_url'] ?? null,
            $store->getRawOriginal('banner_image'),
        );

        $updateData = [
            'store_name' => $validated['store_name'],
            'address' => $validated['address'],
            'description' => $validated['description'] ?? null,
            'opening_time' => $validated['opening_time'],
            'closing_time' => $validated['closing_time'],
            'banner_image' => $bannerPath,
        ];

        if (isset($validated['contact']) && $validated['contact'] !== '') {
            $updateData['contact'] = $validated['contact'];
        }

        $store->update($updateData);

        return $store->fresh();
    }

    private function resolveBannerPath(
        string $storeName,
        ?UploadedFile $bannerFile,
        ?string $bannerUrl,
        ?string $existingPath = null,
    ): ?string {
        if ($bannerFile !== null) {
            $destinationPath = public_path('uploads/banners');
            if (! File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $fileName = time().'_'.Str::slug($storeName).'.'.$bannerFile->getClientOriginalExtension();
            $bannerFile->move($destinationPath, $fileName);

            return 'uploads/banners/'.$fileName;
        }

        if (! empty($bannerUrl)) {
            return $bannerUrl;
        }

        return $existingPath;
    }
}
