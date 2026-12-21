<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\Setting;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Models\StudentProfile;
use App\Services\Concerns\BuildsPdf;
use App\Support\Money;
use App\Support\Payments;
use FPDF;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Student details as an A4 PDF: profile, photo, identity documents and every
 * enrollment with its current certificates.
 *
 * Uses FPDF's built-in Helvetica, so text is printed in Latin-1 (Bangla
 * characters are dropped).
 */
class StudentReportPdf
{
    use BuildsPdf;

    protected const LEFT = 15;

    protected const WIDTH = 180; // 210 − 2 × 15 mm

    protected const BOTTOM = 280; // start a new page below this

    protected FPDF $pdf;

    public function filename(Profile $profile): string
    {
        $code = $profile->codeFor(StudentProfile::PROFILE_TYPE);

        $name = Str::slug((string) $profile->display_name) ?: 'student';

        return "student-{$name}".($code ? "-{$code}" : '').'.pdf';
    }

    public function pdf(Profile $profile): string
    {
        $profile->loadMissing('avatar');
        $student = $profile->student()->first();
        $enrollments = $student
            ? $student->enrollments()
                ->with(['institute', 'currentCertificates.course', 'transactions' => fn ($q) => $q->orderBy('paid_on')->orderBy('id')])
                ->oldest()
                ->get()
            : collect();

        $this->pdf = $this->document((string) $profile->display_name);

        try {
            $this->header();
            $this->profile($profile, $student);
            $this->enrollments($enrollments);

            return $this->pdf->Output('S');
        } finally {
            $this->cleanUp();
        }
    }

    /* ───────────────────────── Sections ───────────────────────── */

    protected function header(): void
    {
        $pdf = $this->pdf;
        $company = (string) (Setting::get('company_name', null, 'company') ?: config('app.name'));
        $x = self::LEFT;

        if ($logo = $this->image(Setting::get('company_logo', null, 'company'))) {
            [$file, $ratio] = $logo;
            $h = min(14, 50 / $ratio); // at most 14 mm high, 50 mm wide
            $pdf->Image($file, $x, 12 + (14 - $h) / 2, $h * $ratio, $h, 'JPG');
            $x += $h * $ratio + 4;
        }

        $nameW = self::LEFT + self::WIDTH - 50 - $x; // room left of "Printed …"
        $pdf->SetXY($x, 12);
        $pdf->SetFont('Helvetica', 'B', 15);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->Cell($nameW, 7, $this->fit($company, $nameW));

        $pdf->SetXY($x, 19.5);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(107, 114, 128);
        $pdf->Cell(120, 5, 'Student Details');

        $pdf->SetXY(self::LEFT, 12);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->Cell(self::WIDTH, 5, 'Printed '.local_time(now())->format('d M Y, h:i A'), 0, 0, 'R');

        $pdf->SetDrawColor(79, 70, 229);
        $pdf->SetLineWidth(0.6);
        $pdf->Line(self::LEFT, 29, self::LEFT + self::WIDTH, 29);
        $pdf->SetLineWidth(0.2);
        $pdf->SetY(34);
    }

    protected function profile(Profile $profile, ?StudentProfile $student): void
    {
        $pdf = $this->pdf;
        $top = $pdf->GetY();
        $photoW = 35;
        $photoH = 45;
        $photoX = self::LEFT + self::WIDTH - $photoW;

        // Photo (or an empty frame).
        if ($photo = $this->image($profile->avatar_id, $photoW / $photoH)) {
            $pdf->Image($photo[0], $photoX, $top, $photoW, $photoH, 'JPG');
        } else {
            $pdf->SetFillColor(243, 244, 246);
            $pdf->Rect($photoX, $top, $photoW, $photoH, 'F');
            $pdf->SetXY($photoX, $top + $photoH / 2 - 3);
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->SetTextColor(156, 163, 175);
            $pdf->Cell($photoW, 6, 'No photo', 0, 0, 'C');
        }
        $pdf->SetDrawColor(209, 213, 219);
        $pdf->Rect($photoX, $top, $photoW, $photoH);

        // Name and student ID.
        $textW = self::WIDTH - $photoW - 6;
        $pdf->SetXY(self::LEFT, $top);
        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->MultiCell($textW, 7.5, $this->text((string) $profile->display_name), 0, 'L');

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(75, 85, 99);
        $status = $profile->status?->label();
        $pdf->Cell($textW, 6, $this->text('Student ID: '.($profile->codeFor(StudentProfile::PROFILE_TYPE) ?? '-').($status ? "   |   {$status}" : '')), 0, 1);

        $pdf->SetY($pdf->GetY() + 3);
        $this->rows([
            ["Father's name", $student?->father_name],
            ["Mother's name", $student?->mother_name],
            ['Date of birth', $profile->date_of_birth?->format('d M Y')],
            ['Gender', $profile->gender ? Str::headline($profile->gender) : null],
            ['Phone', $profile->fullPhone()],
        ], $textW);

        $pdf->SetY(max($pdf->GetY(), $top + $photoH) + 3);
        $this->rows([
            ['Emergency contact', $student?->emergency_phone],
            ['Email', $profile->email],
            ['Address', $profile->fullAddress()],
        ], self::WIDTH);

        $pdf->Ln(4);
        $this->heading('Identity documents');
        $this->table(
            [['NID', 60], ['Passport', 60], ['Birth certificate', 60]],
            [[$student?->nid_number ?: '-', $student?->passport_number ?: '-', $student?->birth_certificate_number ?: '-']],
        );
    }

