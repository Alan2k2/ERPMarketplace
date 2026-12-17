<?php

declare(strict_types=1);

namespace Nubicus\Healthcare\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class HealthcareController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $patients = DB::table('hc_patients')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $appts = DB::table('hc_appointments as a')
            ->leftJoin('hc_patients as p', 'p.id', '=', 'a.patient_id')
            ->where('a.tenant_id', $ctx->tenantId)->where('a.company_id', $ctx->companyId)
            ->select(['a.*', 'p.mrn_code', 'p.full_name as patient_name'])
            ->orderByDesc('a.id')->get();
        $rx = DB::table('hc_prescriptions as r')
            ->leftJoin('hc_patients as p', 'p.id', '=', 'r.patient_id')
            ->where('r.tenant_id', $ctx->tenantId)->where('r.company_id', $ctx->companyId)
            ->select(['r.*', 'p.mrn_code', 'p.full_name as patient_name'])
            ->orderByDesc('r.id')->get();
        $labs = Schema::hasTable('hc_lab_orders')
            ? DB::table('hc_lab_orders as l')
                ->leftJoin('hc_patients as p', 'p.id', '=', 'l.patient_id')
                ->where('l.tenant_id', $ctx->tenantId)->where('l.company_id', $ctx->companyId)
                ->select(['l.*', 'p.mrn_code', 'p.full_name as patient_name'])
                ->orderByDesc('l.id')->get()
            : collect();

        return response()->json([
            'patients' => $patients,
            'appointments' => $appts,
            'prescriptions' => $rx,
            'labs' => $labs,
            'kpis' => [
                'total_patients' => $patients->count(),
                'scheduled_appts' => $appts->whereIn('status', ['scheduled', 'checked_in'])->count(),
                'pending_rx' => $rx->where('status', 'prescribed')->count(),
                'pending_labs' => $labs->where('status', 'ordered')->count(),
            ],
        ]);
    }

    public function storePatient(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:40'],
            'insurance_provider' => ['nullable', 'string', 'max:120'],
        ]);
        $count = DB::table('hc_patients')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('hc_patients')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'mrn_code' => sprintf('MRN-%05d', $count + 1),
            'full_name' => $v['full_name'],
            'blood_group' => $v['blood_group'] ?? 'O+',
            'phone' => $v['phone'] ?? null,
            'insurance_provider' => $v['insurance_provider'] ?? 'Self-Pay',
            'status' => 'active',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('hc_patients')->find($id)], 201);
    }

    public function storeAppointment(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'patient_id' => ['required', 'integer'],
            'doctor_name' => ['required', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:80'],
            'scheduled_date' => ['nullable', 'date'],
        ]);
        $count = DB::table('hc_appointments')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('hc_appointments')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'appt_code' => sprintf('OPD-%05d', $count + 1),
            'patient_id' => $v['patient_id'],
            'doctor_name' => $v['doctor_name'],
            'department' => $v['department'] ?? 'General Medicine',
            'scheduled_date' => $v['scheduled_date'] ?? now('UTC')->format('Y-m-d'),
            'status' => 'scheduled',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('hc_appointments')->find($id)], 201);
    }

    public function updateAppointmentStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['scheduled', 'checked_in', 'completed', 'cancelled'])]]);
        DB::table('hc_appointments')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storePrescription(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'patient_id' => ['required', 'integer'],
            'doctor_name' => ['required', 'string', 'max:120'],
            'medication' => ['required', 'string', 'max:180'],
            'dosage' => ['required', 'string', 'max:100'],
        ]);
        $count = DB::table('hc_prescriptions')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('hc_prescriptions')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'rx_number' => sprintf('RX-%05d', $count + 1),
            'patient_id' => $v['patient_id'],
            'doctor_name' => $v['doctor_name'],
            'medication' => $v['medication'],
            'dosage' => $v['dosage'],
            'status' => 'prescribed',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('hc_prescriptions')->find($id)], 201);
    }

    public function dispensePrescription(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('hc_prescriptions')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'dispensed', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'dispensed']);
    }

    public function storeLabOrder(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'patient_id' => ['required', 'integer'],
            'test_name' => ['required', 'string', 'max:160'],
            'specimen' => ['nullable', 'string', 'max:80'],
        ]);
        $count = DB::table('hc_lab_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('hc_lab_orders')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'lab_code' => sprintf('LAB-%05d', $count + 1),
            'patient_id' => $v['patient_id'],
            'test_name' => trim($v['test_name']),
            'specimen' => $v['specimen'] ?? 'Blood',
            'result_summary' => null,
            'status' => 'ordered',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('hc_lab_orders')->find($id)], 201);
    }

    public function recordLabResult(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'result_summary' => ['required', 'string', 'max:240'],
            'status' => ['sometimes', Rule::in(['completed', 'critical_alert'])],
        ]);
        DB::table('hc_lab_orders')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update([
                'result_summary' => trim($v['result_summary']),
                'status' => $v['status'] ?? 'completed',
                'updated_at' => now('UTC'),
            ]);

        return response()->json(['data' => DB::table('hc_lab_orders')->find($id)]);
    }
}
