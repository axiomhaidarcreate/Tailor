<?php

namespace App\Livewire\Settings;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Services\TenantContext;

class OrganizationSettings extends Component
{
    use WithFileUploads;

    public string $orgName = '';
    public string $currency = 'YER';
    public string $language = 'ar';
    public string $phone = '';
    public string $address = '';
    public $logo = null;

    public function mount(TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $this->orgName  = $org->name;
        $this->currency = $org->currency ?? 'YER';
        $this->phone    = $org->phone ?? '';
        $this->address  = $org->address ?? '';
    }

    public function saveSettings(TenantContext $tenant): void
    {
        $this->validate([
            'orgName'  => ['required', 'string', 'max:150'],
            'currency' => ['required', 'in:YER,SAR,USD'],
            'logo'     => ['nullable', 'image', 'max:2048'],
        ]);

        $org  = $tenant->getOrganization();
        $data = [
            'name'     => $this->orgName,
            'currency' => $this->currency,
            'phone'    => $this->phone,
            'address'  => $this->address,
        ];

        if ($this->logo) {
            $data['logo'] = $this->logo->store("orgs/{$org->id}/logo", 'public');
        }

        $org->update($data);
        session()->flash('success', 'تم حفظ إعدادات المؤسسة بنجاح');
    }

    public function render()
    {
        return view('livewire.settings.organization-settings')
            ->layout('layouts.app', ['title' => __('nav.settings')]);
    }
}
