<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_payments', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('paid_by')->nullable();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('service_total', 14, 2);
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('amount', 14, 2);
            $table->timestamp('paid_at');
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('paid_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(
                ['user_id', 'period_start', 'period_end'],
                'payroll_user_period_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payments');
    }
};
