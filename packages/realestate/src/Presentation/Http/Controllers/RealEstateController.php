<?php

declare(strict_types=1);

namespace Nubicus\RealEstate\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class RealEstateController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        $units = DB::table('re_units')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderBy('unit_code')
            ->get();

        $leases = DB::table('re_leases as l')
            ->leftJoin('re_units as u', 'u.id', '=', 'l.unit_id')
            ->where('l.tenant_id', $ctx->tenantId)
            ->where('l.company_id', $ctx->companyId)
            ->select('l.*', 'u.unit_code', 'u.property_name')
            ->orderByDesc('l.id')
            ->get();

        $totalUnits = $units->count();
        $leasedUnits = $units->where('status', 'leased')->count();
        $activeLeases = $leases->where('status', 'active');
        $tickets = Schema::hasTable('re_tickets')
            ? DB::table('re_tickets as t')
                ->leftJoin('re_units as u', 'u.id', '=', 't.unit_id')
                ->where('t.tenant_id', $ctx->tenantId)
                ->where('t.company_id', $ctx->companyId)
                ->select('t.*', 'u.unit_code', 'u.property_name')
                ->orderByDesc('t.id')
                ->get()
            : collect();

        return response()->json([
            'data' => [
                'units' => $units,
                'leases' => $leases,
                'tickets' => $tickets,
                'kpis' => [
                    'total_units' => $totalUnits,
                    'leased_units' => $leasedUnits,
                    'vacant_units' => $units->where('status', 'vacant')->count(),
                    'occupancy_rate' => $totalUnits > 0 ? round(($leasedUnits / $totalUnits) * 100, 1) : 0.0,
                    'monthly_rent_roll' => round((float) $activeLeases->sum('monthly_rent'), 2),
                    'total_deposits' => round((float) $activeLeases->sum('deposit_amount'), 2),
                    'open_tickets' => $tickets->whereIn('status', ['open', 'in_progress'])->count(),
                ],
            ],
        ]);
    }

    public function storeUnit(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'unit_code' => ['required', 'string', 'max:32'],
            'property_name' => ['required', 'string', 'max:140'],
            'unit_type' => ['nullable', 'string', 'max:40'],
            'area_sqft' => ['nullable', 'integer', 'min:50'],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
        ]);

        $now = now();
        $id = DB::table('re_units')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'unit_code' => trim($data['unit_code']),
            'property_name' => trim($data['property_name']),
            'unit_type' => $data['unit_type'] ?? 'apartment',
            'area_sqft' => (int) ($data['area_sqft'] ?? 1000),
            'monthly_rent' => (float) $data['monthly_rent'],
            'status' => 'vacant',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['data' => DB::table('re_units')->find($id)], 201);
    }

    public function storeLease(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'tenant_name' => ['required', 'string', 'max:140'],
            'start_date' => ['nullable', 'date'],
            'term_months' => ['nullable', 'integer', 'min:1', 'max:240'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $unit = DB::table('re_units')
            ->where('id', $data['unit_id'])
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->first();

        if (! $unit) {
            return response()->json(['message' => 'Property unit not found.'], 404);
        }

        $monthlyRent = isset($data['monthly_rent']) ? (float) $data['monthly_rent'] : (float) $unit->monthly_rent;
        $deposit = isset($data['deposit_amount']) ? (float) $data['deposit_amount'] : round($monthlyRent * 2, 4);
        $leaseNumber = 'LSE-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        $now = now();

        $id = DB::table('re_leases')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'lease_number' => $leaseNumber,
            'unit_id' => $unit->id,
            'tenant_name' => trim($data['tenant_name']),
            'start_date' => $data['start_date'] ?? now()->toDateString(),
            'term_months' => (int) ($data['term_months'] ?? 12),
            'monthly_rent' => $monthlyRent,
            'deposit_amount' => $deposit,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('re_units')
            ->where('id', $unit->id)
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->update(['status' => 'leased', 'updated_at' => $now]);

        return response()->json(['data' => DB::table('re_leases')->find($id)], 201);
    }

    public function updateLeaseStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'status' => ['required', 'in:active,expired,terminated'],
        ]);

        $lease = DB::table('re_leases')
            ->where('id', $id)
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->first();

        if (! $lease) {
            return response()->json(['message' => 'Lease not found.'], 404);
        }

        DB::table('re_leases')->where('id', $id)->update([
            'status' => $data['status'],
            'updated_at' => now(),
        ]);

        DB::table('re_units')
            ->where('id', $lease->unit_id)
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->update([
                'status' => $data['status'] === 'active' ? 'leased' : 'vacant',
                'updated_at' => now(),
            ]);

        return response()->json(['data' => DB::table('re_leases')->find($id)]);
    }

    public function storeTicket(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'category' => ['nullable', 'in:plumbing,electrical,hvac,general'],
            'issue' => ['required', 'string', 'max:200'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
        ]);
        $count = DB::table('re_tickets')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('re_tickets')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'ticket_no' => sprintf('MNT-%05d', $count + 1),
            'unit_id' => $data['unit_id'],
            'category' => $data['category'] ?? 'general',
            'issue' => trim($data['issue']),
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('re_tickets')->find($id)], 201);
    }

    public function updateTicketStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate(['status' => ['required', 'in:open,in_progress,resolved']]);
        DB::table('re_tickets')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->update(['status' => $data['status'], 'updated_at' => now()]);

        return response()->json(['data' => DB::table('re_tickets')->find($id)]);
    }
}
