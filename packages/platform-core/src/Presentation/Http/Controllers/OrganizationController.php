<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Presentation\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Branch;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Company;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Permission;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\Role;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\RoleGrant;
use Nubicus\PlatformCore\Infrastructure\Persistence\Models\TenantUser;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class OrganizationController
{
    public function __construct(
        private readonly TenantContextHolder $holder,
    ) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        $companies = Company::query()
            ->where('tenant_id', $ctx->tenantId)
            ->orderBy('id')
            ->get();

        $branches = Branch::query()
            ->where('tenant_id', $ctx->tenantId)
            ->orderBy('id')
            ->get();

        $departments = DB::table('departments')
            ->where('tenant_id', $ctx->tenantId)
            ->orderBy('id')
            ->get();

        $roles = Role::query()
            ->where(function ($q) use ($ctx): void {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $ctx->tenantId);
            })
            ->withCount('permissions')
            ->orderBy('id')
            ->get();

        $members = DB::table('tenant_users as tu')
            ->join('users as u', 'u.id', '=', 'tu.user_id')
            ->where('tu.tenant_id', $ctx->tenantId)
            ->select(['u.id', 'u.name', 'u.email', 'tu.is_owner', 'tu.status', 'tu.created_at'])
            ->orderBy('tu.id')
            ->get();

        $numberSeries = Schema::hasTable('core_number_series')
            ? DB::table('core_number_series')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderBy('doc_type')->get()
            : collect();

        $fxRates = Schema::hasTable('core_fx_rates')
            ? DB::table('core_fx_rates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get()
            : collect();

        $fiscalPeriods = Schema::hasTable('core_fiscal_periods')
            ? DB::table('core_fiscal_periods')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('start_date')->get()
            : collect();

        return response()->json([
            'companies' => $companies,
            'branches' => $branches,
            'departments' => $departments,
            'roles' => $roles,
            'members' => $members,
            'number_series' => $numberSeries,
            'fx_rates' => $fxRates,
            'fiscal_periods' => $fiscalPeriods,
        ]);
    }

    public function inviteMember(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['nullable', 'integer'],
        ]);

        $user = User::query()->firstOrCreate(
            ['email' => $v['email']],
            ['name' => $v['name'], 'password' => Hash::make($v['password'])]
        );

        TenantUser::query()->updateOrCreate(
            ['tenant_id' => $ctx->tenantId, 'user_id' => $user->id],
            ['status' => 'active', 'is_owner' => false]
        );

        if (! empty($v['role_id'])) {
            RoleGrant::query()->firstOrCreate([
                'tenant_id' => $ctx->tenantId,
                'user_id' => $user->id,
                'role_id' => (int) $v['role_id'],
                'company_id' => $ctx->companyId,
            ]);
        }

        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]], 201);
    }

    public function storeCompany(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('companies', 'code')->where('tenant_id', $ctx->tenantId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'fiscal_year_start_month' => ['sometimes', 'integer', 'min:1', 'max:12'],
        ]);

        $company = Company::query()->create([
            'tenant_id' => $ctx->tenantId,
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'currency' => strtoupper($validated['currency'] ?? 'USD'),
            'fiscal_year_start_month' => (int) ($validated['fiscal_year_start_month'] ?? 1),
            'status' => 'active',
        ]);

        return response()->json(['data' => $company], 201);
    }

    public function storeBranch(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('branches', 'code')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $branch = Branch::query()->create([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'status' => 'active',
        ]);

        return response()->json(['data' => $branch], 201);
    }

    public function storeDepartment(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $validated = $request->validate([
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('departments', 'code')
                    ->where('tenant_id', $ctx->tenantId)
                    ->where('company_id', $ctx->companyId),
            ],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $id = DB::table('departments')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'status' => 'active',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('departments')->find($id)], 201);
    }

    public function storeRole(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:80'],
            'permission_keys' => ['sometimes', 'array'],
            'permission_keys.*' => ['string', 'max:120'],
        ]);

        $role = Role::query()->updateOrCreate(
            ['tenant_id' => $ctx->tenantId, 'slug' => strtolower($v['slug'])],
            ['name' => $v['name'], 'is_system' => false]
        );

        if (! empty($v['permission_keys'])) {
            $permIds = Permission::query()->whereIn('key', $v['permission_keys'])->pluck('id')->all();
            $role->permissions()->sync($permIds);
        }

        return response()->json(['data' => $role->loadCount('permissions')], 201);
    }

    public function apiKeys(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()
            ->select(['id', 'name', 'abilities', 'last_used_at', 'created_at'])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $tokens]);
    }

    public function createApiKey(Request $request): JsonResponse
    {
        $v = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $token = $request->user()->createToken($v['name']);

        return response()->json([
            'data' => [
                'id' => $token->accessToken->id,
                'name' => $v['name'],
                'plain_text_token' => $token->plainTextToken,
            ],
        ], 201);
    }

    public function revokeApiKey(Request $request, int $id): JsonResponse
    {
        $request->user()->tokens()->where('id', $id)->delete();

        return response()->json(['status' => 'revoked']);
    }

    public function storeNumberSeries(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'doc_type' => ['required', 'string', 'max:64'],
            'prefix' => ['required', 'string', 'max:24'],
            'next_number' => ['sometimes', 'integer', 'min:1'],
            'padding' => ['sometimes', 'integer', 'min:2', 'max:10'],
            'reset_cycle' => ['sometimes', Rule::in(['never', 'monthly', 'yearly'])],
        ]);
        $now = now('UTC');
        DB::table('core_number_series')->updateOrInsert(
            ['tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId, 'doc_type' => strtoupper(trim($v['doc_type']))],
            [
                'prefix' => strtoupper(trim($v['prefix'])),
                'next_number' => (int) ($v['next_number'] ?? 1),
                'padding' => (int) ($v['padding'] ?? 5),
                'reset_cycle' => $v['reset_cycle'] ?? 'yearly',
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        $row = DB::table('core_number_series')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)
            ->where('doc_type', strtoupper(trim($v['doc_type'])))->first();

        return response()->json(['data' => $row], 201);
    }

    public function storeFxRate(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'base_currency' => ['nullable', 'string', 'size:3'],
            'quote_currency' => ['required', 'string', 'size:3'],
            'rate' => ['required', 'numeric', 'min:0.000001'],
            'effective_date' => ['nullable', 'date'],
        ]);
        $id = DB::table('core_fx_rates')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'base_currency' => strtoupper($v['base_currency'] ?? 'USD'),
            'quote_currency' => strtoupper($v['quote_currency']),
            'rate' => number_format((float) $v['rate'], 6, '.', ''),
            'effective_date' => $v['effective_date'] ?? now('UTC')->format('Y-m-d'),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('core_fx_rates')->find($id)], 201);
    }

    public function storeFiscalPeriod(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'period_code' => ['required', 'string', 'max:32'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
        ]);
        $id = DB::table('core_fiscal_periods')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'period_code' => strtoupper(trim($v['period_code'])),
            'start_date' => $v['start_date'],
            'end_date' => $v['end_date'],
            'status' => 'open',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('core_fiscal_periods')->find($id)], 201);
    }

    public function toggleFiscalPeriod(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $row = DB::table('core_fiscal_periods')
            ->where('id', $id)->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->first();
        if (! $row) {
            return response()->json(['message' => 'Fiscal period not found.'], 404);
        }
        $next = $row->status === 'open' ? 'locked' : 'open';
        DB::table('core_fiscal_periods')->where('id', $id)->update(['status' => $next, 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('core_fiscal_periods')->find($id)]);
    }
}
