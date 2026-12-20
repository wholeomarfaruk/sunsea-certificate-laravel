<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Certificate\Status;
use App\Http\Controllers\Controller;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Services\CertificatePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Certificate PDFs: download (or ?preview=1 to open in the browser). */
class CertificatePdfController extends Controller
{
    public function __construct(protected CertificatePdf $renderer) {}

    /** One certificate. Drafts and void certificates carry a watermark. */
    public function show(Request $request, StudentCertificate $certificate): Response
    {
        abort_unless($request->user()->can('certificate.view'), 403);
        $certificate->load('template');
        abort_unless($this->renderer->canRender($certificate), 404, 'This certificate type has no PDF layout or background image yet.');

        activity('certificates')->performedOn($certificate)->log('pdf downloaded');

        return $this->respond($request, $this->renderer->pdf([$certificate]), $this->renderer->filename($certificate));
    }

    /** Every issued, current certificate of an enrollment in one PDF (one page each). */
    public function enrollment(Request $request, StudentEnrollment $enrollment): Response
    {
        abort_unless($request->user()->can('certificate.view'), 403);

        $certificates = $enrollment->certificates()
            ->with('template')
            ->where('is_current', true)
            ->where('status', Status::ISSUED)
            ->get()
            ->sortBy(fn ($c) => array_search($c->type->value, ['test', 'course', 'welder']))
            ->filter(fn ($c) => $this->renderer->canRender($c))
            ->values();

        abort_if($certificates->isEmpty(), 404, 'No issued certificate to download.');

        $name = Str::slug((string) ($enrollment->student?->profile?->display_name ?? 'student'));

        return $this->respond($request, $this->renderer->pdf($certificates), "certificates-{$name}-{$enrollment->id}.pdf");
    }

    protected function respond(Request $request, string $pdf, string $filename): Response
    {
        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
