<?php

namespace App\Services\User;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Available user roles in HubBite.
     *
     * @return array<string, string>
     */
    public function availableRoles(): array
    {
        return [
            User::ROLE_ADMIN => 'Administrator',
            User::ROLE_MERCHANT => 'Merchant / Seller',
            User::ROLE_BUYER => 'Buyer / Mahasiswa',
        ];
    }

    /**
     * List users with search, role filter, pagination, and role counts.
     *
     * @return array{
     *     users: LengthAwarePaginator,
     *     roles: array<string, string>,
     *     roleCounts: array<string, int>,
     *     search: string,
     *     selectedRole: string
     * }
     */
    public function list(string $search = '', string $role = 'semua', int $perPage = 10): array
    {
        $search = trim($search);
        $selectedRole = strtolower($role);
        $roles = $this->availableRoles();

        $query = User::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");

                if (is_numeric($search)) {
                    $q->orWhere('user_id', (int) $search);
                }
            });
        }

        if ($selectedRole !== '' && $selectedRole !== 'semua' && array_key_exists($selectedRole, $roles)) {
            $query->where('role', $selectedRole);
        } else {
            $selectedRole = 'semua';
        }

        $users = $query->orderByDesc('user_id')->paginate($perPage)->withQueryString();

        $roleCounts = [
            'semua' => User::count(),
            User::ROLE_ADMIN => User::where('role', User::ROLE_ADMIN)->count(),
            User::ROLE_MERCHANT => User::where('role', User::ROLE_MERCHANT)->count(),
            User::ROLE_BUYER => User::where('role', User::ROLE_BUYER)->count(),
        ];

        return compact('users', 'roles', 'roleCounts', 'search', 'selectedRole');
    }

    /**
     * Create a new user.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated): User
    {
        return User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);
    }

    /**
     * Update an existing user while preventing self-demotion from admin.
     *
     * @param  array<string, mixed>  $validated
     * @return array{success: bool, user: User, message: string}
     */
    public function update(User $actor, User $targetUser, array $validated): array
    {
        if ($actor->user_id === $targetUser->user_id && $validated['role'] !== User::ROLE_ADMIN) {
            return [
                'success' => false,
                'user' => $targetUser,
                'message' => 'Anda tidak dapat menurunkan role akun Admin yang sedang Anda gunakan sendiri.',
            ];
        }

        $updateData = [
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $targetUser->update($updateData);

        return [
            'success' => true,
            'user' => $targetUser->fresh(),
            'message' => "Data pengguna '{$targetUser->username}' berhasil diperbarui.",
        ];
    }

    /**
     * Delete a user while preventing self-deletion.
     *
     * @return array{success: bool, message: string}
     */
    public function delete(User $actor, User $targetUser): array
    {
        if ($actor->user_id === $targetUser->user_id) {
            return [
                'success' => false,
                'message' => 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.',
            ];
        }

        $deletedUsername = $targetUser->username;
        $targetUser->tokens()->delete();
        $targetUser->delete();

        return [
            'success' => true,
            'message' => "Pengguna '{$deletedUsername}' berhasil dihapus dari sistem.",
        ];
    }
}
