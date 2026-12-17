<?php

declare(strict_types=1);

namespace Nubicus\Logistics\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class LogisticsController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'vehicles' => DB::table('log_vehicles')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'shipments' => DB::table('log_shipments')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeVehicle(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'plate_number' => ['required', 'string', 'max:40'],
            'model_name' => ['required', 'string', 'max:120'],
            'driver_name' => ['nullable', 'string', 'max:120'],
        ]);

        $id = DB::table('log_vehicles')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'plate_number' => strtoupper($v['plate_number']), 'model_name' => $v['model_name'],
            'driver_name' => $v['driver_name'] ?? null, 'status' => 'available',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('log_vehicles')->find($id)], 201);
    }

    public function storeShipment(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'carrier_or_vehicle' => ['nullable', 'string', 'max:120'],
            'freight_cost' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $count = DB::table('log_shipments')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('log_shipments')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'tracking_number' => sprintf('SHP-%06d', $count + 1),
            'origin' => $v['origin'], 'destination' => $v['destination'],
            'carrier_or_vehicle' => $v['carrier_or_vehicle'] ?? null,
            'freight_cost' => number_format((float) ($v['freight_cost'] ?? 0), 4, '.', ''),
            'status' => 'booked',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('log_shipments')->find($id)], 201);
    }

    public function updateShipmentStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['booked', 'dispatched', 'delivered'])]]);
        DB::table('log_shipments')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function updateVehicleStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['available', 'on_trip', 'maintenance'])]]);
        DB::table('log_vehicles')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }
}
