<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Handles tailoring-shop financial transactions inside DB transactions.
 * Completely separate from SaaS subscription billing.
 * Never deletes approved transactions — uses reversals instead.
 */
class FinanceService
{
    public function recordTransaction(Organization $org, User $actor, array $data): FinancialTransaction
    {
        return DB::transaction(function () use ($org, $actor, $data) {
            $account = Account::where('organization_id', $org->id)
                ->lockForUpdate()
                ->findOrFail($data['account_id']);

            $amount = (string) $data['amount'];
            $type   = $data['type'];

            $tx = FinancialTransaction::create([
                'organization_id'   => $org->id,
                'account_id'        => $account->id,
                'order_id'          => $data['order_id'] ?? null,
                'customer_id'       => $data['customer_id'] ?? null,
                'supplier_id'       => $data['supplier_id'] ?? null,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'created_by'        => $actor->id,
                'reference_number'  => $data['reference_number'] ?? ('TX-' . now()->format('YmdHis') . '-' . random_int(100, 999)),
                'type'              => $type,
                'amount'            => $amount,
                'currency'          => $data['currency'] ?? $account->currency,
                'description'       => $data['description'] ?? null,
                'transaction_date'  => $data['transaction_date'] ?? now()->toDateString(),
            ]);

            // Update account balance safely using bcmath
            if (in_array($type, ['income', 'advance'], true)) {
                $account->balance = bcadd((string) $account->balance, $amount, 2);
            } elseif (in_array($type, ['expense', 'refund'], true)) {
                $account->balance = bcsub((string) $account->balance, $amount, 2);
            }
            $account->save();

            // Update order payment tracking if linked
            if (! empty($data['order_id']) && in_array($type, ['income', 'advance'], true)) {
                $order = Order::where('organization_id', $org->id)->lockForUpdate()->find($data['order_id']);
                if ($order) {
                    $order->advance_paid      = bcadd((string) $order->advance_paid, $amount, 2);
                    $order->remaining_balance = bcsub((string) $order->total_amount, (string) $order->advance_paid, 2);
                    $order->save();
                }
            }

            // Update customer balance if linked
            if (! empty($data['customer_id']) && in_array($type, ['income', 'advance'], true)) {
                $customer = Customer::where('organization_id', $org->id)->lockForUpdate()->find($data['customer_id']);
                if ($customer) {
                    $customer->outstanding_balance = bcsub((string) $customer->outstanding_balance, $amount, 2);
                    $customer->save();
                }
            }

            return $tx->fresh('account');
        });
    }

    /**
     * Reverse a financial transaction without deleting it (audit-safe).
     */
    public function reverseTransaction(FinancialTransaction $tx, User $actor, string $reason): FinancialTransaction
    {
        if ($tx->is_reversed) {
            throw new \DomainException('Transaction is already reversed.');
        }

        return DB::transaction(function () use ($tx, $actor, $reason) {
            $account = Account::lockForUpdate()->findOrFail($tx->account_id);
            $amount  = (string) $tx->amount;

            if (in_array($tx->type, ['income', 'advance'], true)) {
                $account->balance = bcsub((string) $account->balance, $amount, 2);
            } elseif (in_array($tx->type, ['expense', 'refund'], true)) {
                $account->balance = bcadd((string) $account->balance, $amount, 2);
            }
            $account->save();

            $tx->update([
                'is_reversed'     => true,
                'reversed_by'     => $actor->id,
                'reversed_at'     => now(),
                'reversal_reason' => $reason,
            ]);

            return $tx->fresh();
        });
    }

    public function recordExpense(Organization $org, User $actor, array $data): Expense
    {
        return DB::transaction(function () use ($org, $actor, $data) {
            $expense = Expense::create([
                'organization_id'     => $org->id,
                'branch_id'           => $data['branch_id'] ?? null,
                'account_id'          => $data['account_id'] ?? null,
                'expense_category_id' => $data['expense_category_id'] ?? null,
                'created_by'          => $actor->id,
                'description'         => $data['description'],
                'amount'              => $data['amount'],
                'currency'            => $data['currency'] ?? $org->currency,
                'expense_date'        => $data['expense_date'] ?? now()->toDateString(),
                'reference'           => $data['reference'] ?? null,
            ]);

            if (! empty($data['account_id'])) {
                $this->recordTransaction($org, $actor, [
                    'account_id'       => $data['account_id'],
                    'type'             => 'expense',
                    'amount'           => $data['amount'],
                    'currency'         => $expense->currency,
                    'description'      => $expense->description,
                    'transaction_date' => $expense->expense_date->toDateString(),
                    'reference_number' => $expense->reference,
                ]);
            }

            return $expense;
        });
    }
}
