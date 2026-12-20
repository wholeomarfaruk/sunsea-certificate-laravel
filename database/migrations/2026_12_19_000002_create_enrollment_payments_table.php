<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enrollment fees and the payments collected against them.
 *
 * Payable = fee − discount; due = payable − sum of (non-deleted) payments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->decimal('fee', 12, 2)->default(0)->after('end_date');
            $table->decimal('discount', 12, 2)->default(0)->after('fee');
        });

        Schema::create('enrollment_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 30)->nullable()->unique(); // MR-000001, set from the id after insert
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();

            $table->decimal('amount', 12, 2);
            $table->date('paid_on')->index();
            $table->string('method', 20)->default('cash')->index();
            $table->string('reference', 100)->nullable(); // transaction / cheque number
            $table->string('note', 255)->nullable();

            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_payments');

        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->dropColumn(['fee', 'discount']);
        });
    }
};
