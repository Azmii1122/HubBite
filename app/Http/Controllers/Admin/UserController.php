<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\User\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    /**
     * Display a listing of users with search and role filter.
     */
    public function index(Request $request): View
    {
        $data = $this->userService->list(
            (string) $request->query('search', ''),
            (string) $request->query('role', 'semua'),
        );

        return view('admin.users.index', $data);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $roles = $this->userService->availableRoles();

        return view('admin.users.create', compact('roles'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->userService->create($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna '{$user->username}' ({$user->role}) berhasil ditambahkan.");
    }

    /**
     * Display the specified user detail.
     */
    public function show(User $user): View
    {
        $roles = $this->userService->availableRoles();

        return view('admin.users.show', compact('user', 'roles'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        $roles = $this->userService->availableRoles();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $result = $this->userService->update($request->user(), $user, $request->validated());

        if (! $result['success']) {
            return back()
                ->withInput()
                ->with('error', $result['message']);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', $result['message']);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $result = $this->userService->delete($request->user(), $user);

        if (! $result['success']) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', $result['message']);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', $result['message']);
    }
}
