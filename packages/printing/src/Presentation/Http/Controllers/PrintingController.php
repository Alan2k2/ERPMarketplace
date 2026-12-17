<?php

declare(strict_types=1);

namespace Nubicus\Printing\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Nubicus\PlatformCore\Infrastructure\Security\TenantContextHolder;

final class PrintingController
{
    public function __construct(private readonly TenantContextHolder $holder) {}

    public function overview(): JsonResponse
    {
        $ctx = $this->holder->get();
        $estimates = DB::table('prt_estimates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $jobs = DB::table('prt_jobs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $proofs = DB::table('prt_proofs as p')
            ->leftJoin('prt_jobs as j', 'j.id', '=', 'p.job_id')
            ->where('p.tenant_id', $ctx->tenantId)->where('p.company_id', $ctx->companyId)
            ->select(['p.*', 'j.job_number', 'j.job_title', 'j.customer_name'])
            ->orderByDesc('p.id')->get();
        $substrates = DB::table('prt_substrates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $presses = DB::table('prt_presses')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $dies = DB::table('prt_dies_plates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->orderByDesc('id')->get();
        $colorChecks = DB::table('prt_color_checks as c')
            ->leftJoin('prt_jobs as j', 'j.id', '=', 'c.job_id')
            ->where('c.tenant_id', $ctx->tenantId)->where('c.company_id', $ctx->companyId)
            ->select(['c.*', 'j.job_number', 'j.job_title'])
            ->orderByDesc('c.id')->limit(60)->get();

        $lowStock = $substrates->filter(fn ($s) => (float) $s->stock_qty <= (float) $s->reorder_level)->count();

        return response()->json([
            'estimates' => $estimates,
            'jobs' => $jobs,
            'proofs' => $proofs,
            'substrates' => $substrates,
            'presses' => $presses,
            'dies_plates' => $dies,
            'color_checks' => $colorChecks,
            'kpis' => [
                'active_jobs' => $jobs->where('stage', '!=', 'dispatched')->count(),
                'pending_proofs' => $proofs->where('status', 'pending_proof')->count(),
                'quoted_pipeline' => (float) $estimates->where('status', 'quoted')->sum('quoted_price'),
                'low_stock_substrates' => $lowStock,
                'running_presses' => $presses->where('status', 'running')->count(),
                'color_pass_rate' => $colorChecks->count() > 0 ? round(($colorChecks->where('result', 'pass')->count() / $colorChecks->count()) * 100, 1) : 100.0,
            ],
        ]);
    }

    public function storeEstimate(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'job_title' => ['required', 'string', 'max:180'],
            'print_method' => ['sometimes', Rule::in(['offset', 'digital', 'flexo', 'wide_format', 'screen'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'substrate_spec' => ['nullable', 'string', 'max:120'],
            'color_spec' => ['nullable', 'string', 'max:40'],
            'finishing' => ['nullable', 'string', 'max:100'],
            'setup_plate_cost' => ['required', 'numeric', 'min:0'],
            'unit_run_cost' => ['required', 'numeric', 'min:0'],
            'margin_pct' => ['sometimes', 'numeric', 'min:0', 'max:200'],
        ]);
        $baseCost = (float) $v['setup_plate_cost'] + ((int) $v['quantity'] * (float) $v['unit_run_cost']);
        $margin = (float) ($v['margin_pct'] ?? 25.0);
        $quoted = round($baseCost * (1 + $margin / 100), 4);

        $count = DB::table('prt_estimates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('prt_estimates')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'quote_number' => sprintf('PRQ-%05d', $count + 1),
            'customer_name' => $v['customer_name'],
            'job_title' => $v['job_title'],
            'print_method' => $v['print_method'] ?? 'offset',
            'quantity' => (int) $v['quantity'],
            'substrate_spec' => $v['substrate_spec'] ?? '300 GSM Art Card',
            'color_spec' => $v['color_spec'] ?? '4+4 CMYK',
            'finishing' => $v['finishing'] ?? 'Matte Lamination',
            'setup_plate_cost' => number_format((float) $v['setup_plate_cost'], 4, '.', ''),
            'unit_run_cost' => number_format((float) $v['unit_run_cost'], 4, '.', ''),
            'margin_pct' => number_format($margin, 2, '.', ''),
            'quoted_price' => number_format($quoted, 4, '.', ''),
            'status' => 'quoted',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('prt_estimates')->find($id)], 201);
    }

    public function convertEstimateToJob(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $est = DB::table('prt_estimates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $est) {
            return response()->json(['message' => 'Estimate not found.'], 404);
        }

        $jobCount = DB::table('prt_jobs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $machine = $est->print_method === 'digital' ? 'HP Indigo 12000 Digital' : ($est->print_method === 'wide_format' ? 'Roland UV Flatbed' : 'Heidelberg Speedmaster 6C');
        $jobId = DB::table('prt_jobs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'job_number' => sprintf('PJT-%05d', $jobCount + 1),
            'customer_name' => $est->customer_name,
            'job_title' => $est->job_title,
            'press_machine' => $machine,
            'quantity' => (int) $est->quantity,
            'waste_sheets' => 0,
            'color_spec' => $est->color_spec,
            'finishing' => $est->finishing,
            'stage' => 'prepress',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        // Auto-create initial pre-press proof record
        DB::table('prt_proofs')->insert([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'job_id' => $jobId, 'artwork_version' => 'v1.0', 'color_profile' => 'CMYK Coated FOGRA39',
            'bleed_verified' => true, 'status' => 'pending_proof',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        DB::table('prt_estimates')->where('id', $id)->update(['status' => 'converted', 'updated_at' => now('UTC')]);

        return response()->json(['job' => DB::table('prt_jobs')->find($jobId)], 201);
    }

    public function storeJob(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'job_title' => ['required', 'string', 'max:180'],
            'press_machine' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1'],
            'color_spec' => ['nullable', 'string', 'max:40'],
            'finishing' => ['nullable', 'string', 'max:100'],
        ]);
        $count = DB::table('prt_jobs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('prt_jobs')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'job_number' => sprintf('PJT-%05d', $count + 1),
            'customer_name' => $v['customer_name'],
            'job_title' => $v['job_title'],
            'press_machine' => $v['press_machine'] ?? 'Heidelberg Speedmaster 6C',
            'quantity' => (int) $v['quantity'],
            'waste_sheets' => 0,
            'color_spec' => $v['color_spec'] ?? '4+4 CMYK',
            'finishing' => $v['finishing'] ?? 'Matte Lamination',
            'stage' => 'prepress',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('prt_jobs')->find($id)], 201);
    }

    public function advanceJobStage(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'stage' => ['required', Rule::in(['prepress', 'plate_ready', 'printing', 'finishing', 'qc_passed', 'dispatched'])],
            'waste_sheets' => ['sometimes', 'integer', 'min:0'],
        ]);
        $update = ['stage' => $v['stage'], 'updated_at' => now('UTC')];
        if (isset($v['waste_sheets'])) {
            $update['waste_sheets'] = (int) $v['waste_sheets'];
        }
        DB::table('prt_jobs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->update($update);

        return response()->json(['data' => DB::table('prt_jobs')->find($id)]);
    }

    public function updateProofStatus(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['status' => ['required', Rule::in(['pending_proof', 'revision_requested', 'approved_for_press'])]]);
        DB::table('prt_proofs')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)
            ->update(['status' => $v['status'], 'updated_at' => now('UTC')]);

        return response()->json(['status' => $v['status']]);
    }

