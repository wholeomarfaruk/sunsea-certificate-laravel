<?php

namespace App\Services;

use App\Models\EnrollmentPayment;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Services\Concerns\BuildsPdf;
use App\Support\Money;
use FPDF;

/**
 * Money receipt for one enrollment payment, on A5 portrait. A voided
 * (deleted) payment prints with a VOID watermark.
 */
class PaymentReceiptPdf
{
    use BuildsPdf;

    protected const LEFT = 12;

    protected const WIDTH = 124; // 148 − 2 × 12 mm

    protected FPDF $pdf;

    public function filename(EnrollmentPayment $payment): string
    {
        return 'receipt-'.strtolower((string) $payment->receipt_no).'.pdf';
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
        $this->pdf->SetTitle($this->text('Money receipt '.$payment->receipt_no));
        $this->pdf->AddPage();

        try {
            $this->header($payment);

            // Who paid, for what.
            $course = $enrollment?->currentCertificates->first()?->course?->name;
            $this->rows([
                ['Received from', $profile?->display_name],
                ['Student ID', $profile?->codeFor(StudentProfile::PROFILE_TYPE)],
                ['Course', $course],
                ['Institute', $enrollment?->institute?->name],
                ['Roll / Reg. no.', implode(' / ', array_filter([$enrollment?->roll_no, $enrollment?->reg_no])) ?: null],
            ]);

            $this->amount($payment);

            $this->rows([
                ['Payment method', $payment->method->label()],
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
        $pdf->Cell(self::WIDTH, 7, 'MONEY RECEIPT', 0, 1, 'C');

        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->Cell(self::WIDTH / 2, 6, $this->text('Receipt no: '.$payment->receipt_no));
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
        $pdf->Cell(40, 5, 'Amount received');
        $pdf->SetFont('Helvetica', 'B', 15);
        $pdf->SetTextColor(55, 48, 163);
        $pdf->Cell(self::WIDTH - 48, 6, $this->text(Money::plain($payment->amount)), 0, 1, 'R');

        $pdf->SetX(self::LEFT + 4);
        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->SetTextColor(55, 65, 81);
        $pdf->MultiCell(self::WIDTH - 8, 4.5, $this->text('In words: '.Money::words($payment->amount)), 0, 'L');

        $pdf->SetY($y + 22);
    }

    /** Fee, discount, paid so far (up to and including this receipt) and due after it. */
    protected function summary(EnrollmentPayment $payment): void
    {
        $enrollment = $payment->enrollment;
        if (! $enrollment) {
            return;
        }

        $paidToDate = (float) $enrollment->payments()
            ->where(fn ($q) => $q->where('paid_on', '<', $payment->paid_on)
                ->orWhere(fn ($q) => $q->where('paid_on', $payment->paid_on)->where('id', '<=', $payment->id)))
            ->sum('amount');
        if ($payment->trashed()) {
            $paidToDate += (float) $payment->amount; // as it stood when the receipt was given
        }

        $pdf = $this->pdf;
        $pdf->Ln(3);
        $pdf->SetDrawColor(229, 231, 235);
        $labelW = self::WIDTH - 45;

        $lines = [
            ['Course fee', $enrollment->fee],
            ['Discount', $enrollment->discount],
            ['Paid to date', $paidToDate],
            ['Due', max(0, $enrollment->payable() - $paidToDate)],
        ];
        foreach ($lines as $i => [$label, $value]) {
            $last = $i === count($lines) - 1;
            $pdf->SetFont('Helvetica', $last ? 'B' : '', 8.5);
            $pdf->SetTextColor($last ? 17 : 75, $last ? 24 : 85, $last ? 39 : 99);
            $pdf->SetFillColor(249, 250, 251);
            $pdf->Cell($labelW, 6.5, ' '.$this->text($label), 1, 0, 'L', $last);
            $pdf->Cell(45, 6.5, $this->text(Money::plain($value)).' ', 1, 1, 'R', $last);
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
        $pdf->Cell(45, 5, $this->fit('Received by: '.($payment->receiver?->name ?? '-'), 45), 0, 0, 'C');
        $pdf->SetX(self::LEFT + self::WIDTH - 45);
        $pdf->Cell(45, 5, 'Authorised signature', 0, 0, 'C');

        $pdf->SetXY(self::LEFT, 196);
        $pdf->SetFont('Helvetica', '', 6.5);
        $pdf->SetTextColor(156, 163, 175);
        $pdf->Cell(self::WIDTH, 4, $this->text('Printed '.local_time(now())->format('d M Y, h:i A').'  |  This is a computer generated receipt.'), 0, 0, 'C');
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
