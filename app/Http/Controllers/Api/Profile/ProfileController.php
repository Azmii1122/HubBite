<?php

namespace App\Http\Controllers\Api\Profile;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Profile\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    /**
     * Show the authenticated user's profile.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isMerchant()) {
            $user->load('store');
        }

        return $this->successResponse(
            UserResource::make($user)->resolve(),
            'Profil berhasil diambil.',
        );
    }

    /**
     * Update the authenticated user's profile information.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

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
        ]);

        $updatedUser = $this->profileService->updateProfile($user, $validated);

        return $this->successResponse(
            UserResource::make($updatedUser)->resolve(),
            'Profil berhasil diperbarui.',
        );
    }

    /**
     * Delete the authenticated user's account.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $this->profileService->deleteAccount($request->user());

        return $this->successResponse(null, 'Akun berhasil dihapus.');
    }
}
