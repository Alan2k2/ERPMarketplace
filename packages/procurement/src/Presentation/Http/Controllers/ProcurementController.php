<?php

declare(strict_types=1);

namespace Nubicus\Procurement\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class ProcurementController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        $rfqs = DB::table('proc_rfqs as r')
            ->leftJoin('proc_suppliers as s', 's.id', '=', 'r.supplier_id')
            ->where('r.tenant_id', $ctx->tenantId)
            ->where('r.company_id', $ctx->companyId)
            ->select([
                'r.id', 'r.rfq_number', 'r.title', 'r.supplier_id',
                's.name as supplier_name', 'r.quoted_amount', 'r.status', 'r.created_at',
            ])
            ->orderByDesc('r.id')
            ->get();

        return response()->json([
            'suppliers' => DB::table('proc_suppliers')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'requisitions' => DB::table('proc_requisitions')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'rfqs' => $rfqs,
        ]);
    }

    public function storeSupplier(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['name' => ['required', 'string', 'max:150'], 'category' => ['sometimes', 'string', 'max:80'], 'rating' => ['sometimes', 'integer', 'min:1', 'max:5']]);
        $count = DB::table('proc_suppliers')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('proc_suppliers')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'vendor_code' => sprintf('VND-%05d', $count + 1), 'name' => $v['name'],
            'category' => $v['category'] ?? 'General', 'rating' => (int) ($v['rating'] ?? 5),
            'status' => 'qualified', 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('proc_suppliers')->find($id)], 201);
    }

    public function toggleSupplierStatus(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $sup = DB::table('proc_suppliers')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $sup) {
            return response()->json(['message' => 'Supplier not found.'], 404);
        }
        $next = $sup->status === 'qualified' ? 'suspended' : 'qualified';
        DB::table('proc_suppliers')->where('id', $id)->update(['status' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('proc_suppliers')->find($id)]);
    }

    public function storeRequisition(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['department' => ['required', 'string', 'max:100'], 'item_description' => ['required', 'string', 'max:180'], 'estimated_cost' => ['required', 'numeric', 'min:0']]);
        $count = DB::table('proc_requisitions')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('proc_requisitions')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'req_number' => sprintf('PR-%05d', $count + 1), 'department' => $v['department'],
            'item_description' => $v['item_description'],
            'estimated_cost' => number_format((float) $v['estimated_cost'], 4, '.', ''),
            'status' => 'submitted', 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('proc_requisitions')->find($id)], 201);
    }

    public function decideRequisition(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        DB::table('proc_requisitions')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeRfq(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'supplier_id' => ['nullable', 'integer'],
            'quoted_amount' => ['required', 'numeric', 'min:0'],
        ]);
        $count = DB::table('proc_rfqs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('proc_rfqs')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'rfq_number' => sprintf('RFQ-%05d', $count + 1),
            'title' => $v['title'],
            'supplier_id' => $v['supplier_id'] ?? null,
            'quoted_amount' => number_format((float) $v['quoted_amount'], 4, '.', ''),
            'status' => 'open',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('proc_rfqs')->find($id)], 201);
    }

    public function awardRfq(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $updated = DB::table('proc_rfqs')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->update(['status' => 'awarded', 'updated_at' => now('UTC')]);

        if ($updated === 0) {
            return response()->json(['message' => 'RFQ not found.'], 404);
        }

        return response()->json(['data' => DB::table('proc_rfqs')->find($id)]);
    }
}
