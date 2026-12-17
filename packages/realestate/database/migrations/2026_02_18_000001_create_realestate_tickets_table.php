<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('re_tickets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('ticket_no', 40);
            $table->unsignedBigInteger('unit_id')->index();
            $table->string('category', 40)->default('general');
            $table->string('issue', 200);
            $table->string('priority', 24)->default('medium');
            $table->string('status', 24)->default('open');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'ticket_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('re_tickets');
    }
};
