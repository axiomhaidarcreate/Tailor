<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Organization;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function adjustStock(
        InventoryItem $item,
        User $actor,
        string $type,
        string $quantity,
        ?string $notes = null,
        ?string $referenceType = 'manual',
        ?int $referenceId = null
    ): StockMovement {
        return DB::transaction(function () use ($item, $actor, $type, $quantity, $notes, $referenceType, $referenceId) {
            $locked = InventoryItem::lockForUpdate()->findOrFail($item->id);
            $before = (string) $locked->quantity;

            if (in_array($type, ['in', 'return'], true)) {
                $after = bcadd($before, $quantity, 3);
            } elseif ($type === 'out') {
                if (bccomp($before, $quantity, 3) < 0) {
                    throw new \DomainException('Insufficient stock quantity.');
                }
                $after = bcsub($before, $quantity, 3);
            } else {
                // adjustment sets absolute or delta; treat as new quantity if adjustment
                $after = $quantity;
            }

            $locked->update(['quantity' => $after]);

            return StockMovement::create([
                'organization_id'   => $locked->organization_id,
                'inventory_item_id' => $locked->id,
                'branch_id'         => $locked->branch_id,
                'created_by'        => $actor->id,
                'type'              => $type,
                'quantity'          => $quantity,
                'quantity_before'   => $before,
                'quantity_after'    => $after,
                'reference_type'    => $referenceType,
                'reference_id'      => $referenceId,
                'notes'             => $notes,
            ]);
        });
    }

    public function transferBetweenBranches(
        Organization $org,
        InventoryItem $sourceItem,
        Branch $targetBranch,
        User $actor,
        string $quantity,
        ?string $notes = null
    ): array {
        if ($targetBranch->organization_id !== $org->id) {
            throw new \InvalidArgumentException('Target branch does not belong to this organization.');
        }

        return DB::transaction(function () use ($org, $sourceItem, $targetBranch, $actor, $quantity, $notes) {
            $outMovement = $this->adjustStock(
                $sourceItem,
                $actor,
                'out',
                $quantity,
                $notes ?? "Transfer to branch #{$targetBranch->id}",
                'transfer',
                $targetBranch->id
            );

            $targetItem = InventoryItem::firstOrCreate(
                [
                    'organization_id' => $org->id,
                    'branch_id'       => $targetBranch->id,
                    'name'            => $sourceItem->name,
                    'sku'             => $sourceItem->sku,
                ],
                [
                    'category'     => $sourceItem->category,
                    'unit'         => $sourceItem->unit,
                    'quantity'     => 0,
                    'min_quantity' => $sourceItem->min_quantity,
                    'unit_cost'    => $sourceItem->unit_cost,
                    'currency'     => $sourceItem->currency,
                    'color'        => $sourceItem->color,
                ]
            );

            $inMovement = $this->adjustStock(
                $targetItem,
                $actor,
                'in',
                $quantity,
                $notes ?? "Transfer from branch #{$sourceItem->branch_id}",
                'transfer',
                $sourceItem->branch_id
            );

            return ['out' => $outMovement, 'in' => $inMovement, 'target_item' => $targetItem->fresh()];
        });
    }
}
