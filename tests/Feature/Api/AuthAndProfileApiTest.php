<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('user can register, login, inspect profile, update password, and logout via api', function () {
    $registerResponse = $this->postJson('/api/auth/register', [
        'username' => 'Budi Mahasiswa',
        'email' => 'budi@hubbite.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $registerResponse
        ->assertCreated()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => ['user_id', 'username', 'email', 'role'],
                'token',
                'token_type',
            ],
        ])
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', User::ROLE_BUYER)
        ->assertJsonPath('data.token_type', 'Bearer');

    $loginResponse = $this->postJson('/api/auth/login', [
        'email' => 'budi@hubbite.test',
        'password' => 'password123',
    ]);

    $loginResponse
        ->assertOk()
        ->assertJsonPath('success', true);

    $token = $loginResponse->json('data.token');

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.email', 'budi@hubbite.test');

    $this->withToken($token)
        ->patchJson('/api/profile', [
            'username' => 'Budi Updated',
            'email' => 'budi@hubbite.test',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.username', 'Budi Updated');

    $this->withToken($token)
        ->putJson('/api/auth/password', [
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $user = User::where('email', 'budi@hubbite.test')->firstOrFail();
    expect(Hash::check('newpassword123', $user->password))->toBeTrue();

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($user->tokens()->count())->toBe(1);
});

test('api returns uniform wrapper on invalid credentials, unauthenticated, and validation errors', function () {
    $this->postJson('/api/auth/login', [
        'email' => 'unknown@hubbite.test',
        'password' => 'wrong',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('success', false);

    $this->getJson('/api/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('success', false);

    $this->postJson('/api/auth/register', [
        'email' => 'not-an-email',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['success', 'message', 'errors']);
});
