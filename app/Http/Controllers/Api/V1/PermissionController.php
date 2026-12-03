<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;

class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        $permissions = Permission::orderBy('module')->orderBy('action')->get()
            ->groupBy('module')
            ->map(fn ($perms) => $perms->values());

        return response()->json(['permissions' => $permissions]);
    }
}
