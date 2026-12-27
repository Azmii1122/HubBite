<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\User\UserService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly UserService $userService,
    ) {}

    /**
     * List users with search, role filter, pagination, and role summary counts.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $result = $this->userService->list(
            (string) $request->query('search', ''),
            (string) $request->query('role', 'semua'),
            $perPage,
        );

        return $this->paginatedResponse(
            $result['users'],
            UserResource::class,
            'Daftar pengguna berhasil diambil.',
            [
                'roles' => $result['roles'],
                'role_counts' => $result['roleCounts'],
            ],
        );
    }

    /**
     * Create a new user.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->create($request->validated());

        return $this->createdResponse(
            UserResource::make($user)->resolve(),
            "Pengguna '{$user->username}' ({$user->role}) berhasil ditambahkan.",
        );
    }

    /**
     * Show a single user detail.
     */
    public function show(User $user): JsonResponse
    {
        return $this->successResponse(
            UserResource::make($user->load('store'))->resolve(),
            'Detail pengguna berhasil diambil.',
        );
    }

    /**
     * Update an existing user.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $result = $this->userService->update($request->user(), $user, $request->validated());

        if (! $result['success']) {
            return $this->errorResponse($result['message'], 422);
        }

        return $this->successResponse(
            UserResource::make($result['user'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Delete a user.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $result = $this->userService->delete($request->user(), $user);

        if (! $result['success']) {
            return $this->errorResponse($result['message'], 422);
        }

        return $this->successResponse(null, $result['message']);
    }
}
