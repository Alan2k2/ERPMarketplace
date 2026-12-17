<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('edu_exams', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('exam_code', 40);
            $table->unsignedBigInteger('student_id')->index();
            $table->string('course_code', 40);
            $table->unsignedInteger('score')->default(0);
            $table->string('grade', 8)->default('A');
            $table->string('status', 24)->default('passed');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'exam_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edu_exams');
    }
};
