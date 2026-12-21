<?php

namespace App\Services;

use App\Enums\Payment\TransactionType as T;
use App\Models\EnrollmentPayment;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Services\Concerns\BuildsPdf;
use App\Support\Money;
use FPDF;

/**
 * Voucher for one enrollment transaction, on A5 portrait: money receipt,
 * fee voucher (course, exam, re-issue…), discount, enrollment cancelled,
 * refund request or refund voucher. The balances printed are as they stood
 * right after this transaction. A voided entry prints with a VOID stamp.
 */
class PaymentReceiptPdf
{
    use BuildsPdf;

    protected const LEFT = 12;

    protected const WIDTH = 124; // 148 − 2 × 12 mm

    protected FPDF $pdf;

    public function filename(EnrollmentPayment $payment): string
    {
        return str_replace('_', '-', $payment->type->value).'-'.strtolower((string) $payment->trx_no).'.pdf';
    }

    public function pdf(EnrollmentPayment $payment): string
    {
        $payment->loadMissing(['enrollment.student.profile', 'enrollment.institute', 'enrollment.currentCertificates.course', 'receiver']);
        $enrollment = $payment->enrollment;
        $profile = $enrollment?->student?->profile;

        $this->pdf = new FPDF('P', 'mm', 'A5');
        $this->pdf->SetMargins(self::LEFT, 12, self::LEFT);
        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetCreator($this->text((string) config('app.name')));
        $this->pdf->SetTitle($this->text(ucwords(strtolower($payment->type->documentTitle())).' '.$payment->trx_no));
        $this->pdf->AddPage();

        try {
            $this->header($payment);

            // Who paid, for what.
            $course = $enrollment?->course?->name ?? $enrollment?->currentCertificates->first()?->course?->name;
            $this->rows([
                [match ($payment->type) {
                    T::RECEIPT => 'Received from',
                    T::REFUND => 'Paid to',
                    default => 'Student',
                }, $profile?->display_name],
                ['Student ID', $profile?->codeFor(StudentProfile::PROFILE_TYPE)],
                ['Course', $course],
                ['Institute', $enrollment?->institute?->name],
                ['Roll / Reg. no.', implode(' / ', array_filter([$enrollment?->roll_no, $enrollment?->reg_no])) ?: null],
            ]);

            $this->amount($payment);

            $this->rows([
                ['Type', $payment->type->label()],
                ['Payment method', $payment->method?->label()],
                ['Reference', $payment->reference],
                ['Note', $payment->note],
            ]);

            $this->summary($payment);
            if ($payment->trashed()) {
                $this->voidStamp($payment);
            }
            $this->footer($payment);

            return $this->pdf->Output('S');
        } finally {
            $this->cleanUp();
        }
    }

    protected function header(EnrollmentPayment $payment): void
    {
        $pdf = $this->pdf;
        $company = (string) (Setting::get('company_name', null, 'company') ?: config('app.name'));
        $contact = implode('  |  ', array_filter([
            Setting::get('company_address', null, 'company'),
            phone_display(Setting::get('company_phone_code', null, 'company'), Setting::get('company_phone', null, 'company')),
            Setting::get('company_email', null, 'company'),
        ]));
        $x = self::LEFT;

        if ($logo = $this->image(Setting::get('company_logo', null, 'company'))) {
            [$file, $ratio] = $logo;
            $h = min(12, 35 / $ratio);
            $pdf->Image($file, $x, 12 + (12 - $h) / 2, $h * $ratio, $h, 'JPG');
            $x += $h * $ratio + 3;
        }

        $pdf->SetXY($x, 12);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->Cell(self::LEFT + self::WIDTH - $x, 6, $this->fit($company, self::LEFT + self::WIDTH - $x), 0, 2);
        if ($contact !== '') {
            $pdf->SetFont('Helvetica', '', 7);
            $pdf->SetTextColor(107, 114, 128);
            $pdf->Cell(self::LEFT + self::WIDTH - $x, 4, $this->fit($contact, self::LEFT + self::WIDTH - $x), 0, 2);
        }

        $pdf->SetDrawColor(79, 70, 229);
        $pdf->SetLineWidth(0.5);
        $pdf->Line(self::LEFT, 27, self::LEFT + self::WIDTH, 27);
        $pdf->SetLineWidth(0.2);

        // Title, receipt number and date.
        $pdf->SetXY(self::LEFT, 31);
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->SetTextColor(55, 48, 163);
        $pdf->Cell(self::WIDTH, 7, $this->text($payment->type->documentTitle()), 0, 1, 'C');

        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->Cell(self::WIDTH / 2, 6, $this->text('Trx no: '.$payment->trx_no));
        $pdf->Cell(self::WIDTH / 2, 6, $this->text('Date: '.$payment->paid_on?->format('d M Y')), 0, 1, 'R');
        $pdf->Ln(2);
    }

    /** Label / value lines; empty values are skipped. */
    protected function rows(array $rows): void
    {
        $pdf = $this->pdf;

        foreach ($rows as [$label, $value]) {
            if (blank($value)) {
                continue;
            }
            $pdf->SetFont('Helvetica', '', 8.5);
            $pdf->SetTextColor(107, 114, 128);
            $pdf->Cell(32, 6, $this->text($label));
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->SetTextColor(17, 24, 39);
            $pdf->MultiCell(self::WIDTH - 32, 6, $this->text((string) $value), 0, 'L');
        }
    }

