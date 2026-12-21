<?php

namespace App\Services;

use App\Enums\Payment\Method;
use App\Enums\Payment\TransactionType as T;
use App\Models\EnrollmentPayment;
use App\Models\StudentEnrollment;
use App\Support\Money;
use App\Support\Payments;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records and voids enrollment transactions (see TransactionType). Every
 * change locks the enrollment row, so two users cannot both take the last
 * due amount or refund the same money twice.
 *
 * Rules
 *   fees             not on a cancelled enrollment
 *   discount         not on a cancelled enrollment; at most the due
 *   receipt          a fee must be set; at most the due (also on a cancelled
 *                    enrollment whose due was kept)
 *   enrollment_cancelled  only on a cancelled enrollment with a due; always the whole due
 *   refund_request   only on a cancelled enrollment with no due; at most what
 *                    was collected minus refunds already asked
 *   refund           at most the refund still payable
 *   void             never leaves a balance below zero (see void())
 */
class PaymentService
{
    /**
     * @param  array{amount?: float|string, paid_on?: ?string, method?: ?string, reference?: ?string, note?: ?string}  $data
     *
     * @throws ValidationException
     */
    public function record(T $type, StudentEnrollment $enrollment, array $data): EnrollmentPayment
    {
        if (! Payments::enabled()) {
            $this->fail('The payment system is turned off.');
        }

        return DB::transaction(function () use ($type, $enrollment, $data) {
            $locked = StudentEnrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) ($data['amount'] ?? 0), 2);
            $due = $locked->due();

            if ($type === T::ENROLLMENT_CANCELLED) {
                $amount = $due; // always closes the whole due
            }
            if (Money::cents($amount) <= 0) {
                $this->fail($type === T::ENROLLMENT_CANCELLED ? 'There is no due to close.' : 'Enter an amount.');
            }

            match (true) {
                $type->isFee() => $this->check(! $locked->isCancelled(), 'Fees cannot be added to a cancelled enrollment.'),
                $type === T::DISCOUNT => $this->check(! $locked->isCancelled(), 'A cancelled enrollment cannot get a discount; close its due instead.')
                    ?? $this->notMore($amount, $due, 'The due is only '),
                $type === T::RECEIPT => $this->check($locked->payable() > 0, 'Add the course fee for this enrollment first.')
                    ?? $this->check($due > 0, 'Nothing is due on this enrollment.')
                    ?? $this->notMore($amount, $due, 'The due is only '),
                $type === T::ENROLLMENT_CANCELLED => $this->check($locked->isCancelled(), 'Cancel the enrollment first.'),
                $type === T::REFUND_REQUEST => $this->check($locked->isCancelled(), 'Refunds are only for cancelled enrollments.')
                    ?? $this->check($due <= 0, 'Collect or close the due of '.Money::format($due).' before a refund.')
                    ?? $this->check($locked->refundable() > 0, 'Nothing collected is left to refund.')
                    ?? $this->notMore($amount, $locked->refundable(), 'Only this much can be refunded: '),
                $type === T::REFUND => $this->check($locked->refundPayable() > 0, 'Request the refund first.')
                    ?? $this->notMore($amount, $locked->refundPayable(), 'The refund payable is only '),
            };

            $method = $type->movesMoney() ? Method::from($data['method'] ?? Method::CASH->value) : null;

            return $locked->transactions()->create([
                'type' => $type,
                'amount' => $amount,
                'paid_on' => $data['paid_on'] ?? local_time(now())->format('Y-m-d'),
                'method' => $method,
                'reference' => $method && filled($data['reference'] ?? null) ? trim($data['reference']) : null,
                'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
            ]);
        });
    }

    /** A payment receipt. */
    public function collect(StudentEnrollment $enrollment, array $data): EnrollmentPayment
    {
        return $this->record(T::RECEIPT, $enrollment, $data);
    }

    /**
     * Void an entry (soft delete, kept in the activity log). Refused when it
     * would leave a balance below zero:
     *   - a fee, when what is left of the fees would be less than the
     *     discounts, receipts and closed due
     *   - a discount, receipt or closing, while refunds exist (a refund needs
     *     the due at zero)
     *   - a refund request, when less would be requested than already refunded
     *
     * @throws ValidationException
     */
    public function void(EnrollmentPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $locked = StudentEnrollment::withTrashed()->whereKey($payment->student_enrollment_id)->lockForUpdate()->firstOrFail();
            $entry = EnrollmentPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $amount = (float) $entry->amount;
            $type = $entry->type;

            match (true) {
                $type->isFee() => $this->check(
                    Money::cents($locked->feeTotal() - $amount) >= Money::cents($locked->discountTotal() + $locked->paid() + $locked->closedAmount()),
                    'The rest of the fees would be less than what was discounted, collected or closed. Void those first.'),
                in_array($type, T::dueReducers(), true) => $this->check(
                    $locked->refundRequested() <= 0,
                    'This enrollment has refunds. Void the refund entries first.'),
                $type === T::REFUND_REQUEST => $this->check(
                    Money::cents($locked->refundRequested() - $amount) >= Money::cents($locked->refunded()),
                    Money::format($locked->refunded()).' is already refunded. Void the refund payment first.'),
                default => null,
            };

            $entry->delete();
        });
    }

    /** @throws ValidationException */
    protected function check(bool $ok, string $message): null
    {
        if (! $ok) {
            $this->fail($message);
        }

        return null;
    }

    /** @throws ValidationException */
    protected function notMore(float $amount, float $limit, string $message): null
    {
        return $this->check(Money::cents($amount) <= Money::cents($limit), $message.Money::format($limit).'.');
    }

    /** @throws ValidationException */
    protected function fail(string $message): never
    {
        throw ValidationException::withMessages(['amount' => $message]);
    }
}
