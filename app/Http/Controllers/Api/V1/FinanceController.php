<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\FinanceService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function __construct(
        private FinanceService $financeService,
        private TenantContext $tenantContext
    ) {}

    public function accounts(): JsonResponse
    {
        $accounts = \App\Models\Account::withSum('transactions as total_in', 'amount')
            ->get();
        return response()->json(['accounts' => $accounts]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $txs = \App\Models\FinancialTransaction::with(['account:id,name', 'createdBy:id,name'])
            ->when($request->type,       fn ($q) => $q->where('type', $request->type))
            ->when($request->account_id, fn ($q) => $q->where('account_id', $request->account_id))
            ->when($request->from_date,  fn ($q) => $q->whereDate('transaction_date', '>=', $request->from_date))
            ->when($request->to_date,    fn ($q) => $q->whereDate('transaction_date', '<=', $request->to_date))
            ->when($request->customer_id,fn ($q) => $q->where('customer_id', $request->customer_id))
            ->latest('transaction_date')
            ->paginate((int) ($request->per_page ?? 20));

        return response()->json($txs);
    }

    public function storeTransaction(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'account_id'        => 'required|integer',
            'type'              => 'required|in:income,expense,refund,advance',
            'amount'            => 'required|numeric|min:0.01',
            'currency'          => 'nullable|in:YER,SAR,USD',
            'description'       => 'nullable|string|max:500',
            'transaction_date'  => 'nullable|date',
            'order_id'          => 'nullable|integer',
            'customer_id'       => 'nullable|integer',
            'supplier_id'       => 'nullable|integer',
            'payment_method_id' => 'nullable|integer',
            'reference_number'  => 'nullable|string|max:100',
        ]);

        $tx = $this->financeService->recordTransaction($org, $request->user(), $data);

        return response()->json(['transaction' => $tx], 201);
    }

    public function reverseTransaction(Request $request, int $txId): JsonResponse
    {
        $org    = $this->tenantContext->getOrganization();
        $tx     = \App\Models\FinancialTransaction::where('organization_id', $org->id)->findOrFail($txId);
        $data   = $request->validate(['reason' => 'required|string|max:500']);
        $result = $this->financeService->reverseTransaction($tx, $request->user(), $data['reason']);

        return response()->json(['transaction' => $result]);
    }

    public function summary(Request $request): JsonResponse
    {
        $org      = $this->tenantContext->getOrganization();
        $from     = $request->from_date ?? now()->startOfMonth()->toDateString();
        $to       = $request->to_date   ?? now()->toDateString();

        $income   = \App\Models\FinancialTransaction::where('organization_id', $org->id)
            ->whereIn('type', ['income', 'advance'])
            ->where('is_reversed', false)
            ->whereBetween('transaction_date', [$from, $to])
            ->sum('amount');

        $expenses = \App\Models\FinancialTransaction::where('organization_id', $org->id)
            ->whereIn('type', ['expense', 'refund'])
            ->where('is_reversed', false)
            ->whereBetween('transaction_date', [$from, $to])
            ->sum('amount');

        $outstanding = \App\Models\Customer::where('organization_id', $org->id)
            ->sum('outstanding_balance');

        return response()->json([
            'from'               => $from,
            'to'                 => $to,
            'income'             => (string) $income,
            'expenses'           => (string) $expenses,
            'net'                => bcsub((string) $income, (string) $expenses, 2),
            'customer_balances'  => (string) $outstanding,
        ]);
    }
}
