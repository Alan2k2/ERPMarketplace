<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edu_students', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('student_code', 40);
            $table->string('full_name', 150);
            $table->string('program', 120)->default('B.Tech Computer Science');
            $table->unsignedTinyInteger('semester')->default(1);
            $table->decimal('gpa', 3, 2)->default(3.50);
            $table->string('status', 30)->default('enrolled');
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'student_code']);
        });

        Schema::create('edu_courses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('course_code', 40);
            $table->string('title', 160);
            $table->string('instructor', 120);
            $table->unsignedTinyInteger('credits')->default(3);
            $table->unsignedInteger('enrolled_count')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'course_code']);
        });

        Schema::create('edu_fees', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('invoice_no', 40);
            $table->unsignedBigInteger('student_id')->index();
            $table->string('term', 60)->default('Fall 2026');
            $table->decimal('amount', 14, 4)->default(0);
            $table->string('status', 30)->default('due'); // due, paid
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'invoice_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edu_fees');
        Schema::dropIfExists('edu_courses');
        Schema::dropIfExists('edu_students');
    }
};
