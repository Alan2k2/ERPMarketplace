<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('tenant_name', 150)->nullable();
            $table->string('sender_email', 180);
            $table->string('sender_name', 120)->nullable();
            $table->string('subject', 160)->default('Suspended Account Appeal');
            $table->text('message');
            $table->string('status', 24)->default('open'); // open, resolved
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'support_msg_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
    }
};
