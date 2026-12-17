<?php

declare(strict_types=1);

namespace Nubicus\Hospitality\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class HospitalityController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        $rooms = DB::table('hosp_rooms')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderBy('room_number')
            ->get();

        $reservations = DB::table('hosp_reservations as r')
            ->leftJoin('hosp_rooms as rm', 'rm.id', '=', 'r.room_id')
            ->where('r.tenant_id', $ctx->tenantId)
            ->where('r.company_id', $ctx->companyId)
            ->select('r.*', 'rm.room_number', 'rm.room_type')
            ->orderByDesc('r.id')
            ->get();

        $totalRooms = $rooms->count();
        $occupiedRooms = $rooms->where('occupancy_status', 'occupied')->count();
        $dirtyRooms = $rooms->where('housekeeping_status', 'dirty')->count();
        $folios = Schema::hasTable('hosp_folios')
            ? DB::table('hosp_folios as f')
                ->leftJoin('hosp_reservations as r', 'r.id', '=', 'f.reservation_id')
                ->where('f.tenant_id', $ctx->tenantId)
                ->where('f.company_id', $ctx->companyId)
                ->select('f.*', 'r.booking_code', 'r.guest_name')
                ->orderByDesc('f.id')
                ->get()
            : collect();

        return response()->json([
            'data' => [
                'rooms' => $rooms,
                'reservations' => $reservations,
                'folios' => $folios,
                'kpis' => [
                    'total_rooms' => $totalRooms,
                    'occupied_rooms' => $occupiedRooms,
                    'occupancy_rate' => $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0.0,
                    'dirty_rooms' => $dirtyRooms,
                    'active_reservations' => $reservations->whereIn('status', ['confirmed', 'checked_in'])->count(),
                    'total_revenue' => round((float) $reservations->where('status', '!=', 'cancelled')->sum('total_amount') + (float) $folios->sum('amount'), 2),
                    'open_folio_balance' => round((float) $folios->where('status', 'open')->sum('amount'), 2),
                ],
            ],
        ]);
    }

    public function storeRoom(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'room_number' => ['required', 'string', 'max:32'],
            'room_type' => ['nullable', 'string', 'max:48'],
            'floor' => ['nullable', 'string', 'max:24'],
            'nightly_rate' => ['required', 'numeric', 'min:0'],
        ]);

        $now = now();
        $id = DB::table('hosp_rooms')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'room_number' => trim($data['room_number']),
            'room_type' => $data['room_type'] ?? 'deluxe',
            'floor' => $data['floor'] ?? null,
            'nightly_rate' => (float) $data['nightly_rate'],
            'housekeeping_status' => 'clean',
            'occupancy_status' => 'available',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['data' => DB::table('hosp_rooms')->find($id)], 201);
    }

    public function updateHousekeeping(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'housekeeping_status' => ['required', 'in:clean,dirty,inspecting'],
        ]);

        $updated = DB::table('hosp_rooms')
            ->where('id', $id)
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->update([
                'housekeeping_status' => $data['housekeeping_status'],
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        return response()->json(['data' => DB::table('hosp_rooms')->find($id)]);
    }

    public function storeReservation(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'room_id' => ['required', 'integer'],
            'guest_name' => ['required', 'string', 'max:140'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'check_in_date' => ['nullable', 'date'],
            'nights' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $room = DB::table('hosp_rooms')
            ->where('id', $data['room_id'])
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->first();

        if (! $room) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        $nights = (int) $data['nights'];
        $totalAmount = round(((float) $room->nightly_rate) * $nights, 4);
        $bookingCode = 'RES-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        $now = now();

        $id = DB::table('hosp_reservations')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'booking_code' => $bookingCode,
            'room_id' => $room->id,
            'guest_name' => trim($data['guest_name']),
            'guest_phone' => $data['guest_phone'] ?? null,
            'check_in_date' => $data['check_in_date'] ?? now()->toDateString(),
            'nights' => $nights,
            'total_amount' => $totalAmount,
            'status' => 'confirmed',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['data' => DB::table('hosp_reservations')->find($id)], 201);
    }

    public function updateReservationStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,checked_in,checked_out,cancelled'],
        ]);

        $res = DB::table('hosp_reservations')
            ->where('id', $id)
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->first();

        if (! $res) {
            return response()->json(['message' => 'Reservation not found.'], 404);
        }

        DB::table('hosp_reservations')->where('id', $id)->update([
            'status' => $data['status'],
            'updated_at' => now(),
        ]);

        if ($data['status'] === 'checked_in') {
            DB::table('hosp_rooms')
                ->where('id', $res->room_id)
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->update(['occupancy_status' => 'occupied', 'updated_at' => now()]);
        } elseif ($data['status'] === 'checked_out') {
            DB::table('hosp_rooms')
                ->where('id', $res->room_id)
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->update([
                    'occupancy_status' => 'available',
                    'housekeeping_status' => 'dirty',
                    'updated_at' => now(),
                ]);
        }

        return response()->json(['data' => DB::table('hosp_reservations')->find($id)]);
    }

    public function storeFolioCharge(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'reservation_id' => ['required', 'integer'],
            'category' => ['nullable', 'in:restaurant,spa,minibar,laundry'],
            'description' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);
        $count = DB::table('hosp_folios')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('hosp_folios')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'folio_code' => sprintf('FOL-%05d', $count + 1),
            'reservation_id' => $data['reservation_id'],
            'category' => $data['category'] ?? 'restaurant',
            'description' => trim($data['description']),
            'amount' => (float) $data['amount'],
            'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('hosp_folios')->find($id)], 201);
    }

    public function settleFolioCharge(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('hosp_folios')->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->update(['status' => 'settled', 'updated_at' => now()]);

        return response()->json(['data' => DB::table('hosp_folios')->find($id)]);
    }
}
