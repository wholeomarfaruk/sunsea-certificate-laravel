<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\StudentProfile;
use App\Services\StudentReportPdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Student details with enrollments as a PDF: download (or ?preview=1 to open in the browser). */
class StudentPdfController extends Controller
{
    public function __invoke(Request $request, Profile $profile, StudentReportPdf $report): Response
    {
        abort_unless($request->user()->can('student.view'), 403);
        abort_unless($profile->student()->exists() || $profile->codeFor(StudentProfile::PROFILE_TYPE) !== null, 404);

        activity('students')->performedOn($profile)->log('details pdf downloaded');

        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';

        return response($report->pdf($profile), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$report->filename($profile)}\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
