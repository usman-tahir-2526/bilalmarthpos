<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $roles = Role::query()
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => $this->roleData($role));

        return $this->success([
            'roles' => $roles,
        ], 'Roles fetched successfully.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:roles,slug'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? Str::slug($validated['name']),
        ]);

        return $this->success([
            'role' => $this->roleData($role),
        ], 'Role created successfully.', 201);
    }

    public function show(Role $role): JsonResponse
    {
        $role->loadCount('users');

        return $this->success([
            'role' => $this->roleData($role),
        ], 'Role fetched successfully.');
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('roles', 'slug')->ignore($role->id)],
        ]);

        if (array_key_exists('name', $validated)) {
            $role->name = $validated['name'];
        }

        if (array_key_exists('slug', $validated)) {
            $role->slug = $validated['slug'] ?: Str::slug($role->name);
        }

        $role->save();
        $role->loadCount('users');

        return $this->success([
            'role' => $this->roleData($role),
        ], 'Role updated successfully.');
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($role->users()->exists()) {
            return $this->error(
                'This role cannot be deleted because users are assigned to it. Pehle un users ka role change karein.',
                422
            );
        }

        $role->delete();

        return $this->success(null, 'Role deleted successfully.');
    }

    private function roleData(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'slug' => $role->slug,
            'users_count' => $role->users_count ?? $role->users()->count(),
            'created_at' => $role->created_at?->toISOString(),
            'updated_at' => $role->updated_at?->toISOString(),
        ];
    }
}
