<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_employees', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('employee_code', 40);
            $table->string('full_name', 150);
            $table->string('email', 180)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('designation', 100)->nullable();
            $table->decimal('base_monthly_salary', 18, 4)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->date('hired_at')->nullable();
            $table->string('status', 32)->default('active'); // active, exited
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'employee_code'], 'hr_employees_scope_code_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'hr_employees_scope_id_idx');
        });

        Schema::create('hr_attendance', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->date('work_date');
            $table->string('status', 24)->default('present'); // present, absent, half_day, remote
            $table->decimal('hours_worked', 5, 2)->default(8.00);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'employee_id', 'work_date'], 'hr_attendance_emp_date_unique');
            $table->index(['tenant_id', 'company_id', 'work_date'], 'hr_attendance_scope_date_idx');
            $table->foreign('employee_id', 'hr_attendance_employee_fk')
                ->references('id')
                ->on('hr_employees')
                ->cascadeOnDelete();
        });

        Schema::create('hr_leaves', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('leave_type', 40); // annual, sick, unpaid
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 5, 2);
            $table->string('reason', 255)->nullable();
            $table->string('status', 24)->default('pending'); // pending, approved, rejected
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'id'], 'hr_leaves_scope_id_idx');
            $table->index(['tenant_id', 'company_id', 'status'], 'hr_leaves_scope_status_idx');
            $table->foreign('employee_id', 'hr_leaves_employee_fk')
                ->references('id')
                ->on('hr_employees')
                ->cascadeOnDelete();
        });

        Schema::create('hr_payroll_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->string('period_label', 32); // e.g. 2026-12
            $table->string('currency', 3)->default('USD');
            $table->decimal('total_gross', 18, 4)->default(0);
            $table->decimal('total_deductions', 18, 4)->default(0);
            $table->decimal('total_net', 18, 4)->default(0);
            $table->string('status', 24)->default('draft'); // draft, approved
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'period_label'], 'hr_payroll_scope_period_unique');
            $table->index(['tenant_id', 'company_id', 'id'], 'hr_payroll_scope_id_idx');
        });

        Schema::create('hr_payroll_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('payroll_run_id');
            $table->unsignedBigInteger('employee_id');
            $table->decimal('gross_pay', 18, 4);
            $table->decimal('deductions', 18, 4)->default(0);
            $table->decimal('net_pay', 18, 4);
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'payroll_run_id'], 'hr_payroll_lines_scope_run_idx');
            $table->foreign('payroll_run_id', 'hr_payroll_lines_run_fk')
                ->references('id')
                ->on('hr_payroll_runs')
                ->cascadeOnDelete();
            $table->foreign('employee_id', 'hr_payroll_lines_emp_fk')
                ->references('id')
                ->on('hr_employees')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payroll_lines');
        Schema::dropIfExists('hr_payroll_runs');
        Schema::dropIfExists('hr_leaves');
        Schema::dropIfExists('hr_attendance');
        Schema::dropIfExists('hr_employees');
    }
};
