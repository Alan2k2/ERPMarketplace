<?php

declare(strict_types=1);

namespace Nubicus\Facility\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class FacilityController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'visitors' => DB::table('fac_visitors')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'bookings' => DB::table('fac_bookings')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function checkInVisitor(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'visitor_name' => ['required', 'string', 'max:140'],
            'host_name' => ['nullable', 'string', 'max:140'],
            'purpose' => ['nullable', 'string', 'max:160'],
        ]);

        $count = DB::table('fac_visitors')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('fac_visitors')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'pass_code' => sprintf('VIS-%05d', $count + 1),
            'visitor_name' => $v['visitor_name'], 'host_name' => $v['host_name'] ?? null,
            'purpose' => $v['purpose'] ?? 'Business Visit', 'status' => 'checked_in',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('fac_visitors')->find($id)], 201);
    }

    public function checkOutVisitor(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('fac_visitors')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'checked_out', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'checked_out']);
    }

    public function storeBooking(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'space_name' => ['required', 'string', 'max:120'],
            'booked_by' => ['required', 'string', 'max:120'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'slot' => ['sometimes', 'string', 'max:40'],
        ]);

        $id = DB::table('fac_bookings')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'space_name' => $v['space_name'], 'booked_by' => $v['booked_by'],
            'booking_date' => $v['booking_date'], 'slot' => $v['slot'] ?? '10:00-11:00',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('fac_bookings')->find($id)], 201);
    }

    public function cancelBooking(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('fac_bookings')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->delete();

        return response()->json(['status' => 'cancelled']);
    }
}
