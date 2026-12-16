<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RoleManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function index(): JsonResponse
    {
        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => $this->serializeRole($role))
            ->values();

        return response()->json([
            'roles' => $roles,
            'permission_catalog' => config('access.permissions', []),
        ]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions']);

        $this->audit->log(
            $request->user(),
            'admin.role_created',
            'role',
            $role->name,
            "Rol creado: {$role->name}",
            ['permissions' => $validated['permissions']],
            $request,
        );

        return response()->json([
            'role' => $this->serializeRole($role->loadCount('users')),
        ], 201);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $validated = $request->validated();
        $permissions = $validated['permissions'];

        if ($role->name === 'administrador') {
            $requiredAdminPermissions = ['users.manage', 'roles.manage'];
            $missing = array_diff($requiredAdminPermissions, $permissions);

            if ($missing !== []) {
                abort(422, 'El rol administrador debe conservar los permisos de gestión de usuarios y roles.');
            }
        }

        $previousPermissions = $role->permissions()->pluck('name')->values()->all();
        $role->syncPermissions($permissions);

        $this->audit->log(
            $request->user(),
            'admin.role_updated',
            'role',
            $role->name,
            "Permisos actualizados para el rol: {$role->name}",
            [
                'anterior' => $previousPermissions,
                'nuevo' => $permissions,
            ],
            $request,
        );

        return response()->json([
            'role' => $this->serializeRole($role->fresh()->loadCount('users')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRole(Role $role): array
    {
        $role->loadMissing('permissions:id,name');

        return [
            'id' => $role->id,
            'name' => $role->name,
            'users_count' => (int) ($role->users_count ?? 0),
            'is_system' => array_key_exists($role->name, config('access.default_roles', [])),
            'permissions' => $role->permissions->pluck('name')->values()->all(),
        ];
    }
}
