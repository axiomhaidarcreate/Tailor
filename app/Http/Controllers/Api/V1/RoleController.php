<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function __construct(
        private RbacService $rbacService,
        private TenantContext $tenantContext
    ) {}

    public function index(): JsonResponse
    {
        $org   = $this->tenantContext->getOrganization();
        $roles = Role::where('organization_id', $org->id)
            ->with(['permissions:id,name,module,action'])
            ->withCount('modelRoles')
            ->get();

        return response()->json(['roles' => $roles]);
    }

    public function store(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $role = $this->rbacService->createRole(
            $request->user(),
            $org,
            $data,
            $data['permissions'] ?? []
        );

        return response()->json(['role' => $role], 201);
    }

    public function show(int $roleId): JsonResponse
    {
        $role = $this->findRole($roleId);
        return response()->json(['role' => $role->load('permissions')]);
    }

    public function update(Request $request, int $roleId): JsonResponse
    {
        $role = $this->findRole($roleId);
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'name'          => 'sometimes|string|max:100',
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $role = $this->rbacService->updateRole(
            $request->user(),
            $role,
            $org,
            $data,
            array_key_exists('permissions', $data) ? $data['permissions'] : null
        );

        return response()->json(['role' => $role]);
    }

    public function destroy(int $roleId): JsonResponse
    {
        $role = $this->findRole($roleId);
        $org  = $this->tenantContext->getOrganization();
        $this->rbacService->deleteRole($role, $org);

        return response()->json(['message' => 'Role deleted.']);
    }

    /** POST /api/v1/roles/{role}/assign — assign role to a user */
    public function assign(Request $request, int $roleId): JsonResponse
    {
        $role = $this->findRole($roleId);
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'user_id'   => 'required|integer|exists:users,id',
            'shop_id'   => 'nullable|integer',
            'branch_id' => 'nullable|integer',
        ]);

        $target = \App\Models\User::findOrFail($data['user_id']);
        $mr     = $this->rbacService->assignRoleToUser(
            $request->user(),
            $target,
            $role,
            $org,
            $data['shop_id'] ?? null,
            $data['branch_id'] ?? null
        );

        return response()->json(['model_role' => $mr], 201);
    }

    private function findRole(int $roleId): Role
    {
        $org = $this->tenantContext->getOrganization();
        return Role::where('organization_id', $org->id)->findOrFail($roleId);
    }
}
