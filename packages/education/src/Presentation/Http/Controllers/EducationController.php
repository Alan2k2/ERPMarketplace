<?php

declare(strict_types=1);

namespace Nubicus\Education\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class EducationController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $students = DB::table('edu_students')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $courses = DB::table('edu_courses')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $fees = DB::table('edu_fees as f')
            ->leftJoin('edu_students as s', 's.id', '=', 'f.student_id')
            ->where('f.tenant_id', $ctx->tenantId)->where('f.company_id', $ctx->companyId)
            ->select(['f.*', 's.student_code', 's.full_name as student_name'])
            ->orderByDesc('f.id')->get();
        $exams = Schema::hasTable('edu_exams')
            ? DB::table('edu_exams as e')
                ->leftJoin('edu_students as s', 's.id', '=', 'e.student_id')
                ->where('e.tenant_id', $ctx->tenantId)->where('e.company_id', $ctx->companyId)
                ->select(['e.*', 's.student_code', 's.full_name as student_name'])
                ->orderByDesc('e.id')->get()
            : collect();

        return response()->json([
            'students' => $students,
            'courses' => $courses,
            'fees' => $fees,
            'exams' => $exams,
            'kpis' => [
                'enrolled_students' => $students->where('status', 'enrolled')->count(),
                'active_courses' => $courses->count(),
                'fees_collected' => (float) $fees->where('status', 'paid')->sum('amount'),
                'fees_due' => (float) $fees->where('status', 'due')->sum('amount'),
                'exams_graded' => $exams->count(),
            ],
        ]);
    }

    public function storeStudent(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'program' => ['nullable', 'string', 'max:120'],
            'semester' => ['sometimes', 'integer', 'min:1', 'max:12'],
        ]);
        $count = DB::table('edu_students')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('edu_students')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'student_code' => sprintf('STU-%05d', $count + 1),
            'full_name' => $v['full_name'],
            'program' => $v['program'] ?? 'B.Tech Computer Science',
            'semester' => (int) ($v['semester'] ?? 1),
            'gpa' => '3.60',
            'status' => 'enrolled',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('edu_students')->find($id)], 201);
    }

    public function storeCourse(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'course_code' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:160'],
            'instructor' => ['required', 'string', 'max:120'],
            'credits' => ['sometimes', 'integer', 'min:1', 'max:8'],
        ]);
        $id = DB::table('edu_courses')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'course_code' => strtoupper(trim($v['course_code'])),
            'title' => $v['title'],
            'instructor' => $v['instructor'],
            'credits' => (int) ($v['credits'] ?? 3),
            'enrolled_count' => 0,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('edu_courses')->find($id)], 201);
    }

    public function enrollCourse(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('edu_courses')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->increment('enrolled_count');

        return response()->json(['data' => DB::table('edu_courses')->find($id)]);
    }

    public function storeFee(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'student_id' => ['required', 'integer'],
            'term' => ['nullable', 'string', 'max:60'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);
        $count = DB::table('edu_fees')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('edu_fees')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'invoice_no' => sprintf('FEE-%05d', $count + 1),
            'student_id' => $v['student_id'],
            'term' => $v['term'] ?? 'Fall 2026',
            'amount' => number_format((float) $v['amount'], 4, '.', ''),
            'status' => 'due',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('edu_fees')->find($id)], 201);
    }

    public function payFee(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('edu_fees')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => 'paid', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'paid']);
    }

    public function storeExam(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'student_id' => ['required', 'integer'],
            'course_code' => ['required', 'string', 'max:40'],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
        $score = (int) $v['score'];
        $grade = $score >= 90 ? 'A+' : ($score >= 80 ? 'A' : ($score >= 70 ? 'B' : ($score >= 60 ? 'C' : ($score >= 50 ? 'D' : 'F'))));
        $count = DB::table('edu_exams')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('edu_exams')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'exam_code' => sprintf('EXM-%05d', $count + 1),
            'student_id' => $v['student_id'],
            'course_code' => strtoupper(trim($v['course_code'])),
            'score' => $score,
            'grade' => $grade,
            'status' => $score >= 50 ? 'passed' : 'failed',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('edu_exams')->find($id)], 201);
    }
}