    /** @param  Collection<int, StudentEnrollment>  $enrollments */
    protected function enrollments(Collection $enrollments): void
    {
        $pdf = $this->pdf;
        $pdf->Ln(5);
        $first = $enrollments->first()?->currentCertificates->count() ?? 0;
        $this->heading('Enrollments ('.$enrollments->count().')', 12 + $this->enrollmentHeight($first));

        if ($enrollments->isEmpty()) {
            $pdf->SetFont('Helvetica', 'I', 9);
            $pdf->SetTextColor(107, 114, 128);
            $pdf->Cell(self::WIDTH, 7, 'No enrollments yet.', 0, 1);

            return;
        }

        foreach ($enrollments->values() as $i => $enrollment) {
            $certificates = $enrollment->currentCertificates
                ->sortBy(fn (StudentCertificate $c) => array_search($c->type->value, ['test', 'course', 'welder']))
                ->values();

            // Keep an enrollment's title, numbers and certificate table together.
            $this->ensureSpace($this->enrollmentHeight($certificates->count()));

            $course = $certificates->first()?->course?->name;
            $institute = $enrollment->institute
                ? $enrollment->institute->name.($enrollment->institute->code ? " ({$enrollment->institute->code})" : '')
                : 'No institute';

            // Title bar.
            $pdf->SetFillColor(238, 242, 255);
            $pdf->SetTextColor(55, 48, 163);
            $pdf->SetFont('Helvetica', 'B', 10);
            $title = ($i + 1).'. '.($course ?? 'Enrollment #'.$enrollment->id);
            $pdf->Cell(self::WIDTH - 30, 7, ' '.$this->fit($title, self::WIDTH - 32), 0, 0, 'L', true);
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->Cell(30, 7, $this->text((string) $enrollment->status?->label()).' ', 0, 1, 'R', true);

            // Institute, numbers and session on one line.
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->SetTextColor(75, 85, 99);
            $info = implode('   |   ', array_filter([
                $institute,
                'Serial: '.($enrollment->serial_no ?: '-'),
                'Roll: '.($enrollment->roll_no ?: '-'),
                'Reg: '.($enrollment->reg_no ?: '-'),
                $enrollment->start_date || $enrollment->end_date
                    ? ($enrollment->start_date?->format('d M Y') ?? '...').' - '.($enrollment->end_date?->format('d M Y') ?? '...')
                    : null,
            ]));
            $pdf->Cell(self::WIDTH, 6, $this->fit($info, self::WIDTH), 0, 1);

            // Fees, payments and refunds, when the payment system is on and there are transactions.
            $money = Payments::enabled() && $enrollment->transactions->isNotEmpty();
            if ($money) {
                $pdf->SetTextColor(55, 65, 81);
                $pdf->Cell(self::WIDTH, 5.5, $this->fit(implode('   |   ', array_filter([
                    'Fees: '.Money::plain($enrollment->feeTotal()),
                    $enrollment->discountTotal() > 0 ? 'Discount: '.Money::plain($enrollment->discountTotal()) : null,
                    'Paid: '.Money::plain($enrollment->paid()),
                    $enrollment->closedAmount() > 0 ? 'Closed: '.Money::plain($enrollment->closedAmount()) : null,
                    'Due: '.Money::plain($enrollment->due()),
                    $enrollment->refundRequested() > 0 ? 'Refund payable: '.Money::plain($enrollment->refundPayable()) : null,
                ])), self::WIDTH), 0, 1);
            }

            $this->table(
                [['Certificate', 40], ['Course', 62], ['Number', 34], ['Status', 20], ['Issued', 24]],
                $certificates->map(fn (StudentCertificate $c) => [
                    $c->type->label(),
                    $c->course?->name ?? '-',
                    $c->field('certificate_number') ?: $c->field('serial_no') ?: '-',
                    $c->status->label(),
                    local_time($c->issued_at)?->format('d M Y') ?? '-',
                ])->all(),
                'No certificates yet.',
                6,
            );

            if ($money) {
                $pdf->Ln(2);
                $this->table(
                    [['Trx no.', 28], ['Type', 40], ['Flow', 14], ['Date', 26], ['Method', 30], ['Amount', 42]],
                    $enrollment->transactions->map(fn ($t) => [
                        $t->trx_no,
                        $t->type->label(),
                        strtoupper($t->flow),
                        $t->paid_on?->format('d M Y') ?? '-',
                        $t->method?->label() ?? '-',
                        ($t->flow === 'out' ? '- ' : '').Money::plain($t->amount),
                    ])->all(),
                    '-',
                    6,
                );
            }

            $pdf->Ln(4);
        }
    }

