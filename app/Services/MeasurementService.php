<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerMeasurement;
use App\Models\MeasurementField;
use App\Models\MeasurementTemplate;
use App\Models\MeasurementValue;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MeasurementService
{
    public function createTemplate(Organization $org, array $data): MeasurementTemplate
    {
        return DB::transaction(function () use ($org, $data) {
            $template = MeasurementTemplate::create([
                'organization_id' => $org->id,
                'name_ar'         => $data['name_ar'],
                'name_en'         => $data['name_en'],
                'garment_type'    => $data['garment_type'],
                'unit'            => $data['unit'] ?? 'cm',
                'is_active'       => $data['is_active'] ?? true,
                'sort_order'      => $data['sort_order'] ?? 0,
            ]);

            foreach ($data['fields'] ?? [] as $idx => $field) {
                MeasurementField::create([
                    'template_id'    => $template->id,
                    'field_key'      => $field['field_key'],
                    'field_label_ar' => $field['field_label_ar'],
                    'field_label_en' => $field['field_label_en'],
                    'unit'           => $field['unit'] ?? $template->unit,
                    'sort_order'     => $field['sort_order'] ?? ($idx + 1),
                    'is_required'    => $field['is_required'] ?? false,
                ]);
            }

            return $template->load('fields');
        });
    }

    public function recordMeasurement(
        Organization $org,
        Customer $customer,
        MeasurementTemplate $template,
        User $recorder,
        array $values,
        ?string $label = null,
        ?string $notes = null
    ): CustomerMeasurement {
        return DB::transaction(function () use ($org, $customer, $template, $recorder, $values, $label, $notes) {
            $measurement = CustomerMeasurement::create([
                'organization_id' => $org->id,
                'customer_id'     => $customer->id,
                'template_id'     => $template->id,
                'recorded_by'     => $recorder->id,
                'label'           => $label,
                'notes'           => $notes,
            ]);

            foreach ($values as $fieldId => $val) {
                MeasurementValue::create([
                    'customer_measurement_id' => $measurement->id,
                    'field_id'                => $fieldId,
                    'value'                   => $val,
                ]);
            }

            return $measurement->load(['values.field', 'template']);
        });
    }

    /**
     * Compare two customer measurements field-by-field.
     */
    public function compare(CustomerMeasurement $old, CustomerMeasurement $new): array
    {
        $oldValues = $old->values->keyBy('field_id');
        $newValues = $new->values->keyBy('field_id');
        $fieldIds  = $oldValues->keys()->merge($newValues->keys())->unique();

        $fields = MeasurementField::whereIn('id', $fieldIds)->get()->keyBy('id');
        $diff   = [];

        foreach ($fieldIds as $fieldId) {
            $field  = $fields->get($fieldId);
            $oldVal = $oldValues->get($fieldId)?->value;
            $newVal = $newValues->get($fieldId)?->value;

            $diff[] = [
                'field_id'       => $fieldId,
                'field_key'      => $field?->field_key,
                'field_label_ar' => $field?->field_label_ar,
                'field_label_en' => $field?->field_label_en,
                'old_value'      => $oldVal,
                'new_value'      => $newVal,
                'difference'     => ($oldVal !== null && $newVal !== null)
                    ? bcsub((string) $newVal, (string) $oldVal, 2)
                    : null,
            ];
        }

        return $diff;
    }
}
