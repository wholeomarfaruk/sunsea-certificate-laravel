<?php

namespace App\Livewire\Admin\Students;

use App\Enums\Certificate\Type;
use App\Enums\Payment\Method;
use App\Enums\Student\EnrollmentStatus;
use App\Models\EnrollmentPayment;
use App\Models\Institute;
use App\Models\Profile;
use App\Models\StudentEnrollment;
use App\Models\StudentProfile;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\Payments;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Admin → Students → View. Student details, enrollments (add / edit in a
 * modal) with their fee and payments, and the current certificates of each
 * enrollment.
 */
class StudentShow extends Component
{
    public Profile $profile;

    /* Enrollment modal */
    public bool $enrollmentModal = false;

    public ?int $enrollmentId = null;

    public string $institute_id = '';

    public string $serial_no = '';

    public string $roll_no = '';

    public string $reg_no = '';

    public string $start_date = '';

    public string $end_date = '';

    public string $enrollment_status = 'active';

    public string $fee = '';

    public string $discount = '';

    /* Payment modal */
    public bool $paymentModal = false;

    public ?int $paymentEnrollmentId = null;

    public string $amount = '';

    public string $paid_on = '';

    public string $method = 'cash';

    public string $reference = '';

    public string $note = '';

    public function mount(Profile $profile): void
    {
        abort_unless(auth()->user()->can('student.view'), 403);

        $this->profile = $profile;
    }

    protected function student(): StudentProfile
    {
        return StudentProfile::firstOrCreate(['profile_id' => $this->profile->id]);
    }

    public function addEnrollment(): void
    {
        abort_unless(auth()->user()->can('student.edit'), 403);

        $this->resetEnrollmentForm();
        $this->institute_id = (string) (Institute::where('is_active', true)->count() === 1
            ? Institute::where('is_active', true)->value('id')
            : '');
        $this->enrollmentModal = true;
    }

    public function editEnrollment(int $id): void
    {
        abort_unless(auth()->user()->can('student.edit'), 403);

        $enrollment = $this->findEnrollment($id);
        $this->resetEnrollmentForm();
        $this->enrollmentId = $enrollment->id;
        $this->institute_id = (string) $enrollment->institute_id;
        $this->serial_no = (string) $enrollment->serial_no;
        $this->roll_no = (string) $enrollment->roll_no;
        $this->reg_no = (string) $enrollment->reg_no;
        $this->start_date = (string) $enrollment->start_date?->format('Y-m-d');
        $this->end_date = (string) $enrollment->end_date?->format('Y-m-d');
        $this->enrollment_status = $enrollment->status?->value ?? 'active';
        $this->fee = (float) $enrollment->fee > 0 ? (string) (float) $enrollment->fee : '';
        $this->discount = (float) $enrollment->discount > 0 ? (string) (float) $enrollment->discount : '';
        $this->enrollmentModal = true;
    }

    public function saveEnrollment(): void
    {
        abort_unless(auth()->user()->can('student.edit'), 403);

        $validated = $this->validate([
            'institute_id' => ['nullable', 'integer', 'exists:institutes,id'],
            'serial_no' => ['nullable', 'string', 'max:255'],
            'roll_no' => ['nullable', 'string', 'max:255'],
            'reg_no' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => array_filter(['nullable', 'date', $this->start_date !== '' ? 'after_or_equal:start_date' : null]),
            'enrollment_status' => ['required', Rule::in(EnrollmentStatus::values())],
            ...(Payments::canEditFee() ? [
                'fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
                'discount' => ['nullable', 'numeric', 'min:0', 'lte:fee'],
            ] : []),
        ], [
            'discount.lte' => 'The discount cannot be more than the course fee.',
        ], [
            'institute_id' => 'institute',
            'serial_no' => 'serial number',
            'roll_no' => 'roll number',
            'reg_no' => 'registration number',
            'enrollment_status' => 'status',
        ]);

        $data = [
            'institute_id' => $validated['institute_id'] ?: null,
            'serial_no' => trim($this->serial_no) ?: null,
            'roll_no' => trim($this->roll_no) ?: null,
            'reg_no' => trim($this->reg_no) ?: null,
            'start_date' => $this->start_date ?: null,
            'end_date' => $this->end_date ?: null,
            'status' => $this->enrollment_status,
        ];

        // Fee and discount change only for users who may collect payments while
        // payments are on; otherwise the stored values are kept as they are.
        DB::transaction(function () use ($data) {
            $enrollment = $this->enrollmentId
                ? tap($this->findEnrollment($this->enrollmentId))->update($data)
                : $this->student()->enrollments()->create($data);

            if (Payments::canEditFee()) {
                app(PaymentService::class)->setFee($enrollment, (float) $this->fee, (float) $this->discount);
            }
        });
        $message = $this->enrollmentId ? 'Enrollment updated' : 'Enrollment added';

        $this->enrollmentModal = false;
        $this->resetEnrollmentForm();
        $this->dispatch('toast', ['type' => 'success', 'message' => $message]);
    }

