<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\OrganizationMember;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $employees = Employee::with(['user', 'shop', 'branch'])
            ->where('organization_id', $org->id)
            ->when($request->shop_id, fn ($q) => $q->where('shop_id', $request->shop_id))
            ->when($request->branch_id, fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return response()->json($employees);
    }

    public function store(Request $request, TenantContext $tenant, RbacService $rbac): JsonResponse
    {
        $org = $tenant->getOrganization();

        $plan = $org->activeSubscription?->plan;
        if ($plan && $org->employees()->count() >= $plan->max_employees) {
            return response()->json([
                'message' => __('subscription.employee_limit_reached', ['max' => $plan->max_employees]),
            ], 422);
        }

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'unique:users,email'],
            'password'  => ['required', 'string', 'min:8'],
            'shop_id'   => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'salary'    => ['nullable', 'numeric', 'min:0'],
            'hire_date' => ['nullable', 'date'],
            'role_ids'  => ['nullable', 'array'],
            'role_ids.*'=> ['integer'],
            'notes'     => ['nullable', 'string', 'max:1000'],
        ]);

        if (!empty($validated['shop_id'])) {
            Shop::where('organization_id', $org->id)->findOrFail($validated['shop_id']);
        }
        if (!empty($validated['branch_id'])) {
            Branch::where('organization_id', $org->id)->findOrFail($validated['branch_id']);
        }

        $employee = DB::transaction(function () use ($validated, $org, $request, $rbac) {
            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => bcrypt($validated['password']),
                'locale'   => $org->default_language ?? 'ar',
            ]);

            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id'         => $user->id,
                'is_owner'        => false,
                'joined_at'       => now(),
            ]);

            $employee = Employee::create([
                'organization_id' => $org->id,
                'user_id'         => $user->id,
                'shop_id'         => $validated['shop_id'] ?? null,
                'branch_id'       => $validated['branch_id'] ?? null,
                'employee_number' => 'EMP-' . str_pad((string) (Employee::where('organization_id', $org->id)->count() + 1), 4, '0', STR_PAD_LEFT),
                'job_title'       => $validated['job_title'] ?? null,
                'salary'          => $validated['salary'] ?? null,
                'currency'        => $org->currency ?? 'YER',
                'hire_date'       => $validated['hire_date'] ?? now()->toDateString(),
                'status'          => 'active',
                'notes'           => $validated['notes'] ?? null,
            ]);

            if (!empty($validated['role_ids'])) {
                $roles = Role::where('organization_id', $org->id)
                    ->whereIn('id', $validated['role_ids'])
                    ->get();

                foreach ($roles as $role) {
                    $rbac->assignRoleToUser(
                        $request->user(),
                        $user,
                        $role,
                        $org,
                        $validated['shop_id'] ?? null,
                        $validated['branch_id'] ?? null
                    );
                }
            }

            return $employee;
        });

        return response()->json(['data' => $employee->load(['user', 'shop', 'branch'])], 201);
    }

    public function show(Employee $employee, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($employee->organization_id !== $org->id) {
            abort(403);
        }

        return response()->json(['data' => $employee->load(['user', 'shop', 'branch'])]);
    }

    public function update(Request $request, Employee $employee, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($employee->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'shop_id'          => ['nullable', 'integer'],
            'branch_id'        => ['nullable', 'integer'],
            'job_title'        => ['nullable', 'string', 'max:100'],
            'salary'           => ['nullable', 'numeric', 'min:0'],
            'status'           => ['sometimes', 'in:active,inactive,terminated'],
            'termination_date' => ['nullable', 'date'],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ]);

        if (!empty($validated['shop_id'])) {
            Shop::where('organization_id', $org->id)->findOrFail($validated['shop_id']);
        }
        if (!empty($validated['branch_id'])) {
            Branch::where('organization_id', $org->id)->findOrFail($validated['branch_id']);
        }

        $employee->update($validated);

        return response()->json(['data' => $employee->fresh(['user', 'shop', 'branch'])]);
    }
}
