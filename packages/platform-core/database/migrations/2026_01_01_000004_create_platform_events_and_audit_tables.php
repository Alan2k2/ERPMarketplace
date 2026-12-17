<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('correlation_id', 64)->nullable();
            $table->string('type', 120);
            $table->string('schema_version', 16)->default('v1');
            $table->json('payload_json');
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'occurred_at'], 'outbox_status_occurred_idx');
            $table->index(['tenant_id', 'type'], 'outbox_tenant_type_idx');
        });

        Schema::create('inbox_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('consumer', 120);
            $table->uuid('event_id');
            $table->string('status', 32)->default('processed');
            $table->timestamp('processed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'consumer', 'event_id'], 'inbox_tenant_consumer_event_unique');
        });

        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('action', 120);
            $table->string('capability', 120)->nullable();
            $table->string('resource_type', 120)->nullable();
            $table->string('resource_id', 64)->nullable();
            $table->string('outcome', 24);
            $table->string('reason', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('correlation_id', 64)->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamp('occurred_at');

            $table->index(['tenant_id', 'occurred_at'], 'audit_tenant_occurred_idx');
            $table->index(['tenant_id', 'outcome'], 'audit_tenant_outcome_idx');
        });

        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_user_id');
            $table->string('action', 120);
            $table->string('idempotency_key', 128);
            $table->string('request_hash', 64);
            $table->unsignedSmallInteger('response_status');
            $table->json('response_body_json')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(
                ['tenant_id', 'actor_user_id', 'action', 'idempotency_key'],
                'idempotency_scope_key_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('inbox_receipts');
        Schema::dropIfExists('outbox_events');
    }
};
