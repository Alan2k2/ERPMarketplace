<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dms_documents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('doc_code', 48);
            $table->string('title', 180);
            $table->string('folder', 80)->default('General');
            $table->string('classification', 32)->default('internal'); // public, internal, confidential, restricted
            $table->string('version', 16)->default('v1.0');
            $table->string('signature_status', 24)->default('unsigned'); // unsigned, pending_sign, signed
            $table->timestamps();
            $table->index(['tenant_id', 'company_id'], 'dms_doc_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dms_documents');
    }
};
