<?php

namespace App\Services;

use App\Enums\Payment\Method;
use App\Models\EnrollmentPayment;
use App\Models\StudentEnrollment;
use App\Support\Money;
use App\Support\Payments;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Collect and void enrollment payments. */
class PaymentService
{
    /**
     * Record a payment. The enrollment row is locked so two collectors cannot
     * both take the last due amount.
     *
     * @param  array{amount: float|string, paid_on: string, method: string, reference?: ?string, note?: ?string}  $data
     *
     * @throws ValidationException when the amount is more than the due
     */
    public function collect(StudentEnrollment $enrollment, array $data): EnrollmentPayment
    {
        if (! Payments::enabled()) {
            throw ValidationException::withMessages(['amount' => 'The payment system is turned off.']);
        }

        return DB::transaction(function () use ($enrollment, $data) {
            $locked = StudentEnrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $due = $locked->due();

            if ($locked->payable() <= 0) {
                throw ValidationException::withMessages(['amount' => 'Set the course fee for this enrollment first.']);
            }
            if (Money::cents($data['amount']) > Money::cents($due)) {
                throw ValidationException::withMessages(['amount' => 'The due is only '.Money::format($due).'.']);
            }

            return $locked->payments()->create([
                'amount' => round((float) $data['amount'], 2),
                'paid_on' => $data['paid_on'],
                'method' => Method::from($data['method']),
                'reference' => filled($data['reference'] ?? null) ? trim($data['reference']) : null,
                'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
            ]);
        });
    }

    /**
     * Set an enrollment's fee and discount. Fee minus discount cannot go below
     * what has been collected; the row is locked so a payment cannot slip in.
     *
     * @throws ValidationException
     */
    public function setFee(StudentEnrollment $enrollment, float $fee, float $discount): void
    {
        DB::transaction(function () use ($enrollment, $fee, $discount) {
            $locked = StudentEnrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $paid = $locked->paid();

            if (Money::cents($fee - $discount) < Money::cents($paid)) {
                throw ValidationException::withMessages(['fee' => 'Already collected '.Money::format($paid).'; fee minus discount cannot be less than that.']);
            }

            $locked->update(['fee' => round($fee, 2), 'discount' => round($discount, 2)]);
        });
    }

    /** Void a payment (soft delete, recorded in the activity log); the amount becomes due again. */
    public function void(EnrollmentPayment $payment): void
    {
        $payment->delete();
    }
}
