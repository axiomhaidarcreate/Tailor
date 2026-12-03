<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MeasurementTemplate;
use App\Services\MeasurementService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    public function __construct(
        private MeasurementService $measurementService,
        private TenantContext $tenantContext
    ) {}

    // ─── Templates ───────────────────────────────────────────────────────────

    public function templates(): JsonResponse
    {
        $org       = $this->tenantContext->getOrganization();
        $templates = MeasurementTemplate::where('organization_id', $org->id)
            ->where('is_active', true)
            ->with('fields')
            ->orderBy('sort_order')
            ->get();

        return response()->json(['templates' => $templates]);
    }

    public function createTemplate(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'name_ar'      => 'required|string|max:100',
            'name_en'      => 'required|string|max:100',
            'garment_type' => 'required|string|max:50',
            'unit'         => 'nullable|in:cm,inch',
            'sort_order'   => 'nullable|integer',
            'fields'       => 'required|array|min:1',
            'fields.*.field_key'      => 'required|string|max:50',
            'fields.*.field_label_ar' => 'required|string|max:100',
            'fields.*.field_label_en' => 'required|string|max:100',
            'fields.*.unit'           => 'nullable|string|max:10',
            'fields.*.sort_order'     => 'nullable|integer',
            'fields.*.is_required'    => 'nullable|boolean',
        ]);

        $template = $this->measurementService->createTemplate($org, $data);

        return response()->json(['template' => $template], 201);
    }

    // ─── Customer Measurements ────────────────────────────────────────────────

    public function customerMeasurements(int $customerId): JsonResponse
    {
        $org      = $this->tenantContext->getOrganization();
        $customer = \App\Models\Customer::where('organization_id', $org->id)->findOrFail($customerId);

        $measurements = $customer->measurements()
            ->with(['template:id,name_ar,name_en,garment_type,unit', 'values.field', 'recorder:id,name'])
            ->latest()
            ->get();

        return response()->json(['measurements' => $measurements]);
    }

    public function recordMeasurement(Request $request, int $customerId): JsonResponse
    {
        $org      = $this->tenantContext->getOrganization();
        $customer = \App\Models\Customer::where('organization_id', $org->id)->findOrFail($customerId);

        $data = $request->validate([
            'template_id' => 'required|integer',
            'label'       => 'nullable|string|max:100',
            'notes'       => 'nullable|string',
            'values'      => 'required|array',
            'values.*'    => 'numeric',
        ]);

        $template = MeasurementTemplate::where('organization_id', $org->id)
            ->findOrFail($data['template_id']);

        $measurement = $this->measurementService->recordMeasurement(
            $org,
            $customer,
            $template,
            $request->user(),
            $data['values'],
            $data['label'] ?? null,
            $data['notes'] ?? null
        );

        return response()->json(['measurement' => $measurement], 201);
    }

    public function compareMeasurements(int $oldId, int $newId): JsonResponse
    {
        $org = $this->tenantContext->getOrganization();
        $old = \App\Models\CustomerMeasurement::where('organization_id', $org->id)->with('values')->findOrFail($oldId);
        $new = \App\Models\CustomerMeasurement::where('organization_id', $org->id)->with('values')->findOrFail($newId);

        return response()->json([
            'comparison' => $this->measurementService->compare($old, $new),
        ]);
    }
}
