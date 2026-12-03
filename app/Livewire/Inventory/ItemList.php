<?php

namespace App\Livewire\Inventory;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\InventoryItem;
use App\Services\TenantContext;
use App\Services\InventoryService;

class ItemList extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showAdjustModal = false;
    public ?int $adjustItemId = null;
    public string $adjustType = 'in';
    public int $adjustQuantity = 1;
    public string $adjustReason = '';
    public ?int $adjustBranchId = null;

    public function openAdjust(int $itemId): void
    {
        $this->adjustItemId = $itemId;
        $this->showAdjustModal = true;
    }

    public function closeAdjust(): void
    {
        $this->showAdjustModal = false;
        $this->adjustItemId = null;
        $this->adjustQuantity = 1;
        $this->adjustReason = '';
    }

    public function saveAdjust(InventoryService $service, TenantContext $tenant): void
    {
        $org  = $tenant->getOrganization();
        $item = InventoryItem::where('organization_id', $org->id)->findOrFail($this->adjustItemId);

        $service->adjustStock(auth()->user(), $item, [
            'type'      => $this->adjustType,
            'quantity'  => $this->adjustQuantity,
            'reason'    => $this->adjustReason,
            'branch_id' => $this->adjustBranchId,
        ]);

        $this->closeAdjust();
        session()->flash('success', 'تم تعديل المخزون بنجاح');
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();

        $items = InventoryItem::where('organization_id', $org->id)
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->paginate(20);

        return view('livewire.inventory.item-list', compact('items'))
            ->layout('layouts.app', ['title' => __('nav.inventory')]);
    }
}
