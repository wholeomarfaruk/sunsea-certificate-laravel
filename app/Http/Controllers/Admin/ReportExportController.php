<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV download of a report, with the same filters as the Reports page. */
class ReportExportController extends Controller
{
    public function __invoke(Request $request, ReportService $service): StreamedResponse
    {
        $reports = ReportService::available();
        $report = (string) $request->query('report', 'overview');
        abort_unless(array_key_exists($report, $reports), 403);

        $filters = $request->only(['from', 'to', 'institute', 'course', 'type', 'status']);
        $data = $service->build($report, $filters);
        $title = $reports[$report][0];
        $siteName = (string) \App\Models\Setting::get('site_name', config('app.name'), 'general');

        $filename = str($title)->slug().'-'.local_time(now())->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($data, $title, $siteName, $service, $filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM, so Excel reads Bangla and ৳ correctly

            fputcsv($out, [$siteName]);
            fputcsv($out, [$title]);
            fputcsv($out, [$service->describeFilters($filters)]);
            fputcsv($out, ['Generated: '.local_time(now())->format('d M Y h:i A')]);
            fputcsv($out, []);

            foreach ($data['tiles'] as [$label, $value]) {
                fputcsv($out, [$label, $value]);
            }

            foreach ($data['tables'] as $table) {
                fputcsv($out, []);
                fputcsv($out, [$table['title']]);
                fputcsv($out, array_values($table['columns']));
                foreach ($table['rows'] as $row) {
                    fputcsv($out, array_map(fn ($key) => $this->cell($row[$key] ?? ''), array_keys($table['columns'])));
                }
                if ($table['totals'] ?? null) {
                    fputcsv($out, array_map(fn ($key) => $this->cell($table['totals'][$key] ?? ''), array_keys($table['columns'])));
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Keeps names like "=cmd…" from running as a spreadsheet formula. */
    protected function cell(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '@', "\t", "\r"], true)
            || (str_starts_with($value, '-') && ! is_numeric(str_replace(',', '', $value)))
            ? "'".$value
            : $value;
    }
}
