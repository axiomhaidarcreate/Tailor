<?php

namespace App\Livewire\Measurements;

use Livewire\Component;
use App\Models\Customer;
use App\Models\MeasurementField;
use App\Models\MeasurementTemplate;
use App\Services\MeasurementService;
use App\Services\TenantContext;
use Illuminate\Support\Str;

class MeasurementRecorder extends Component
{
    public Customer $customer;
    public ?int $templateId = null;
    public array $values = [];
    public string $label = '';
    public string $notes = '';

    // Quick add field modal
    public bool $showAddFieldModal = false;
    public string $newFieldLabelAr = '';
    public string $newFieldUnit = 'cm';
    public bool $newFieldRequired = false;

    public function mount(Customer $customer, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        if (!$org || $customer->organization_id !== $org->id) {
            abort(403);
        }

        $this->customer = $customer;

        $template = MeasurementTemplate::with('fields')
            ->where('organization_id', $org->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->first();

        if ($template) {
            $this->templateId = $template->id;
            $this->initValues($template);
        }
    }

    private function initValues(MeasurementTemplate $template): void
    {
        $this->values = [];
        foreach ($template->fields()->orderBy('sort_order')->get() as $field) {
            $this->values[$field->id] = '';
        }
    }

    public function updatedTemplateId(TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $template = MeasurementTemplate::with('fields')
            ->where('organization_id', $org->id)
            ->where('id', $this->templateId)
            ->first();

        if ($template) {
            $this->initValues($template);
        }
    }

    public function save(MeasurementService $service, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $template = MeasurementTemplate::where('organization_id', $org->id)
            ->findOrFail($this->templateId);

        $filteredValues = [];
        foreach ($this->values as $fieldId => $val) {
            if ($val !== '' && $val !== null) {
                $filteredValues[$fieldId] = (float) $val;
            }
        }

        if (empty($filteredValues)) {
            $this->addError('values', 'يرجى إدخال قيمة قياس واحدة على الأقل.');
            return;
        }

        $service->recordMeasurement(
            $org,
            $this->customer,
            $template,
            auth()->user(),
            $filteredValues,
            $this->label ?: null,
            $this->notes ?: null
        );

        $this->reset(['label', 'notes']);
        $this->initValues($template);
        session()->flash('success', 'تم تسجيل القياسات بنجاح');
    }

    public function openAddFieldModal(): void
    {
        $this->reset(['newFieldLabelAr', 'newFieldRequired']);
        $this->newFieldUnit = 'cm';
        $this->showAddFieldModal = true;
    }

    public function addFieldToTemplate(TenantContext $tenant): void
    {
        $this->validate([
            'newFieldLabelAr' => ['required', 'string', 'max:100'],
            'newFieldUnit'    => ['required', 'string', 'max:10'],
        ], [
            'newFieldLabelAr.required' => 'اسم حقل القياس مطلوب',
        ]);

        $org = $tenant->getOrganization();
        $template = MeasurementTemplate::where('organization_id', $org->id)
            ->findOrFail($this->templateId);

        $keyBase = Str::slug($this->newFieldLabelAr, '_');
        if ($keyBase === '') {
            $keyBase = 'field_' . (MeasurementField::where('template_id', $template->id)->count() + 1);
        }
        $fieldKey = $keyBase;
        $counter = 1;
        while (MeasurementField::where('template_id', $template->id)->where('field_key', $fieldKey)->exists()) {
            $fieldKey = $keyBase . '_' . $counter++;
        }

        $maxOrder = (int) MeasurementField::where('template_id', $template->id)->max('sort_order');

        $field = MeasurementField::create([
            'template_id'    => $template->id,
            'field_key'      => $fieldKey,
            'field_label_ar' => $this->newFieldLabelAr,
            'field_label_en' => $this->newFieldLabelAr,
            'unit'           => $this->newFieldUnit,
            'sort_order'     => $maxOrder + 1,
            'is_required'    => $this->newFieldRequired,
        ]);

        $this->values[$field->id] = '';
        $this->showAddFieldModal = false;
        session()->flash('success', 'تمت إضافة حقل القياس "' . $field->field_label_ar . '" بنجاح');
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $templates = MeasurementTemplate::where('organization_id', $org->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $template = $this->templateId
            ? MeasurementTemplate::with(['fields' => fn ($q) => $q->orderBy('sort_order')])->find($this->templateId)
            : null;

        $history = $this->customer->measurements()
            ->with(['template', 'values.field'])
            ->latest()
            ->limit(8)
            ->get();

        $user = auth()->user();
        $canCreateOrder = $user->isSuperAdmin() || $user->hasPermissionInOrganization('orders.create', $org->id);
        $canManageTemplates = $user->isSuperAdmin() || $user->hasPermissionInOrganization('measurements.manage_templates', $org->id);

        return view('livewire.measurements.measurement-recorder', compact('templates', 'template', 'history', 'canCreateOrder', 'canManageTemplates'))
            ->layout('layouts.app', ['title' => 'قياسات — ' . $this->customer->name]);
    }
}