    protected function amount(EnrollmentPayment $payment): void
    {
        $pdf = $this->pdf;
        $pdf->Ln(2);
        $y = $pdf->GetY();

        $pdf->SetFillColor(238, 242, 255);
        $pdf->SetDrawColor(199, 210, 254);
        $pdf->Rect(self::LEFT, $y, self::WIDTH, 19, 'DF');

        $pdf->SetXY(self::LEFT + 4, $y + 2.5);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->Cell(40, 5, $this->text($payment->type->amountLabel()));
        $pdf->SetFont('Helvetica', 'B', 15);
        $pdf->SetTextColor(55, 48, 163);
        $pdf->Cell(self::WIDTH - 48, 6, $this->text(Money::plain($payment->amount)), 0, 1, 'R');

        $pdf->SetX(self::LEFT + 4);
        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->SetTextColor(55, 65, 81);
        $pdf->MultiCell(self::WIDTH - 8, 4.5, $this->text('In words: '.Money::words($payment->amount)), 0, 'L');

        $pdf->SetY($y + 22);
    }

    /** Balances right after this transaction: fees, discount, paid, closed, due and refunds. */
    protected function summary(EnrollmentPayment $payment): void
    {
        $enrollment = $payment->enrollment;
        if (! $enrollment) {
            return;
        }

        // Transactions up to and including this one; a voided entry counts as it stood when it was given.
        $upTo = $enrollment->transactions()
            ->where(fn ($q) => $q->where('paid_on', '<', $payment->paid_on)
                ->orWhere(fn ($q) => $q->where('paid_on', $payment->paid_on)->where('id', '<=', $payment->id)))
            ->get(['type', 'amount']);
        if ($payment->trashed()) {
            $upTo->push($payment);
        }
        $sum = fn (T ...$types) => (float) $upTo->filter(fn ($t) => in_array($t->type, $types, true))->sum('amount');

        $fees = $sum(...T::fees());
        $discount = $sum(T::DISCOUNT);
        $paid = $sum(T::RECEIPT);
        $closed = $sum(T::ENROLLMENT_CANCELLED);
        $requested = $sum(T::REFUND_REQUEST);
        $refunded = $sum(T::REFUND);

        $lines = array_values(array_filter([
            ['Fees', $fees],
            $discount > 0 ? ['Discount', $discount] : null,
            ['Paid to date', $paid],
            $closed > 0 ? ['Due closed', $closed] : null,
            ['Due', max(0, $fees - $discount - $paid - $closed)],
        ]));
        if ($requested > 0) {
            $lines[] = ['Refund requested', $requested];
            $lines[] = ['Refunded', $refunded];
            $lines[] = ['Refund payable', max(0, $requested - $refunded)];
        }

        $pdf = $this->pdf;
        $pdf->Ln(3);
        $pdf->SetDrawColor(229, 231, 235);
        $labelW = self::WIDTH - 45;

        foreach ($lines as [$label, $value]) {
            $bold = in_array($label, ['Due', 'Refund payable'], true);
            $pdf->SetFont('Helvetica', $bold ? 'B' : '', 8.5);
            $pdf->SetTextColor($bold ? 17 : 75, $bold ? 24 : 85, $bold ? 39 : 99);
            $pdf->SetFillColor(249, 250, 251);
            $pdf->Cell($labelW, 6, ' '.$this->text($label), 1, 0, 'L', $bold);
            $pdf->Cell(45, 6, $this->text(Money::plain($value)).' ', 1, 1, 'R', $bold);
        }
    }

    protected function footer(EnrollmentPayment $payment): void
    {
        $pdf = $this->pdf;
        $y = 180;

        $pdf->SetDrawColor(156, 163, 175);
        $pdf->Line(self::LEFT, $y, self::LEFT + 45, $y);
        $pdf->Line(self::LEFT + self::WIDTH - 45, $y, self::LEFT + self::WIDTH, $y);

        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->SetXY(self::LEFT, $y + 1);
        $by = match ($payment->type) {
            T::RECEIPT => 'Received by',
            T::REFUND => 'Paid by',
            default => 'Prepared by',
        };
        $pdf->Cell(45, 5, $this->fit($by.': '.($payment->receiver?->name ?? '-'), 45), 0, 0, 'C');
        $pdf->SetX(self::LEFT + self::WIDTH - 45);
        $pdf->Cell(45, 5, 'Authorised signature', 0, 0, 'C');

        $pdf->SetXY(self::LEFT, 196);
        $pdf->SetFont('Helvetica', '', 6.5);
        $pdf->SetTextColor(156, 163, 175);
        $pdf->Cell(self::WIDTH, 4, $this->text('Printed '.local_time(now())->format('d M Y, h:i A').'  |  This is a computer generated document.'), 0, 0, 'C');
    }

    /** Red "VOID" stamp in the free space below the summary (FPDF cannot draw see-through text). */
    protected function voidStamp(EnrollmentPayment $payment): void
    {
        $pdf = $this->pdf;
        $y = min(max($pdf->GetY() + 8, 135), 152);
        $w = 70;
        $x = self::LEFT + (self::WIDTH - $w) / 2;

        $pdf->SetDrawColor(220, 38, 38);
        $pdf->SetLineWidth(0.8);
        $pdf->Rect($x, $y, $w, 22);
        $pdf->SetLineWidth(0.2);

        $pdf->SetTextColor(220, 38, 38);
        $pdf->SetFont('Helvetica', 'B', 30);
        $pdf->SetXY($x, $y + 1.5);
        $pdf->Cell($w, 12, 'VOID', 0, 2, 'C');
        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->Cell($w, 5, $this->text('Cancelled '.local_time($payment->deleted_at)?->format('d M Y, h:i A')), 0, 0, 'C');
    }
}