    public function storeSubstrate(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['sometimes', Rule::in(['paper', 'ink', 'plate', 'vinyl', 'foil'])],
            'gsm' => ['sometimes', 'integer', 'min:0'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['sometimes', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:24'],
        ]);
        $count = DB::table('prt_substrates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('prt_substrates')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'sku_code' => sprintf('SUBS-%04d', $count + 1),
            'name' => $v['name'],
            'category' => $v['category'] ?? 'paper',
            'gsm' => (int) ($v['gsm'] ?? 300),
            'stock_qty' => number_format((float) $v['stock_qty'], 2, '.', ''),
            'reorder_level' => number_format((float) ($v['reorder_level'] ?? 500), 2, '.', ''),
            'unit' => $v['unit'] ?? 'sheets',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('prt_substrates')->find($id)], 201);
    }

    public function consumeSubstrate(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['qty' => ['required', 'numeric', 'min:0.1']]);
        $sub = DB::table('prt_substrates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $sub) {
            return response()->json(['message' => 'Substrate not found.'], 404);
        }
        $nextQty = max(0.0, (float) $sub->stock_qty - (float) $v['qty']);
        DB::table('prt_substrates')->where('id', $id)->update(['stock_qty' => number_format($nextQty, 2, '.', ''), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('prt_substrates')->find($id)]);
    }

    public function restockSubstrate(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate(['qty' => ['required', 'numeric', 'min:0.1']]);
        $sub = DB::table('prt_substrates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $sub) {
            return response()->json(['message' => 'Substrate not found.'], 404);
        }
        $nextQty = (float) $sub->stock_qty + (float) $v['qty'];
        DB::table('prt_substrates')->where('id', $id)->update(['stock_qty' => number_format($nextQty, 2, '.', ''), 'updated_at' => now('UTC')]);

        return response()->json(['data' => DB::table('prt_substrates')->find($id)]);
    }

    public function storePress(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'technology' => ['sometimes', Rule::in(['offset', 'digital', 'flexo', 'wide_format', 'finishing'])],
            'max_sph' => ['sometimes', 'integer', 'min:100'],
        ]);
        $count = DB::table('prt_presses')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('prt_presses')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'press_code' => sprintf('PRS-%03d', $count + 1),
            'name' => $v['name'],
            'technology' => $v['technology'] ?? 'offset',
            'max_sph' => (int) ($v['max_sph'] ?? 15000),
            'impressions_counter' => 0,
            'status' => 'idle',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('prt_presses')->find($id)], 201);
    }

    public function updatePress(Request $request, int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'status' => ['sometimes', Rule::in(['running', 'idle', 'maintenance'])],
            'add_impressions' => ['sometimes', 'integer', 'min:0'],
        ]);
        $press = DB::table('prt_presses')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $press) {
            return response()->json(['message' => 'Press not found.'], 404);
        }
        $upd = ['updated_at' => now('UTC')];
        if (isset($v['status'])) {
            $upd['status'] = $v['status'];
        }
        if (isset($v['add_impressions'])) {
            $upd['impressions_counter'] = (int) $press->impressions_counter + (int) $v['add_impressions'];
        }
        DB::table('prt_presses')->where('id', $id)->update($upd);

        return response()->json(['data' => DB::table('prt_presses')->find($id)]);
    }

    public function storeDiePlate(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'tool_type' => ['sometimes', Rule::in(['die_cut', 'ctp_plate', 'flexo_cylinder', 'emboss_block'])],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'shelf_location' => ['nullable', 'string', 'max:80'],
        ]);
        $count = DB::table('prt_dies_plates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->count();
        $id = DB::table('prt_dies_plates')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'tool_code' => sprintf('DIE-%04d', $count + 1),
            'name' => $v['name'],
            'tool_type' => $v['tool_type'] ?? 'die_cut',
            'customer_name' => $v['customer_name'] ?? null,
            'shelf_location' => $v['shelf_location'] ?? 'Rack A-01',
            'usage_count' => 0,
            'status' => 'available',
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('prt_dies_plates')->find($id)], 201);
    }

    public function toggleDieMount(int $id): JsonResponse
    {
        $ctx = $this->holder->get();
        $die = DB::table('prt_dies_plates')->where('tenant_id', $ctx->tenantId)->where('company_id', $ctx->companyId)->where('id', $id)->first();
        if (! $die) {
            return response()->json(['message' => 'Die/Plate not found.'], 404);
        }
        $mounting = $die->status !== 'on_press';
        DB::table('prt_dies_plates')->where('id', $id)->update([
            'status' => $mounting ? 'on_press' : 'available',
            'usage_count' => $mounting ? ((int) $die->usage_count + 1) : (int) $die->usage_count,
            'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('prt_dies_plates')->find($id)]);
    }

    public function storeColorCheck(Request $request): JsonResponse
    {
        $ctx = $this->holder->get();
        $v = $request->validate([
            'job_id' => ['required', 'integer'],
            'target_pantone' => ['required', 'string', 'max:80'],
            'delta_e_value' => ['required', 'numeric', 'min:0', 'max:100'],
            'inspector_name' => ['required', 'string', 'max:120'],
        ]);
        $deltaE = (float) $v['delta_e_value'];
        $result = $deltaE <= 2.0 ? 'pass' : 'fail';
        $id = DB::table('prt_color_checks')->insertGetId([
            'tenant_id' => $ctx->tenantId, 'company_id' => $ctx->companyId,
            'job_id' => $v['job_id'],
            'target_pantone' => $v['target_pantone'],
            'delta_e_value' => number_format($deltaE, 2, '.', ''),
            'inspector_name' => $v['inspector_name'],
            'result' => $result,
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);

        return response()->json(['data' => DB::table('prt_color_checks')->find($id)], 201);
    }
}