    public function deleteEnrollment(int $id): void
    {
        abort_unless(auth()->user()->can('student.edit'), 403);

        $enrollment = $this->findEnrollment($id);
        if ($enrollment->certificates()->exists() || $enrollment->payments()->exists()) {
            $this->dispatch('toast', ['type' => 'error', 'message' => 'This enrollment has certificates or payments and cannot be deleted.']);

            return;
        }

        $enrollment->delete();
        $this->dispatch('toast', ['type' => 'success', 'message' => 'Enrollment deleted']);
    }

    /* ───────────────────────── Payments ───────────────────────── */

    public function collectPayment(int $enrollmentId): void
    {
        abort_unless(Payments::enabled() && auth()->user()->can('payment.collect'), 403);

        $enrollment = $this->findEnrollment($enrollmentId);
        $this->resetPaymentForm();
        $this->paymentEnrollmentId = $enrollment->id;
        $this->amount = $enrollment->due() > 0 ? (string) $enrollment->due() : '';
        $this->paid_on = local_time(now())->format('Y-m-d');
        $this->paymentModal = true;
    }

    public function savePayment(PaymentService $payments): void
    {
        abort_unless(Payments::enabled() && auth()->user()->can('payment.collect'), 403);

        $this->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'paid_on' => ['required', 'date', 'before_or_equal:'.local_time(now())->format('Y-m-d')],
            'method' => ['required', Rule::in(Method::values())],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'paid_on.before_or_equal' => 'The payment date cannot be in the future.',
        ], [
            'paid_on' => 'payment date',
        ]);

        $payment = $payments->collect($this->findEnrollment((int) $this->paymentEnrollmentId), [
            'amount' => $this->amount,
            'paid_on' => $this->paid_on,
            'method' => $this->method,
            'reference' => $this->reference,
            'note' => $this->note,
        ]);

        $this->paymentModal = false;
        $this->resetPaymentForm();
        $this->dispatch('toast', ['type' => 'success', 'message' => Money::format($payment->amount).' collected · '.$payment->receipt_no]);
    }

    public function voidPayment(int $paymentId, PaymentService $payments): void
    {
        abort_unless(Payments::enabled() && auth()->user()->can('payment.delete'), 403);

        $payment = EnrollmentPayment::whereHas('enrollment.student', fn ($q) => $q->where('profile_id', $this->profile->id))
            ->findOrFail($paymentId);
        $payments->void($payment);

        $this->dispatch('toast', ['type' => 'success', 'message' => "Payment {$payment->receipt_no} voided"]);
    }

    protected function resetPaymentForm(): void
    {
        $this->reset(['paymentEnrollmentId', 'amount', 'paid_on', 'method', 'reference', 'note']);
        $this->resetValidation();
    }

    protected function findEnrollment(int $id): StudentEnrollment
    {
        return StudentEnrollment::whereHas('student', fn ($q) => $q->where('profile_id', $this->profile->id))
            ->findOrFail($id);
    }

    protected function resetEnrollmentForm(): void
    {
        $this->reset(['enrollmentId', 'institute_id', 'serial_no', 'roll_no', 'reg_no', 'start_date', 'end_date', 'enrollment_status', 'fee', 'discount']);
        $this->resetValidation();
    }

    public function render(): mixed
    {
        $this->profile->load(['types', 'avatar', 'user']);
        $student = $this->profile->student()->first();

        $enrollments = $student
            ? $student->enrollments()
                ->with([
                    'institute', 'currentCertificates.course', 'currentCertificates.template',
                    'payments' => fn ($q) => $q->with('receiver:id,name')->orderByDesc('paid_on')->orderByDesc('id'),
                ])
                ->withCount('certificates')
                ->latest()
                ->get()
            : collect();

        return view('livewire.admin.students.student-show', [
            'student' => $student,
            'studentNo' => $this->profile->codeFor(StudentProfile::PROFILE_TYPE),
            'enrollments' => $enrollments,
            'institutes' => Institute::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', (int) $this->institute_id))
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'enrollmentStatuses' => EnrollmentStatus::cases(),
            'certificateTypes' => Type::cases(),
            'paymentMethods' => Method::cases(),
            'paymentsEnabled' => Payments::enabled(),
            'canEditFee' => Payments::canEditFee(),
            'paymentEnrollment' => $this->paymentEnrollmentId ? $enrollments->firstWhere('id', $this->paymentEnrollmentId) : null,
        ])->layout('layouts.admin.admin');
    }
}
