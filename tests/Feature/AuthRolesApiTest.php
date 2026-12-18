<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function makeUserWithRole(string $slug): User
{
    return User::create([
        'name' => 'Test '.$slug,
        'email' => $slug.'@example.com',
        'password' => Hash::make('password'),
        'role_id' => Role::where('slug', $slug)->value('id'),
    ]);
}

test('user can register, login and fetch me', function () {
    $this->postJson('/api/register', [
        'name' => 'CRC User',
        'email' => 'crc@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', 'crc@example.com');

    $login = $this->postJson('/api/login', [
        'email' => 'crc@example.com',
        'password' => 'password',
    ])->assertOk()->assertJsonPath('success', true);

    $token = $login->json('data.token');

    $this->withToken($token)->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.user.email', 'crc@example.com');

    $this->withToken($token)->postJson('/api/logout')->assertOk();
});

test('login with wrong password returns 401', function () {
    makeUserWithRole('admin');

    $this->postJson('/api/login', [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ])->assertUnauthorized()->assertJsonPath('success', false);
});

test('only admin can manage roles', function () {
    $admin = makeUserWithRole('admin');
    $crc = makeUserWithRole('crc-management');

    $this->actingAs($crc, 'sanctum')->getJson('/api/roles')->assertForbidden();

    $this->actingAs($admin, 'sanctum')->getJson('/api/roles')
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->actingAs($admin, 'sanctum')->postJson('/api/roles', [
        'name' => 'Warehouse',
    ])->assertCreated()
        ->assertJsonPath('data.role.slug', 'warehouse');
});

test('admin can assign role to a user', function () {
    $admin = makeUserWithRole('admin');
    $user = User::create([
        'name' => 'No Role',
        'email' => 'norole@example.com',
        'password' => Hash::make('password'),
    ]);
    $crcRole = Role::where('slug', 'crc-management')->first();

    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/users/{$user->id}/assign-role", ['role_id' => $crcRole->id])
        ->assertOk()
        ->assertJsonPath('data.user.role.slug', 'crc-management');
});
