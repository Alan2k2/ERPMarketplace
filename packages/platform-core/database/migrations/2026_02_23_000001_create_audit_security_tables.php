<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_alert_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('rule_name', 140);
            $table->string('action_pattern', 120);
            $table->string('outcome_match', 24)->default('denied'); // denied, allowed, any
            $table->string('severity', 24)->default('high'); // medium, high, critical
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits_count')->default(0);
            $table->timestamps();
        });

        Schema::create('audit_exports', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('exported_by', 120);
            $table->string('format', 24)->default('csv'); // csv, signed_json
            $table->unsignedInteger('record_count')->default(0);
            $table->string('sha256_checksum', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_exports');
        Schema::dropIfExists('audit_alert_rules');
    }
};
