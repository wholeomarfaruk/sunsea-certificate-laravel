<?php

namespace App\Livewire\Admin\Certificates;

use App\Enums\Certificate\Status;
use App\Enums\Certificate\Type;
use App\Models\Course;
use App\Models\StudentCertificate;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin → Certificates. Current version of every certificate, with status tabs and filters. */
class CertificateList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $course = '';

    #[Url(except: '')]
    public string $search = '';

    public function updating($property): void
    {
        if (in_array($property, ['status', 'type', 'course', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['type', 'course', 'search']);
        $this->resetPage();
    }

    /** Current certificates, filtered by everything except the status tab. */
    protected function filtered(): Builder
    {
        $term = trim($this->search);

        return StudentCertificate::query()
            ->current()
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when($this->course !== '', fn ($q) => $q->where('course_id', (int) $this->course))
            ->when($term !== '', fn ($q) => $q->whereHas('enrollment', fn (Builder $e) => $e
                ->where('roll_no', 'LIKE', "%{$term}%")
                ->orWhere('reg_no', 'LIKE', "%{$term}%")
                ->orWhere('serial_no', 'LIKE', "%{$term}%")
                ->orWhereHas('student', fn (Builder $s) => $s
                    ->whereHas('profile', fn (Builder $p) => $p->search($term)))));
    }

    public function render(): mixed
    {
        abort_unless(auth()->user()->can('certificate.view'), 403);

        $counts = $this->filtered()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $certificates = $this->filtered()
            ->with(['enrollment.student.profile.types', 'enrollment.student.profile.avatar', 'course'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest('updated_at')
            ->paginate(20);

        return view('livewire.admin.certificates.certificate-list', [
            'certificates' => $certificates,
            'counts' => $counts,
            'statuses' => Status::cases(),
            'types' => Type::cases(),
            'courses' => Course::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
        ])->layout('layouts.admin.admin');
    }
}
