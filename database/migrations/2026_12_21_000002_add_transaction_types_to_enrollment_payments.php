<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns enrollment_payments into one list of typed transactions (see
 * App\Enums\Payment\TransactionType): fees, discounts, receipts, due
 * closings and refunds. Every entry gets one transaction number, TRX-000001.
 *
 * The enrollment's fee and discount columns move into Course Fee and
 * Discount transactions, then the columns are dropped, so the balance is
 * kept in one place only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_payments', function (Blueprint $table) {
            $table->string('type', 30)->default('receipt')->after('receipt_no')->index();
            $table->string('flow', 10)->default('in')->after('type')->index();
            // Fees, discounts and refund requests move no money: no method.
            $table->string('method', 20)->nullable()->default(null)->change();
        });

        Schema::table('enrollment_payments', function (Blueprint $table) {
            $table->renameColumn('receipt_no', 'trx_no');
        });

        DB::table('enrollment_payments')->whereNotNull('trx_no')
            ->update(['trx_no' => DB::raw("REPLACE(trx_no, 'MR-', 'TRX-')")]);

        // Enrollment fee / discount → Course Fee / Discount transactions.
        DB::table('student_enrollments')
            ->where(fn ($q) => $q->where('fee', '>', 0)->orWhere('discount', '>', 0))
            ->orderBy('id')
            ->each(function ($enrollment) {
                $date = substr((string) ($enrollment->created_at ?? now()), 0, 10);
                foreach (['course_fee' => $enrollment->fee, 'discount' => $enrollment->discount] as $type => $amount) {
                    if ((float) $amount <= 0) {
                        continue;
                    }
                    $id = DB::table('enrollment_payments')->insertGetId([
                        'student_enrollment_id' => $enrollment->id,
                        'type' => $type,
                        'flow' => 'none',
                        'amount' => $amount,
                        'paid_on' => $date,
                        'method' => null,
                        'note' => 'Moved from the enrollment',
                        'created_by' => $enrollment->created_by ?? null,
                        'received_by' => $enrollment->created_by ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('enrollment_payments')->where('id', $id)
                        ->update(['trx_no' => 'TRX-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT)]);
                }
            });

        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->dropColumn(['fee', 'discount']);
        });
    }

    public function down(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->decimal('fee', 12, 2)->default(0)->after('end_date');
            $table->decimal('discount', 12, 2)->default(0)->after('fee');
        });

        $fees = "'course_fee','admission_fee','exam_fee','reexam_fee','certificate_fee','reissue_fee','late_fee','other_fee'";
        DB::table('student_enrollments')->update([
            'fee' => DB::raw("(SELECT COALESCE(SUM(amount), 0) FROM enrollment_payments WHERE student_enrollment_id = student_enrollments.id AND deleted_at IS NULL AND type IN ({$fees}))"),
            'discount' => DB::raw("(SELECT COALESCE(SUM(amount), 0) FROM enrollment_payments WHERE student_enrollment_id = student_enrollments.id AND deleted_at IS NULL AND type = 'discount')"),
        ]);

        // Only receipts existed before.
        DB::table('enrollment_payments')->where('type', '!=', 'receipt')->delete();
        DB::table('enrollment_payments')->whereNull('method')->update(['method' => 'cash']);
        DB::table('enrollment_payments')->whereNotNull('trx_no')
            ->update(['trx_no' => DB::raw("REPLACE(trx_no, 'TRX-', 'MR-')")]);

        Schema::table('enrollment_payments', function (Blueprint $table) {
            $table->renameColumn('trx_no', 'receipt_no');
        });

        Schema::table('enrollment_payments', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropIndex(['flow']);
            $table->dropColumn(['type', 'flow']);
            $table->string('method', 20)->default('cash')->nullable(false)->change();
        });
    }
};
