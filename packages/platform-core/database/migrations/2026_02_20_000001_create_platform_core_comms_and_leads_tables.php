<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('core_lead_connectors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('provider', 40); // meta, justdial, indiamart, google_ads, tradeindia, linkedin, whatsapp, custom
            $table->string('display_name', 120);
            $table->string('api_key_or_token', 255)->nullable();
            $table->string('webhook_secret', 80);
            $table->boolean('auto_assign_crm')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('leads_captured')->default(0);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'provider']);
        });

        Schema::create('core_captured_leads', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('lead_code', 40);
            $table->string('provider', 40);
            $table->string('full_name', 140);
            $table->string('phone', 40)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('inquiry', 240);
            $table->string('status', 24)->default('new'); // new, contacted, qualified, converted
            $table->timestamps();
        });

        Schema::create('core_mail_configs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('driver', 32)->default('smtp'); // smtp, ses, sendgrid, postmark, m365, google
            $table->string('host', 160)->default('smtp.boltoni.com');
            $table->unsignedInteger('port')->default(587);
            $table->string('from_name', 120)->default('Boltoni ERP');
            $table->string('from_email', 160)->default('noreply@boltoni.com');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id']);
        });

        Schema::create('core_mail_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('recipient', 180);
            $table->string('subject', 200);
            $table->text('body');
            $table->string('driver', 32)->default('smtp');
            $table->string('status', 24)->default('sent');
            $table->timestamps();
        });

        Schema::create('core_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('channel', 64)->default('#general');
            $table->string('sender_name', 120);
            $table->string('recipient_name', 120)->nullable();
            $table->text('body');
            $table->string('priority', 20)->default('normal'); // normal, urgent
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();
        });

        Schema::create('core_notification_prefs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('event_category', 64);
            $table->boolean('in_app_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('whatsapp_enabled')->default(false);
            $table->boolean('webhook_enabled')->default(false);
            $table->string('digest_mode', 24)->default('instant'); // instant, hourly, daily
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'event_category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('core_notification_prefs');
        Schema::dropIfExists('core_messages');
        Schema::dropIfExists('core_mail_logs');
        Schema::dropIfExists('core_mail_configs');
        Schema::dropIfExists('core_captured_leads');
        Schema::dropIfExists('core_lead_connectors');
    }
};
