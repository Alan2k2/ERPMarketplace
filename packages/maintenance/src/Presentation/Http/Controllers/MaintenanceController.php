<?php

declare(strict_types=1);

namespace Nubicus\Maintenance\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class MaintenanceController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $equipment = DB::table('cmms_equipment')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $workOrders = DB::table('cmms_work_orders as w')
            ->leftJoin('cmms_equipment as e', 'e.id', '=', 'w.equipment_id')
            ->where('w.tenant_id', $ctx->tenantId)->where('w.company_id', $ctx->companyId)
            ->select(['w.*', 'e.asset_tag', 'e.name as equipment_name'])
            ->orderByDesc('w.id')->get();

        return response()->json([
            'equipment' => $equipment,
            'work_orders' => $workOrders,
            'kpis' => [
                'operational' => $equipment->where('status', 'operational')->count(),
                'down_or_maint' => $equipment->where('status', '!=', 'operational')->count(),
                'open_wos' => $workOrders->where('status', '!=', 'completed')->count(),
            ],
        ]);
    }

    public function storeEquipment(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'location' => ['nullable', 'string', 'max:120'],
            'criticality' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);
        $count = DB::table('cmms_equipment')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('cmms_equipment')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'asset_tag' => sprintf('EQ-%05d', $count + 1),
            'name' => $v['name'],
            'location' => $v['location'] ?? 'Main Plant',
            'criticality' => $v['criticality'] ?? 'medium',
            'status' => 'operational',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cmms_equipment')->find($id)], 201);
    }

    public function setEquipmentStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['operational', 'down', 'maintenance'])]]);
        DB::table('cmms_equipment')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('cmms_equipment')->find($id)]);
    }

    public function storeWorkOrder(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'equipment_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'wo_type' => ['sometimes', Rule::in(['preventive', 'corrective', 'breakdown'])],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);
        $count = DB::table('cmms_work_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('cmms_work_orders')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'wo_number' => sprintf('MWO-%05d', $count + 1),
            'equipment_id' => $v['equipment_id'] ?? null,
            'title' => $v['title'],
            'wo_type' => $v['wo_type'] ?? 'preventive',
            'priority' => $v['priority'] ?? 'medium',
            'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('cmms_work_orders')->find($id)], 201);
    }

    public function setWorkOrderStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['open', 'in_progress', 'completed'])]]);
        DB::table('cmms_work_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }
}