    /** Height (mm) of one enrollment block with this many certificates. */
    protected function enrollmentHeight(int $certificates): float
    {
        return 7 + 6 + 5.5 + 6 + 6 * max(1, $certificates);
    }

    /* ───────────────────────── Building blocks ───────────────────────── */

    protected function document(string $name): FPDF
    {
        $pdf = new class('P', 'mm', 'A4') extends FPDF
        {
            public string $footer = '';

            public function Footer(): void
            {
                $this->SetY(-12);
                $this->SetFont('Helvetica', '', 7.5);
                $this->SetTextColor(156, 163, 175);
                $this->Cell(90, 5, $this->footer);
                $this->Cell(0, 5, 'Page '.$this->PageNo().' of {nb}', 0, 0, 'R');
            }
        };

        $pdf->footer = $this->text(Str::limit($name, 60).' - Student details');
        $pdf->AliasNbPages();
        $pdf->SetMargins(self::LEFT, 15, self::LEFT);
        $pdf->SetAutoPageBreak(true, 17);
        $pdf->SetCreator($this->text((string) config('app.name')));
        $pdf->SetTitle($this->text('Student details - '.$name));
        $pdf->AddPage();

        return $pdf;
    }

    /** Section title; starts a new page unless $keepWith mm fit below it. */
    protected function heading(string $title, float $keepWith = 20): void
    {
        $this->ensureSpace($keepWith);
        $pdf = $this->pdf;
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->Cell(self::WIDTH, 7, $this->text($title), 0, 1);
        $pdf->SetDrawColor(229, 231, 235);
        $pdf->Line(self::LEFT, $pdf->GetY(), self::LEFT + self::WIDTH, $pdf->GetY());
        $pdf->Ln(2);
    }

    /** Label / value lines. Long values wrap. */
    protected function rows(array $rows, float $width): void
    {
        $pdf = $this->pdf;
        $labelW = 38;

        foreach ($rows as [$label, $value]) {
            $y = $pdf->GetY();
            $page = $pdf->PageNo();
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetTextColor(107, 114, 128);
            $pdf->Cell($labelW, 6, $this->text($label));
            $pdf->SetFont('Helvetica', '', 9.5);
            $pdf->SetTextColor(17, 24, 39);
            $pdf->MultiCell($width - $labelW, 6, $this->text(filled($value) ? (string) $value : '-'), 0, 'L');
            $pdf->SetX(self::LEFT);
            if ($pdf->PageNo() === $page && $pdf->GetY() < $y + 6) {
                $pdf->SetY($y + 6);
            }
        }
    }

    /**
     * A bordered table with a grey header row.
     *
     * @param  list<array{0: string, 1: float}>  $columns  label, width (mm)
     * @param  list<list<mixed>>  $rows
     * @param  float  $rowHeight  mm; the header row is 6 mm
     */
    protected function table(array $columns, array $rows, string $empty = '-', float $rowHeight = 7): void
    {
        $pdf = $this->pdf;
        $pdf->SetDrawColor(229, 231, 235);

        $pdf->SetFillColor(249, 250, 251);
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetTextColor(75, 85, 99);
        foreach ($columns as [$label, $w]) {
            $pdf->Cell($w, 6, ' '.$this->text($label), 1, 0, 'L', true);
        }
        $pdf->Ln();

        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(17, 24, 39);
        if ($rows === []) {
            $pdf->SetTextColor(156, 163, 175);
            $pdf->Cell(array_sum(array_column($columns, 1)), $rowHeight, ' '.$this->text($empty), 1, 1);

            return;
        }

        foreach ($rows as $row) {
            $this->ensureSpace($rowHeight);
            foreach ($columns as $c => [, $w]) {
                $pdf->Cell($w, $rowHeight, ' '.$this->fit((string) ($row[$c] ?? ''), $w - 2), 1);
            }
            $pdf->Ln();
        }
    }

    protected function ensureSpace(float $height): void
    {
        if ($this->pdf->GetY() + $height > self::BOTTOM) {
            $this->pdf->AddPage();
        }
    }
}
