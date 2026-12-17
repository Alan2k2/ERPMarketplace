<?php

declare(strict_types=1);

namespace Nubicus\Iot\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class IotController
{
    public function __construct(private readonly TenantContextHolder $holder)
    {
    }

    public function devices(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = DB::table('iot_devices')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        $online = $rows->where('status', 'ONLINE')->count();
        $alerts = DB::table('iot_readings')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('is_alert', true)
            ->count();
        $activeRules = DB::table('iot_rules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('is_active', true)
            ->count();

        return response()->json([
            'data' => $rows,
            'kpis' => [
                'total_devices' => $rows->count(),
                'online' => $online,
                'offline' => $rows->count() - $online,
                'active_alerts' => $alerts,
                'active_rules' => $activeRules,
            ],
        ]);
    }

    public function storeDevice(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'device_code' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:160'],
            'sensor_type' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'in:ONLINE,OFFLINE,MAINTENANCE'],
        ]);

        $id = DB::table('iot_devices')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'device_code' => strtoupper(trim($data['device_code'])),
            'name' => $data['name'],
            'sensor_type' => strtoupper($data['sensor_type'] ?? 'TEMPERATURE'),
            'status' => $data['status'] ?? 'ONLINE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('iot_devices')->find($id)], 201);
    }

    public function updateDeviceStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'status' => ['required', 'in:ONLINE,OFFLINE,MAINTENANCE'],
        ]);

        $updated = DB::table('iot_devices')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->update([
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Device not found.'], 404);
        }

        return response()->json(['data' => DB::table('iot_devices')->find($id)]);
    }

    public function readings(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = DB::table('iot_readings as r')
            ->leftJoin('iot_devices as d', 'd.id', '=', 'r.device_id')
            ->where('r.tenant_id', $ctx->tenantId)
            ->where('r.company_id', $ctx->companyId)
            ->select([
                'r.id',
                'r.device_id',
                'd.device_code',
                'd.name as device_name',
                'r.metric_name',
                'r.reading_value',
                'r.unit',
                'r.is_alert',
                'r.created_at',
            ])
            ->orderByDesc('r.id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeReading(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'device_id' => ['required', 'integer'],
            'metric_name' => ['required', 'string', 'max:80'],
            'reading_value' => ['required', 'numeric'],
            'unit' => ['nullable', 'string', 'max:24'],
            'is_alert' => ['nullable', 'boolean'],
        ]);

        $device = DB::table('iot_devices')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $data['device_id'])
            ->first();

        if (! $device) {
            return response()->json(['message' => 'Device not found in current company.'], 404);
        }

        $isAlert = (bool) ($data['is_alert'] ?? false);
        $val = (float) $data['reading_value'];

        if (! $isAlert) {
            $rules = DB::table('iot_rules')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->where('sensor_type', $device->sensor_type)
                ->where('is_active', true)
                ->get();

            foreach ($rules as $rule) {
                $threshold = (float) $rule->threshold_value;
                if (($rule->operator === 'GT' && $val > $threshold) || ($rule->operator === 'LT' && $val < $threshold)) {
                    $isAlert = true;
                    break;
                }
            }
        }

        $id = DB::table('iot_readings')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'device_id' => $data['device_id'],
            'metric_name' => $data['metric_name'],
            'reading_value' => $val,
            'unit' => $data['unit'] ?? '°C',
            'is_alert' => $isAlert,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('iot_readings')->find($id)], 201);
    }

    public function resolveAlert(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $updated = DB::table('iot_readings')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->update(['is_alert' => false, 'updated_at' => now()]);

        if ($updated === 0) {
            return response()->json(['message' => 'Reading not found.'], 404);
        }

        return response()->json(['data' => DB::table('iot_readings')->find($id)]);
    }

    public function rules(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = DB::table('iot_rules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sensor_type' => ['required', 'string', 'max:60'],
            'operator' => ['required', 'in:GT,LT'],
            'threshold_value' => ['required', 'numeric'],
        ]);

        $id = DB::table('iot_rules')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'name' => $data['name'],
            'sensor_type' => strtoupper($data['sensor_type']),
            'operator' => $data['operator'],
            'threshold_value' => $data['threshold_value'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('iot_rules')->find($id)], 201);
    }

    public function toggleRule(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $rule = DB::table('iot_rules')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->first();

        if (! $rule) {
            return response()->json(['message' => 'Rule not found.'], 404);
        }

        DB::table('iot_rules')->where('id', $id)->update([
            'is_active' => ! ((bool) $rule->is_active),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('iot_rules')->find($id)]);
    }
}
