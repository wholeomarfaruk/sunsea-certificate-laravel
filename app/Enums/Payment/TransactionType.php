<?php

namespace App\Enums\Payment;

/**
 * What an enrollment transaction is. Amounts are always positive; the type
 * says which balance it moves and whether money changed hands (flow):
 *
 *   fees (course, admission, exam, re-issue…)  receivable +   no cash
 *   discount                                   receivable −   no cash
 *   receipt                                    receivable −   cash in
 *   enrollment_cancelled                       receivable −   no cash (closes the rest of the due)
 *   refund_request                             payable +      no cash
 *   refund                                     payable −      cash out
 *
 * Due = fees − discounts − receipts − enrollment_cancelled
 * Refund payable = refund_request − refund
 */
enum TransactionType: string
{
    // Fees: what the student owes.
    case COURSE_FEE = 'course_fee';
    case ADMISSION_FEE = 'admission_fee';
    case EXAM_FEE = 'exam_fee';
    case REEXAM_FEE = 'reexam_fee';
    case CERTIFICATE_FEE = 'certificate_fee';
    case REISSUE_FEE = 'reissue_fee';
    case LATE_FEE = 'late_fee';
    case OTHER_FEE = 'other_fee';

    case DISCOUNT = 'discount';
    case RECEIPT = 'receipt';
    case ENROLLMENT_CANCELLED = 'enrollment_cancelled';
    case REFUND_REQUEST = 'refund_request';
    case REFUND = 'refund';

    public const FLOW_IN = 'in';

    public const FLOW_OUT = 'out';

    public const FLOW_NONE = 'none';

    public function label(): string
    {
        return match ($this) {
            self::COURSE_FEE => 'Course Fee',
            self::ADMISSION_FEE => 'Admission Fee',
            self::EXAM_FEE => 'Exam Fee',
            self::REEXAM_FEE => 'Re-exam Fee',
            self::CERTIFICATE_FEE => 'Certificate Fee',
            self::REISSUE_FEE => 'Re-issue Fee',
            self::LATE_FEE => 'Late Fee',
            self::OTHER_FEE => 'Other Fee',
            self::DISCOUNT => 'Discount',
            self::RECEIPT => 'Payment Receipt',
            self::ENROLLMENT_CANCELLED => 'Enrollment Cancelled',
            self::REFUND_REQUEST => 'Refund Requested',
            self::REFUND => 'Refund Payment',
        };
    }

    /** in: money received, out: money paid back, none: only the balances change. */
    public function flow(): string
    {
        return match ($this) {
            self::RECEIPT => self::FLOW_IN,
            self::REFUND => self::FLOW_OUT,
            default => self::FLOW_NONE,
        };
    }

    /** Receipts and refunds have a payment method and reference. */
    public function movesMoney(): bool
    {
        return $this->flow() !== self::FLOW_NONE;
    }

    /** A fee: adds to what the student owes. */
    public function isFee(): bool
    {
        return in_array($this, self::fees(), true);
    }

    /** @return list<self> */
    public static function fees(): array
    {
        return [
            self::COURSE_FEE, self::ADMISSION_FEE, self::EXAM_FEE, self::REEXAM_FEE,
            self::CERTIFICATE_FEE, self::REISSUE_FEE, self::LATE_FEE, self::OTHER_FEE,
        ];
    }

    /** Types that lower the due. */
    public static function dueReducers(): array
    {
        return [self::DISCOUNT, self::RECEIPT, self::ENROLLMENT_CANCELLED];
    }

    public function permission(): string
    {
        return match ($this) {
            self::REFUND_REQUEST, self::REFUND => 'payment.refund',
            default => 'payment.collect',
        };
    }

    /** Button / modal title. */
    public function actionLabel(): string
    {
        return match (true) {
            $this->isFee() => 'Add fee',
            $this === self::DISCOUNT => 'Give discount',
            $this === self::RECEIPT => 'Collect payment',
            $this === self::ENROLLMENT_CANCELLED => 'Close due',
            $this === self::REFUND_REQUEST => 'Request refund',
            $this === self::REFUND => 'Pay refund',
        };
    }

    /** Title printed on the PDF. */
    public function documentTitle(): string
    {
        return match (true) {
            $this->isFee() => strtoupper($this->label()).' VOUCHER',
            $this === self::DISCOUNT => 'DISCOUNT VOUCHER',
            $this === self::RECEIPT => 'MONEY RECEIPT',
            $this === self::ENROLLMENT_CANCELLED => 'ENROLLMENT CANCELLED',
            $this === self::REFUND_REQUEST => 'REFUND REQUEST',
            $this === self::REFUND => 'REFUND VOUCHER',
        };
    }

    /** Label of the amount box on the PDF. */
    public function amountLabel(): string
    {
        return match (true) {
            $this->isFee() => 'Amount payable',
            $this === self::DISCOUNT => 'Discount given',
            $this === self::RECEIPT => 'Amount received',
            $this === self::ENROLLMENT_CANCELLED => 'Due closed',
            $this === self::REFUND_REQUEST => 'Refund requested',
            $this === self::REFUND => 'Amount refunded',
        };
    }

    /** What voiding this entry does, for the confirmation dialog. */
    public function voidEffect(): string
    {
        return match (true) {
            $this->isFee() => 'The due goes down by this amount.',
            $this === self::DISCOUNT, $this === self::RECEIPT => 'This amount will become due again.',
            $this === self::ENROLLMENT_CANCELLED => 'The closed due opens again.',
            $this === self::REFUND_REQUEST => 'The refund payable goes down by this amount.',
            $this === self::REFUND => 'This amount becomes refund payable again.',
        };
    }

    public function badgeClasses(): string
    {
        return match (true) {
            $this->isFee() => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            $this === self::DISCOUNT => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            $this === self::RECEIPT => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            $this === self::ENROLLMENT_CANCELLED => 'bg-gray-100 text-gray-700 ring-gray-500/20',
            $this === self::REFUND_REQUEST => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            $this === self::REFUND => 'bg-red-50 text-red-700 ring-red-600/20',
        };
    }

    public function icon(): string
    {
        return match (true) {
            $this->isFee() => 'bx-file',
            $this === self::DISCOUNT => 'bx-purchase-tag',
            $this === self::RECEIPT => 'bx-wallet',
            $this === self::ENROLLMENT_CANCELLED => 'bx-block',
            $this === self::REFUND_REQUEST => 'bx-revision',
            $this === self::REFUND => 'bx-undo',
        };
    }

    /** Tailwind classes for an in / out / none chip. */
    public static function flowClasses(string $flow): string
    {
        return match ($flow) {
            self::FLOW_IN => 'bg-emerald-50 text-emerald-700',
            self::FLOW_OUT => 'bg-red-50 text-red-700',
            default => 'bg-gray-100 text-gray-500',
        };
    }

    /** SQL list of the given types' values, e.g. 'course_fee','exam_fee'. */
    public static function sqlList(array $types): string
    {
        return implode(',', array_map(fn (self $t) => "'{$t->value}'", $types));
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
