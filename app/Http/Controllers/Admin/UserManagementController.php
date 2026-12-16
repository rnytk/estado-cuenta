<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = mb_strtolower(trim($request->string('search')->toString()), 'UTF-8');
        $status = trim($request->string('status')->toString());
        $roleFilter = trim($request->string('role')->toString());

        $query = User::query()
            ->with(['roles.permissions', 'permissions'])
            ->orderByDesc('is_active')
            ->orderBy('name');

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($roleFilter !== '') {
            $query->role($roleFilter);
        }

        $users = $query->get()
            ->map(fn (User $user): array => $this->serializeUser($user))
            ->values();

        $roles = Role::query()
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->values()->all(),
            ])
            ->values();

        return response()->json([
            'users' => $users,
            'roles' => $roles,
            'permission_catalog' => config('access.permissions', []),
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $role = $validated['role'] ?? null;
        $permissions = $validated['permissions'] ?? [];
        $isActive = (bool) ($validated['is_active'] ?? true);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $isActive,
        ]);

        $user->syncRoles($role !== null && $role !== '' ? [$role] : []);
        $user->syncPermissions($permissions);

        $this->audit->log(
            $request->user(),
            'admin.user_created',
            'user',
            (string) $user->getKey(),
            "Usuario pre-autorizado: {$user->email}",
            [
                'target_email' => $user->email,
                'is_active' => $isActive,
                'role' => $role,
                'direct_permissions' => $permissions,
            ],
            $request,
        );

        return response()->json([
            'user' => $this->serializeUser($user),
        ], 201);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();
        $isActive = (bool) $validated['is_active'];
        $role = $validated['role'] ?? null;
        $permissions = $validated['permissions'] ?? [];

        if ($request->user()?->is($user) && ! $isActive) {
            abort(422, 'No puedes desactivar tu propio usuario.');
        }

        $wasActiveAdmin = $user->is_active && $user->hasRole('administrador');
        $remainsActiveAdmin = $isActive && $role === 'administrador';

        if ($wasActiveAdmin && ! $remainsActiveAdmin) {
            $otherActiveAdmins = User::query()
                ->where('is_active', true)
                ->whereKeyNot($user->id)
                ->role('administrador')
                ->count();

            if ($otherActiveAdmins === 0) {
                abort(422, 'Debe existir al menos un administrador activo en el sistema.');
            }
        }

        $previousState = [
            'is_active' => $user->is_active,
            'role' => $user->roles()->pluck('name')->first(),
            'direct_permissions' => $user->permissions()->pluck('name')->values()->all(),
        ];

        $user->update([
            'name' => $validated['name'],
            'is_active' => $isActive,
        ]);

        $user->syncRoles($role !== null && $role !== '' ? [$role] : []);
        $user->syncPermissions($permissions);

        $this->audit->log(
            $request->user(),
            'admin.user_updated',
            'user',
            (string) $user->getKey(),
            "Actualización de usuario: {$user->email}",
            [
                'target_email' => $user->email,
                'anterior' => $previousState,
                'nuevo' => [
                    'is_active' => $isActive,
                    'role' => $role,
                    'direct_permissions' => $permissions,
                ],
            ],
            $request,
        );

        return response()->json([
            'user' => $this->serializeUser($user->fresh()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(User $user): array
    {
        $user->loadMissing(['roles.permissions', 'permissions']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => (bool) $user->is_active,
            'has_microsoft_linked' => filled($user->microsoft_id),
            'last_login_at' => $user->last_login_at?->format('Y-m-d H:i:s'),
            'created_at' => $user->created_at?->format('Y-m-d H:i:s'),
            'role' => $user->roles->first()?->name,
            'direct_permissions' => $user->permissions->pluck('name')->values()->all(),
            'effective_permissions' => $user->effectivePermissions(),
        ];
    }
}
