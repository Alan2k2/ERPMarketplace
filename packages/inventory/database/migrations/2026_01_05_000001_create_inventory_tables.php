<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inv_bins', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('code', 40);
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'code'], 'inv_bins_scope_code_unique');
        });

        Schema::create('inv_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('sku', 64);
            $table->string('name', 160);
            $table->string('uom', 24)->default('EA');
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->decimal('reorder_level', 18, 4)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'sku'], 'inv_items_scope_sku_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'inv_items_scope_id_idx');
        });

        Schema::create('inv_stock_moves', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('bin_id');
            $table->string('move_type', 24); // receive, issue, adjust
            $table->decimal('quantity_delta', 18, 4);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->string('reference', 120)->nullable();
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'id'], 'inv_moves_scope_id_idx');
            $table->index(['tenant_id', 'company_id', 'item_id'], 'inv_moves_scope_item_idx');
            $table->foreign('item_id', 'inv_moves_item_fk')
                ->references('id')
                ->on('inv_items')
                ->restrictOnDelete();
            $table->foreign('bin_id', 'inv_moves_bin_fk')
                ->references('id')
                ->on('inv_bins')
                ->restrictOnDelete();
        });

        Schema::create('inv_purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('po_number', 64);
            $table->string('supplier_name', 150);
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('bin_id');
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('total_cost', 18, 4);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 24)->default('draft'); // draft, received
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'po_number'], 'inv_po_scope_number_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'inv_po_scope_id_idx');
            $table->foreign('item_id', 'inv_po_item_fk')
                ->references('id')
                ->on('inv_items')
                ->restrictOnDelete();
            $table->foreign('bin_id', 'inv_po_bin_fk')
                ->references('id')
                ->on('inv_bins')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inv_purchase_orders');
        Schema::dropIfExists('inv_stock_moves');
        Schema::dropIfExists('inv_items');
        Schema::dropIfExists('inv_bins');
    }
};
