<?php

declare(strict_types=1);

namespace Nubicus\Travel\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class TravelController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $trips = DB::table('trv_requests')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $perDiems = DB::table('trv_per_diems as p')
            ->leftJoin('trv_requests as r', 'r.id', '=', 'p.trip_id')
            ->where('p.tenant_id', $ctx->tenantId)->where('p.company_id', $ctx->companyId)
            ->select(['p.*', 'r.trip_code', 'r.traveler_name', 'r.destination'])
            ->orderByDesc('p.id')->get();

        return response()->json([
            'trips' => $trips,
            'per_diems' => $perDiems,
            'kpis' => [
                'approved_budget' => (float) $trips->whereIn('status', ['approved', 'completed'])->sum('estimated_budget'),
                'pending_trips' => $trips->where('status', 'requested')->count(),
                'logged_expenses' => (float) $perDiems->sum('amount'),
            ],
        ]);
    }

    public function storeTrip(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'traveler_name' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:140'],
            'purpose' => ['required', 'string', 'max:200'],
            'estimated_budget' => ['required', 'numeric', 'min:0'],
        ]);
        $count = DB::table('trv_requests')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('trv_requests')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'trip_code' => sprintf('TRV-%05d', $count + 1),
            'traveler_name' => $v['traveler_name'],
            'destination' => $v['destination'],
            'purpose' => $v['purpose'],
            'estimated_budget' => number_format((float) $v['estimated_budget'], 4, '.', ''),
            'status' => 'requested',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('trv_requests')->find($id)], 201);
    }

    public function decideTrip(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected', 'completed'])]]);
        DB::table('trv_requests')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storePerDiem(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'trip_id' => ['required', 'integer'],
            'category' => ['required', Rule::in(['flight', 'hotel', 'meals', 'transport'])],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);
        $trip = DB::table('trv_requests')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $v['trip_id'])->first();
        if (! $trip) {
            return response()->json(['message' => 'Trip not found.'], 404);
        }
        $id = DB::table('trv_per_diems')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'trip_id' => $v['trip_id'],
            'category' => $v['category'],
            'amount' => number_format((float) $v['amount'], 4, '.', ''),
            'currency' => 'USD',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('trv_per_diems')->find($id)], 201);
    }
}
