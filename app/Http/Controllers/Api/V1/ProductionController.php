<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ProductionTask;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductionController extends Controller
{
    public function index(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $tasks = ProductionTask::with(['order.customer', 'orderItem', 'assignee'])
            ->where('organization_id', $org->id)
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->assigned_to, fn ($q) => $q->where('assigned_to', $request->assigned_to))
            ->latest()
            ->paginate(20);

        return response()->json($tasks);
    }

    public function assign(Request $request, ProductionTask $task, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($task->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'due_date'    => ['nullable', 'date'],
            'priority'    => ['nullable', 'in:low,normal,high,urgent'],
        ]);

        // Ensure assignee belongs to the same organization
        if (!\App\Models\User::findOrFail($validated['assigned_to'])->belongsToOrganization($org->id)) {
            return response()->json(['message' => 'User does not belong to this organization'], 422);
        }

        $task->update([
            'assigned_to' => $validated['assigned_to'],
            'assigned_by' => $request->user()->id,
            'due_date'    => $validated['due_date'] ?? $task->due_date,
            'priority'    => $validated['priority'] ?? $task->priority,
            'status'      => $task->status === 'pending' ? 'assigned' : $task->status,
        ]);

        return response()->json(['data' => $task->fresh(['order', 'assignee'])]);
    }

    public function updateStatus(Request $request, ProductionTask $task, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($task->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status'           => ['required', 'in:pending,assigned,in_progress,quality_check,completed,rejected'],
            'notes'            => ['nullable', 'string', 'max:500'],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:500'],
        ]);

        $updates = [
            'status' => $validated['status'],
            'notes'  => $validated['notes'] ?? $task->notes,
        ];

        if ($validated['status'] === 'in_progress' && !$task->started_at) {
            $updates['started_at'] = now();
        }
        if ($validated['status'] === 'completed') {
            $updates['completed_at'] = now();
        }
        if ($validated['status'] === 'rejected') {
            $updates['rejection_reason'] = $validated['rejection_reason'];
        }

        $task->update($updates);

        return response()->json(['data' => $task->fresh()]);
    }
}
