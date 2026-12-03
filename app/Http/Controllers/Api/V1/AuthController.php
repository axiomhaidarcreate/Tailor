<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\OrganizationService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private OrganizationService $organizationService,
        private TenantContext $tenantContext
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'locale'   => $request->locale ?? 'ar',
            'timezone' => $request->timezone ?? 'Asia/Aden',
        ]);

        $org = $this->organizationService->createOrganization($user, [
            'name'     => $request->organization_name,
            'currency' => $request->currency ?? 'YER',
            'phone'    => $request->phone,
        ]);

        $token = $user->createToken('api-token', ['*'], now()->addDays(30))->plainTextToken;

        return response()->json([
            'message'      => __('auth.registered'),
            'user'         => $this->userPayload($user),
            'organization' => [
                'id'   => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
            ],
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => [__('auth.inactive')],
            ]);
        }

        // Revoke old tokens on login for security
        $user->tokens()->where('name', 'api-token')->delete();

        $token = $user->createToken('api-token', ['*'], now()->addDays(30))->plainTextToken;

        $organizations = $user->isSuperAdmin()
            ? []
            : $user->organizations()->select('organizations.id', 'name', 'slug', 'status', 'currency')->get();

        return response()->json([
            'message'       => __('auth.welcome', ['name' => $user->name]),
            'user'          => $this->userPayload($user),
            'organizations' => $organizations,
            'token'         => $token,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $org  = $this->tenantContext->getOrganization();

        if (! $org && ($headerOrgId = $request->header('X-Organization-ID'))) {
            if ($user->belongsToOrganization((int) $headerOrgId)) {
                $org = \App\Models\Organization::find((int) $headerOrgId);
            }
        }

        $permissions = $org
            ? $user->getPermissionsInOrganization($org->id)
            : ($user->isSuperAdmin() ? ['*'] : []);

        return response()->json([
            'user'          => $this->userPayload($user),
            'organization'  => $org ? [
                'id'       => $org->id,
                'name'     => $org->name,
                'slug'     => $org->slug,
                'status'   => $org->status,
                'currency' => $org->currency,
            ] : null,
            'permissions'   => $permissions,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('auth.logged_out')]);
    }

    public function switchLocale(Request $request): JsonResponse
    {
        $locale = $request->validate(['locale' => 'required|in:ar,en'])['locale'];

        $request->user()->update(['locale' => $locale]);
        session(['locale' => $locale]);

        return response()->json(['locale' => $locale]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id'              => $user->id,
            'name'            => $user->name,
            'email'           => $user->email,
            'locale'          => $user->locale,
            'timezone'        => $user->timezone,
            'avatar'          => $user->avatar,
            'is_super_admin'  => $user->is_super_admin,
        ];
    }
}
