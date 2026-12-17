<?php

declare(strict_types=1);

namespace Nubicus\Dms\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class DmsController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function index(): JsonResponse
    {
        $ctx = $this->holder->get();

        return response()->json([
            'data' => DB::table('dms_documents')
                ->where('tenant_id', $ctx->tenantId)
                ->where('company_id', $ctx->companyId)
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'folder' => ['sometimes', 'string', 'max:80'],
            'classification' => ['sometimes', Rule::in(['public', 'internal', 'confidential', 'restricted'])],
            'version' => ['sometimes', 'string', 'max:16'],
        ]);

        $count = DB::table('dms_documents')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('dms_documents')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'doc_code' => sprintf('DOC-%05d', $count + 1),
            'title' => $v['title'], 'folder' => $v['folder'] ?? 'General',
            'classification' => $v['classification'] ?? 'internal',
            'version' => $v['version'] ?? 'v1.0',
            'signature_status' => 'pending_sign',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('dms_documents')->find($id)], 201);
    }

    public function sign(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        DB::table('dms_documents')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['signature_status' => 'signed', 'updated_at' => now('UTC')]);

        return response()->json(['status' => 'signed']);
    }

    public function bumpVersion(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $doc = DB::table('dms_documents')
            ->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->first();

        if ($doc === null) {
            return response()->json(['error' => 'not_found'], 404);
        }

        $major = (int) preg_replace('/[^0-9]/', '', explode('.', (string) $doc->version)[0]);
        $nextVer = 'v'.($major + 1).'.0';

        DB::table('dms_documents')->where('id', $id)->update([
            'version' => $nextVer,
            'signature_status' => 'pending_sign',
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('dms_documents')->find($id)]);
    }
}
