<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\Certificate\Type;
use App\Enums\Student\EnrollmentStatus;
use App\Models\Course;
use App\Models\Institute;
use App\Services\ReportService;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Certificates → Reports. Pick a report, set the filters, read the
 * figures or download them as CSV (ReportExportController builds the same
 * report). Fee reports need payment.view and the payment system switched on.
 */
class Reports extends Component
{
    use WithPagination;

    public const PER_PAGE = 50;

    #[Url(except: 'overview')]
    public string $report = 'overview';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $institute = '';

    #[Url(except: '')]
    public string $course = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        abort_unless(ReportService::available(), 403);

        if (! array_key_exists($this->report, ReportService::available())) {
            $this->report = 'overview';
        }
    }

    public function updating($property): void
    {
        if (in_array($property, ['from', 'to', 'institute', 'course', 'type', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function setReport(string $report): void
    {
        $this->report = array_key_exists($report, ReportService::available()) ? $report : 'overview';
        $this->resetPage();
    }

    /** Quick periods: this month, last month, this year, last 30 days. */
    public function setPeriod(string $period): void
    {
        $now = local_time(now())->toImmutable();

        [$from, $to] = match ($period) {
            'this_month' => [$now->startOfMonth(), $now],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'last_30' => [$now->subDays(29), $now],
            'this_year' => [$now->startOfYear(), $now],
            default => [null, null],
        };

        $this->from = $from?->format('Y-m-d') ?? '';
        $this->to = $to?->format('Y-m-d') ?? '';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['from', 'to', 'institute', 'course', 'type', 'status']);
        $this->resetPage();
    }

    public function filters(): array
    {
        return array_filter([
            'from' => $this->from, 'to' => $this->to, 'institute' => $this->institute,
            'course' => $this->course, 'type' => $this->type, 'status' => $this->status,
        ], fn ($v) => $v !== '');
    }

    /** Which filters a report uses. */
    public static function filtersFor(string $report): array
    {
        return match ($report) {
            'overview' => ['period', 'institute', 'course'],
            'enrollments' => ['period', 'institute', 'course', 'status'],
            'courses' => ['period', 'institute', 'course', 'status'],
            'certificates' => ['period', 'institute', 'course', 'type'],
            'pending' => ['period', 'institute', 'course', 'type'],
            'results' => ['period', 'institute', 'course'],
            'collections' => ['period', 'institute', 'course'],
            'dues' => ['period', 'institute', 'course'],
            default => ['period'],
        };
    }

    public function render(): mixed
    {
        $reports = ReportService::available();
        abort_unless($reports, 403);

        $data = app(ReportService::class)->build($this->report, $this->filters());

        // Long tables are shown a page at a time (the CSV has every row).
        foreach ($data['tables'] as $i => $table) {
            if ($table['paginate'] ?? false) {
                $page = max(1, (int) $this->getPage());
                $data['tables'][$i]['paginator'] = new LengthAwarePaginator(
                    array_slice($table['rows'], ($page - 1) * self::PER_PAGE, self::PER_PAGE),
                    count($table['rows']),
                    self::PER_PAGE,
                    $page,
                );
            }
        }

        return view('livewire.admin.reports.reports', [
            'reports' => $reports,
            'meta' => $reports[$this->report],
            'data' => $data,
            'uses' => self::filtersFor($this->report),
            'institutes' => Institute::orderBy('name')->get(['id', 'name']),
            'courses' => Course::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'types' => Type::cases(),
            'statuses' => EnrollmentStatus::cases(),
            'exportUrl' => route('admin.reports.export', ['report' => $this->report] + $this->filters()),
            'filterText' => app(ReportService::class)->describeFilters($this->filters()),
        ])->layout('layouts.admin.admin');
    }
}
