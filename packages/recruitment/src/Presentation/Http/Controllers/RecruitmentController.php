<?php

declare(strict_types=1);

namespace Nubicus\Recruitment\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class RecruitmentController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'vacancies' => DB::table('rec_vacancies')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'applicants' => DB::table('rec_applicants')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
            'courses' => DB::table('rec_courses')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get(),
        ]);
    }

    public function storeVacancy(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'department' => ['required', 'string', 'max:100'],
            'openings' => ['sometimes', 'integer', 'min:1'],
        ]);

        $id = DB::table('rec_vacancies')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'title' => $v['title'], 'department' => $v['department'],
            'openings' => (int) ($v['openings'] ?? 1), 'status' => 'open',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('rec_vacancies')->find($id)], 201);
    }

    public function storeApplicant(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'candidate_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email'],
            'role_applied' => ['required', 'string', 'max:150'],
        ]);

        $id = DB::table('rec_applicants')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'candidate_name' => $v['candidate_name'], 'email' => $v['email'] ?? null,
            'role_applied' => $v['role_applied'], 'stage' => 'applied',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('rec_applicants')->find($id)], 201);
    }

    public function advanceApplicant(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['stage' => ['required', Rule::in(['applied', 'interview', 'offer', 'hired'])]]);

        DB::table('rec_applicants')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['stage' => $v['stage'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['stage']]);
    }

    public function storeCourse(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'duration_hours' => ['sometimes', 'integer', 'min:1'],
        ]);

        $id = DB::table('rec_courses')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'title' => $v['title'], 'category' => $v['category'],
            'duration_hours' => (int) ($v['duration_hours'] ?? 2), 'enrolled_count' => 1,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('rec_courses')->find($id)], 201);
    }

    public function enrollCourse(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('rec_courses')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->increment('enrolled_count');

        return response()->json(['data' => DB::table('rec_courses')->find($id)]);
    }
}
