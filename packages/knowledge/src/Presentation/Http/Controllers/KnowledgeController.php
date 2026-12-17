<?php

declare(strict_types=1);

namespace Nubicus\Knowledge\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class KnowledgeController
{
    public function __construct(private readonly TenantContextHolder $holder)
    {
    }

    public function articles(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = DB::table('kb_articles')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('id')
            ->get();

        $ackCounts = DB::table('kb_acknowledgements')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->selectRaw('article_id, COUNT(*) as cnt')
            ->groupBy('article_id')
            ->pluck('cnt', 'article_id');

        $enriched = $rows->map(function ($r) use ($ackCounts) {
            $r->ack_count = (int) ($ackCounts[$r->id] ?? 0);

            return $r;
        });

        $published = $rows->where('status', 'PUBLISHED')->count();

        return response()->json([
            'data' => $enriched,
            'kpis' => [
                'total_articles' => $rows->count(),
                'published' => $published,
                'drafts' => $rows->count() - $published,
                'total_acks' => (int) $ackCounts->sum(),
            ],
        ]);
    }

    public function storeArticle(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:80'],
            'version' => ['nullable', 'string', 'max:20'],
            'body' => ['required', 'string'],
            'status' => ['nullable', 'in:DRAFT,PUBLISHED,ARCHIVED'],
        ]);

        $id = DB::table('kb_articles')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'title' => $data['title'],
            'category' => $data['category'] ?? 'SOP',
            'version' => $data['version'] ?? 'v1.0',
            'body' => $data['body'],
            'status' => $data['status'] ?? 'DRAFT',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('kb_articles')->find($id)], 201);
    }

    public function publishArticle(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $article = DB::table('kb_articles')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->first();

        if (! $article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $nextStatus = $article->status === 'PUBLISHED' ? 'ARCHIVED' : 'PUBLISHED';

        DB::table('kb_articles')->where('id', $id)->update([
            'status' => $nextStatus,
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('kb_articles')->find($id)]);
    }

    public function bumpVersion(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $article = DB::table('kb_articles')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->first();

        if (! $article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $num = (float) ltrim((string) $article->version, 'vV');
        $nextVersion = 'v'.number_format($num + 0.1, 1);

        DB::table('kb_articles')->where('id', $id)->update([
            'version' => $nextVersion,
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('kb_articles')->find($id)]);
    }

    public function acknowledgeArticle(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $article = DB::table('kb_articles')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->first();

        if (! $article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        DB::table('kb_acknowledgements')->insert([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'article_id' => $id,
            'user_name' => $request->user()?->name ?? 'Workspace Member',
            'acknowledged_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $count = DB::table('kb_acknowledgements')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('article_id', $id)
            ->count();

        return response()->json(['acknowledged' => true, 'ack_count' => $count], 201);
    }

    public function posts(): JsonResponse
    {
        $ctx = $this->holder->get();
        $rows = DB::table('kb_posts')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->orderByDesc('is_pinned')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storePost(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'author' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string'],
        ]);

        $id = DB::table('kb_posts')->insertGetId([
            'tenant_id' => $ctx->tenantId,
            'company_id' => $ctx->companyId,
            'title' => $data['title'],
            'author' => $data['author'] ?? ($request->user()?->name ?? 'Workspace Member'),
            'message' => $data['message'],
            'is_pinned' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('kb_posts')->find($id)], 201);
    }

    public function togglePinPost(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $post = DB::table('kb_posts')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->first();

        if (! $post) {
            return response()->json(['message' => 'Post not found.'], 404);
        }

        DB::table('kb_posts')->where('id', $id)->update([
            'is_pinned' => ! ((bool) $post->is_pinned),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('kb_posts')->find($id)]);
    }

    public function deletePost(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $deleted = DB::table('kb_posts')
            ->where('tenant_id', $ctx->tenantId)
            ->where('company_id', $ctx->companyId)
            ->where('id', $id)
            ->delete();

        if ($deleted === 0) {
            return response()->json(['message' => 'Post not found.'], 404);
        }

        return response()->json(['deleted' => true]);
    }
}
