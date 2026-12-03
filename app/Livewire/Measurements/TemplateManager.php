<?php

namespace App\Livewire\Measurements;

use Livewire\Component;
use App\Models\MeasurementField;
use App\Models\MeasurementTemplate;
use App\Services\MeasurementService;
use App\Services\TenantContext;
use Illuminate\Support\Str;

class TemplateManager extends Component
{
    public bool $showCreateModal = false;
    public string $nameAr = '';
    public string $nameEn = '';
    public string $garmentType = 'custom';
    public string $unit = 'cm';
    public array $fields = [];

    // Add field to existing template
    public ?int $activeTemplateId = null;
    public string $newFieldLabelAr = '';
    public string $newFieldUnit = 'cm';
    public bool $newFieldRequired = false;

    public function mount(): void
    {
        $this->resetNewTemplate();
    }

    public function resetNewTemplate(): void
    {
        $this->reset(['nameAr', 'nameEn']);
        $this->garmentType = 'custom';
        $this->unit = 'cm';
        $this->fields = [
            ['label_ar' => 'الطول', 'unit' => 'cm', 'is_required' => false],
            ['label_ar' => 'الكتف', 'unit' => 'cm', 'is_required' => false],
            ['label_ar' => 'الصدر', 'unit' => 'cm', 'is_required' => false],
            ['label_ar' => 'طول الكم', 'unit' => 'cm', 'is_required' => false],
        ];
    }

    public function openCreateModal(): void
    {
        $this->resetNewTemplate();
        $this->showCreateModal = true;
    }

    public function addDraftField(): void
    {
        $this->fields[] = ['label_ar' => '', 'unit' => $this->unit, 'is_required' => false];
    }

    public function removeDraftField(int $index): void
    {
        unset($this->fields[$index]);
        $this->fields = array_values($this->fields);
    }

    public function createTemplate(MeasurementService $service, TenantContext $tenant): void
    {
        $this->validate([
            'nameAr'              => ['required', 'string', 'max:100'],
            'garmentType'         => ['required', 'string', 'max:50'],
            'unit'                => ['required', 'in:cm,inch'],
            'fields'              => ['required', 'array', 'min:1'],
            'fields.*.label_ar'   => ['required', 'string', 'max:100'],
        ], [
            'nameAr.required'            => 'اسم نوع القياس مطلوب',
            'fields.*.label_ar.required' => 'اسم كل حقل مطلوب',
        ]);

        $org = $tenant->getOrganization();
        $preparedFields = [];
        $usedKeys = [];

        foreach ($this->fields as $idx => $f) {
            $baseKey = Str::slug($f['label_ar'], '_');
            if ($baseKey === '') {
                $baseKey = 'field_' . ($idx + 1);
            }
            $key = $baseKey;
            $c = 1;
            while (in_array($key, $usedKeys, true)) {
                $key = $baseKey . '_' . $c++;
            }
            $usedKeys[] = $key;

            $preparedFields[] = [
                'field_key'      => $key,
                'field_label_ar' => $f['label_ar'],
                'field_label_en' => $f['label_ar'],
                'unit'           => $f['unit'] ?? $this->unit,
                'sort_order'     => $idx + 1,
                'is_required'    => (bool) ($f['is_required'] ?? false),
            ];
        }

        $service->createTemplate($org, [
            'name_ar'      => $this->nameAr,
            'name_en'      => $this->nameEn ?: $this->nameAr,
            'garment_type' => $this->garmentType,
            'unit'         => $this->unit,
            'is_active'    => true,
            'fields'       => $preparedFields,
        ]);

        $this->showCreateModal = false;
        session()->flash('success', 'تم إنشاء نوع القياس بنجاح');
    }

    public function openAddField(int $templateId): void
    {
        $this->activeTemplateId = $templateId;
        $this->newFieldLabelAr = '';
        $this->newFieldUnit = 'cm';
        $this->newFieldRequired = false;
    }

    public function saveNewField(TenantContext $tenant): void
    {
        $this->validate([
            'newFieldLabelAr' => ['required', 'string', 'max:100'],
        ], [
            'newFieldLabelAr.required' => 'اسم الحقل مطلوب',
        ]);

        $org = $tenant->getOrganization();
        $template = MeasurementTemplate::where('organization_id', $org->id)
            ->findOrFail($this->activeTemplateId);

        $baseKey = Str::slug($this->newFieldLabelAr, '_') ?: 'field_' . (MeasurementField::where('template_id', $template->id)->count() + 1);
        $key = $baseKey;
        $c = 1;
        while (MeasurementField::where('template_id', $template->id)->where('field_key', $key)->exists()) {
            $key = $baseKey . '_' . $c++;
        }

        MeasurementField::create([
            'template_id'    => $template->id,
            'field_key'      => $key,
            'field_label_ar' => $this->newFieldLabelAr,
            'field_label_en' => $this->newFieldLabelAr,
            'unit'           => $this->newFieldUnit,
            'sort_order'     => (int) MeasurementField::where('template_id', $template->id)->max('sort_order') + 1,
            'is_required'    => $this->newFieldRequired,
        ]);

        $this->activeTemplateId = null;
        session()->flash('success', 'تمت إضافة الحقل بنجاح');
    }

    public function deleteField(int $fieldId, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $field = MeasurementField::whereHas('template', fn ($q) => $q->where('organization_id', $org->id))
            ->findOrFail($fieldId);

        if ($field->values()->exists()) {
            session()->flash('error', 'لا يمكن حذف هذا الحقل لوجود قياسات عملاء مسجلة عليه.');
            return;
        }

        $field->delete();
        session()->flash('success', 'تم حذف الحقل');
    }

    public function toggleTemplate(int $templateId, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $tpl = MeasurementTemplate::where('organization_id', $org->id)->findOrFail($templateId);
        $tpl->update(['is_active' => !$tpl->is_active]);
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $templates = MeasurementTemplate::with(['fields' => fn ($q) => $q->orderBy('sort_order')])
            ->where('organization_id', $org->id)
            ->orderBy('sort_order')
            ->get();

        return view('livewire.measurements.template-manager', compact('templates'))
            ->layout('layouts.app', ['title' => 'إدارة أنواع وحقول القياسات']);
    }
}
