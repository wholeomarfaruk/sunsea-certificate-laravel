<?php

namespace App\Http\Controllers\Website;

use App\Enums\Certificate\Type;
use App\Enums\Student\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\CertificateTemplate;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public certificate verification: the home page form and the result page. */
class VerifyController extends Controller
{
    public function index(): View
    {
        return view('website.verify.index', ['types' => Type::cases()]);
    }

    /**
     * Looks a student up by certificate type and:
     *   welder certificate      passport number          (GET ?type=welder&passport=…)
     *   any other certificate   registration + roll no.  (GET ?reg=…&roll=…&type=…)
     */
    public function result(Request $request): View
    {
        $reg = trim((string) $request->query('reg'));
        $roll = trim((string) $request->query('roll'));
        $passport = trim((string) $request->query('passport'));
        // No type given (old links): any certificate, the test one first.
        $type = Type::tryFrom((string) $request->query('type'));
        $byPassport = $type === Type::WELDER;

        $enrollment = null;
        $certificate = null;

        if ($byPassport ? $passport !== '' : ($reg !== '' && $roll !== '')) {
            $certificates = fn ($q) => $q->current()->verifiable()->when($type, fn ($q) => $q->ofType($type));

            $enrollment = StudentEnrollment::query()
                ->when(
                    $byPassport,
                    // The passport typed on the certificate, or the student's own.
                    fn ($q) => $q->where(fn ($q) => $q
                        ->whereHas('certificates', fn ($c) => $certificates($c)->where('data->passport_number', $passport))
                        ->orWhereHas('student', fn ($s) => $s->where('passport_number', $passport))),
                    fn ($q) => $q->where('reg_no', $reg)->where('roll_no', $roll),
                )
                ->where('status', '!=', EnrollmentStatus::CANCELLED->value)
                ->whereHas('certificates', $certificates)
                ->with([
                    'student.profile',
                    'institute',
                    'course',
                    'certificates' => fn ($q) => $certificates($q)->with(['course', 'template']),
                ])
                ->latest('id')
                ->first();

            // The test certificate carries the marks; fall back to any other.
            $certificate = $enrollment?->certificates->firstWhere('type', Type::TEST)
                ?? $enrollment?->certificates->first();
        }

        return view('website.verify.result', [
            'found' => $enrollment !== null,
            'enrollment' => $enrollment,
            'student' => $enrollment?->student,
            'certificate' => $certificate,
            'company' => [
                'institute_name' => $certificate?->template?->setting('institute_name'),
                'license_no' => $certificate?->template?->setting('license_no'),
            ],
            'marks' => $this->marks($certificate),
            'logos' => $this->logos($certificate),
        ]);
    }

    /**
     * NSDA (logo_1) and Sunsea (logo_2) logos: from the certificate's
     * template, else the welder template, else the site logo for Sunsea.
     */
    protected function logos(?StudentCertificate $certificate): array
    {
        $welder = $certificate?->type === Type::WELDER ? null : CertificateTemplate::where('type', Type::WELDER->value)->first();
        $url = function (string $key) use ($certificate, $welder) {
            $id = $certificate?->template?->setting($key) ?: $welder?->setting($key);

            return $id ? file_path($id) : null;
        };

        return [
            'nsda' => $url('logo_1'),
            'sunsea' => $url('logo_2') ?: asset('frontend/images/logo.jpg'),
        ];
    }

    /** Written / practical / viva, their sum, the full mark and the grade. */
    protected function marks(?StudentCertificate $certificate): array
    {
        $written = $certificate?->field('written_mark');
        $practical = $certificate?->field('practical_mark');
        $viva = $certificate?->field('viva_mark');

        return [
            'written' => $written,
            'practical' => $practical,
            'viva' => $viva,
            'total' => (float) $written + (float) $practical + (float) $viva,
            'full' => $certificate?->field('total_mark'),
            'grade' => $certificate?->field('grade'),
        ];
    }
}
