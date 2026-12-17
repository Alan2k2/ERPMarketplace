<?php

declare(strict_types=1);

namespace Nubicus\FieldService\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class FieldServiceController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        $parts = DB::table('fs_parts_usage as p')
            ->leftJoin('fs_dispatches as d', 'd.id', '=', 'p.dispatch_id')
            ->where('p.tenant_id', $ctx->tenantId)
            ->where('p.company_id', $ctx->companyId)
            ->select([
                'p.id', 'p.dispatch_id', 'd.job_number', 'd.customer_site',
                'p.part_sku', 'p.qty', 'p.unit_cost', 'p.created_at',
            ])
            ->orderByDesc('p.id')
            ->get();

        return response()->json([
            'dispatches' => DB::table('fs_dispatches')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'amcs' => DB::table('fs_amcs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'parts' => $parts,
        ]);
    }

    public function storeDispatch(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['customer_site' => ['required', 'string', 'max:150'], 'technician' => ['required', 'string', 'max:120'], 'service_task' => ['required', 'string', 'max:180']]);
        $count = DB::table('fs_dispatches')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('fs_dispatches')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'job_number' => sprintf('FS-%05d', $count + 1), 'customer_site' => $v['customer_site'],
            'technician' => $v['technician'], 'service_task' => $v['service_task'],
            'status' => 'scheduled', 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('fs_dispatches')->find($id)], 201);
    }

    public function updateDispatchStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['scheduled', 'en_route', 'completed'])]]);
        DB::table('fs_dispatches')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeAmc(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['customer_name' => ['required', 'string', 'max:150'], 'annual_fee' => ['required', 'numeric', 'min:0']]);
        $count = DB::table('fs_amcs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('fs_amcs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'amc_number' => sprintf('AMC-%05d', $count + 1), 'customer_name' => $v['customer_name'],
            'annual_fee' => number_format((float) $v['annual_fee'], 4, '.', ''),
            'status' => 'active', 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('fs_amcs')->find($id)], 201);
    }

    public function updateAmcStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['active', 'renewed', 'cancelled'])]]);
        $updated = DB::table('fs_amcs')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        if ($updated === 0) {
            return response()->json(['message' => 'AMC not found.'], 404);
        }

        return response()->json(['data' => DB::table('fs_amcs')->find($id)]);
    }

    public function storePartUsage(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'dispatch_id' => ['required', 'integer'],
            'part_sku' => ['required', 'string', 'max:80'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $dispatch = DB::table('fs_dispatches')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $v['dispatch_id'])
            ->first();

        if (! $dispatch) {
            return response()->json(['message' => 'Dispatch job not found.'], 404);
        }

        $id = DB::table('fs_parts_usage')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'dispatch_id' => $v['dispatch_id'],
            'part_sku' => strtoupper(trim($v['part_sku'])),
            'qty' => (int) $v['qty'],
            'unit_cost' => number_format((float) $v['unit_cost'], 4, '.', ''),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('fs_parts_usage')->find($id)], 201);
    }
}
