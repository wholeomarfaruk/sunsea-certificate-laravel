<?php

namespace App\Livewire\Admin\Students;

use App\Enums\Certificate\Type;
use App\Enums\Payment\Method;
use App\Enums\Payment\TransactionType as T;
use App\Enums\Student\EnrollmentStatus;
use App\Models\Course;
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
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Admin → Students → View. Student details, enrollments (add / edit in a
 * modal) with their fees, payments and refunds, and the current certificates
 * of each enrollment.
 *
 * Money is kept as transactions (see TransactionType and PaymentService):
 * a new enrollment's course fee and discount become Course Fee and Discount
 * entries; cancelling asks whether the due is kept or closed, and can record
 * a refund request.
 */
class StudentShow extends Component
{
    public Profile $profile;

    /* Enrollment modal */
    public bool $enrollmentModal = false;

    public ?int $enrollmentId = null;

    public string $institute_id = '';

    public string $course_id = '';

    public string $serial_no = '';

    public string $roll_no = '';

    public string $reg_no = '';

    public string $start_date = '';

    public string $end_date = '';

    public string $enrollment_status = 'active';

    /* Course fee and discount: only when adding an enrollment */
    public string $fee = '';

    public string $discount = '';

    /* On cancelling: keep the due or close it, and an optional refund request */
    public string $cancel_due = 'keep';

    public string $refund_amount = '';

    /* Transaction modal (fee, discount, receipt, close due, refunds) */
    public bool $paymentModal = false;

    public ?int $paymentEnrollmentId = null;

    public string $txType = 'receipt';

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
        $this->course_id = (string) (Course::where('is_active', true)->count() === 1
            ? Course::where('is_active', true)->value('id')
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
        $this->course_id = (string) $enrollment->course_id;
        $this->serial_no = (string) $enrollment->serial_no;
        $this->roll_no = (string) $enrollment->roll_no;
        $this->reg_no = (string) $enrollment->reg_no;
        $this->start_date = (string) $enrollment->start_date?->format('Y-m-d');
        $this->end_date = (string) $enrollment->end_date?->format('Y-m-d');
        $this->enrollment_status = $enrollment->status?->value ?? 'active';
        $this->enrollmentModal = true;
    }

    public function saveEnrollment(PaymentService $payments): void
    {
        abort_unless(auth()->user()->can('student.edit'), 403);

        $existing = $this->enrollmentId ? $this->findEnrollment($this->enrollmentId) : null;
        $wasCancelled = $existing?->isCancelled() ?? false;
        $cancelling = $this->enrollment_status === EnrollmentStatus::CANCELLED->value && ! $wasCancelled;
        $feeFields = ! $existing && Payments::canEditFee();

        $validated = $this->validate([
            'institute_id' => ['nullable', 'integer', 'exists:institutes,id'],
            // A deleted course can't be picked, but an enrollment may keep the one it has.
            'course_id' => ['nullable', 'integer', (string) $existing?->course_id === $this->course_id
                ? Rule::exists('courses', 'id')
                : Rule::exists('courses', 'id')->whereNull('deleted_at')],
            'serial_no' => ['nullable', 'string', 'max:255'],
            'roll_no' => ['nullable', 'string', 'max:255'],
            'reg_no' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => array_filter(['nullable', 'date', $this->start_date !== '' ? 'after_or_equal:start_date' : null]),
            'enrollment_status' => ['required', Rule::in(EnrollmentStatus::values())],
            ...($feeFields ? [
                'fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
                'discount' => ['nullable', 'numeric', 'min:0', 'lte:fee'],
            ] : []),
            ...($cancelling ? [
                'cancel_due' => ['required', Rule::in(['keep', 'close'])],
                'refund_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            ] : []),
        ], [
            'discount.lte' => 'The discount cannot be more than the course fee.',
        ], [
            'institute_id' => 'institute',
            'course_id' => 'course',
            'serial_no' => 'serial number',
            'roll_no' => 'roll number',
            'reg_no' => 'registration number',
            'enrollment_status' => 'status',
            'refund_amount' => 'refund amount',
        ]);

        // A closed due or refunds belong to the cancellation: void them before un-cancelling.
        if ($wasCancelled && ! $this->isCancelledStatus() && $existing->hasCancellationEntries()) {
            $this->addError('enrollment_status', 'This enrollment has a closed due or refunds. Void those entries first, then change the status.');

            return;
        }

        $data = [
            'institute_id' => $validated['institute_id'] ?: null,
            'course_id' => $validated['course_id'] ?: null,
            'serial_no' => trim($this->serial_no) ?: null,
            'roll_no' => trim($this->roll_no) ?: null,
            'reg_no' => trim($this->reg_no) ?: null,
            'start_date' => $this->start_date ?: null,
            'end_date' => $this->end_date ?: null,
            // When cancelling, the fees go in first and the status changes after them.
            'status' => $cancelling ? ($existing?->status?->value ?? EnrollmentStatus::ACTIVE->value) : $this->enrollment_status,
        ];

        $errorField = 'fee';
        try {
            DB::transaction(function () use ($existing, $data, $feeFields, $cancelling, $payments, &$errorField) {
                $enrollment = $existing
                    ? tap($existing)->update($data)
                    : $this->student()->enrollments()->create($data);

                if ($feeFields) {
                    if ((float) $this->fee > 0) {
                        $payments->record(T::COURSE_FEE, $enrollment, ['amount' => $this->fee]);
                    }
                    $errorField = 'discount';
                    if ((float) $this->discount > 0) {
                        $payments->record(T::DISCOUNT, $enrollment, ['amount' => $this->discount]);
                    }
                }

                if ($cancelling) {
                    $enrollment->update(['status' => EnrollmentStatus::CANCELLED->value]);

                    $errorField = 'cancel_due';
                    if ($this->cancel_due === 'close' && Payments::canRecord(T::ENROLLMENT_CANCELLED) && $enrollment->fresh()->due() > 0) {
                        $payments->record(T::ENROLLMENT_CANCELLED, $enrollment, ['note' => 'Due closed on cancelling']);
                    }
                    $errorField = 'refund_amount';
                    if ((float) $this->refund_amount > 0 && Payments::canRecord(T::REFUND_REQUEST)) {
                        $payments->record(T::REFUND_REQUEST, $enrollment, ['amount' => $this->refund_amount]);
                    }
                }
            });
        } catch (ValidationException $e) {
            $this->addError($errorField, collect($e->errors())->flatten()->first());

            return;
        }
        $message = $this->enrollmentId ? 'Enrollment updated' : 'Enrollment added';

        $this->enrollmentModal = false;
        $this->resetEnrollmentForm();
        $this->dispatch('toast', ['type' => 'success', 'message' => $message]);
    }

    protected function isCancelledStatus(): bool
    {
        return $this->enrollment_status === EnrollmentStatus::CANCELLED->value;
    }

    /**
     * Soft-deletes the enrollment with its transactions and certificates, so
     * they leave dues, reports and verification but stay in the database.
     */
    public function deleteEnrollment(int $id): void
    {
        abort_unless(auth()->user()->can('enrollment.delete'), 403);

        $enrollment = $this->findEnrollment($id);

        DB::transaction(function () use ($enrollment) {
            $enrollment->transactions()->get()->each->delete();
            $enrollment->certificates()->get()->each->delete();
            $enrollment->delete();
        });

        if ($this->paymentEnrollmentId === $id) {
            $this->paymentModal = false;
            $this->resetPaymentForm();
        }
        if ($this->enrollmentId === $id) {
            $this->enrollmentModal = false;
            $this->resetEnrollmentForm();
        }

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Enrollment deleted']);
    }

    /* ───────────────────────── Payments ───────────────────────── */

    /** Opens the transaction modal: receipt, a fee, discount, close due, refund request or refund. */
    public function openTransaction(int $enrollmentId, string $type): void
    {
        $type = T::tryFrom($type) ?? abort(404);
        abort_unless(Payments::canRecord($type), 403);

        $enrollment = $this->findEnrollment($enrollmentId);
        $this->resetPaymentForm();
        $this->paymentEnrollmentId = $enrollment->id;
        $this->txType = $type->value;
        $suggested = match ($type) {
            T::RECEIPT, T::ENROLLMENT_CANCELLED => $enrollment->due(),
            T::REFUND_REQUEST => $enrollment->refundable(),
            T::REFUND => $enrollment->refundPayable(),
            default => 0,
        };
        $this->amount = $suggested > 0 ? (string) $suggested : '';
        $this->paid_on = local_time(now())->format('Y-m-d');
        $this->paymentModal = true;
    }

    public function savePayment(PaymentService $payments): void
    {
        $type = T::tryFrom($this->txType) ?? abort(404);
        abort_unless(Payments::canRecord($type), 403);

        $this->validate([
            'amount' => $type === T::ENROLLMENT_CANCELLED ? ['nullable'] : ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'paid_on' => ['required', 'date', 'before_or_equal:'.local_time(now())->format('Y-m-d')],
            'method' => $type->movesMoney() ? ['required', Rule::in(Method::values())] : ['nullable'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'paid_on.before_or_equal' => 'The date cannot be in the future.',
        ], [
            'paid_on' => 'date',
        ]);

        $entry = $payments->record($type, $this->findEnrollment((int) $this->paymentEnrollmentId), [
            'amount' => $this->amount,
            'paid_on' => $this->paid_on,
            'method' => $this->method,
            'reference' => $this->reference,
            'note' => $this->note,
        ]);

        $this->paymentModal = false;
        $this->resetPaymentForm();
        $this->dispatch('toast', ['type' => 'success', 'message' => $type->label().' '.Money::format($entry->amount).' · '.$entry->trx_no]);
    }

    public function voidPayment(int $paymentId, PaymentService $payments): void
    {
        abort_unless(Payments::enabled() && auth()->user()->can('payment.delete'), 403);

        $payment = EnrollmentPayment::whereHas('enrollment.student', fn ($q) => $q->where('profile_id', $this->profile->id))
            ->findOrFail($paymentId);

        try {
            $payments->void($payment);
        } catch (ValidationException $e) {
            $this->dispatch('toast', ['type' => 'error', 'message' => collect($e->errors())->flatten()->first()]);

            return;
        }

        $this->dispatch('toast', ['type' => 'success', 'message' => "{$payment->type->label()} {$payment->trx_no} voided"]);
    }

    protected function resetPaymentForm(): void
    {
        $this->reset(['paymentEnrollmentId', 'txType', 'amount', 'paid_on', 'method', 'reference', 'note']);
        $this->resetValidation();
    }

    protected function findEnrollment(int $id): StudentEnrollment
    {
        return StudentEnrollment::whereHas('student', fn ($q) => $q->where('profile_id', $this->profile->id))
            ->findOrFail($id);
    }

    protected function resetEnrollmentForm(): void
    {
        $this->reset(['enrollmentId', 'institute_id', 'course_id', 'serial_no', 'roll_no', 'reg_no', 'start_date', 'end_date', 'enrollment_status', 'fee', 'discount', 'cancel_due', 'refund_amount']);
        $this->resetValidation();
    }

    public function render(): mixed
    {
        $this->profile->load(['types', 'avatar', 'user']);
        $student = $this->profile->student()->first();

        $enrollments = $student
            ? $student->enrollments()
                ->with([
                    'institute', 'course', 'currentCertificates.course', 'currentCertificates.template',
                    'transactions' => fn ($q) => $q->with('receiver:id,name')->orderByDesc('paid_on')->orderByDesc('id'),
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
            'courses' => Course::withTrashed()
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'))->orWhere('id', (int) $this->course_id))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),
            'enrollmentStatuses' => EnrollmentStatus::cases(),
            'certificateTypes' => Type::cases(),
            'paymentMethods' => Method::cases(),
            'feeTypes' => T::fees(),
            'paymentsEnabled' => Payments::enabled(),
            'canEditFee' => Payments::canEditFee(),
            'canCloseDue' => Payments::canRecord(T::ENROLLMENT_CANCELLED),
            'canRefund' => Payments::canRecord(T::REFUND_REQUEST),
            'paymentEnrollment' => $this->paymentEnrollmentId ? $enrollments->firstWhere('id', $this->paymentEnrollmentId) : null,
            'editingEnrollment' => $this->enrollmentId ? $enrollments->firstWhere('id', $this->enrollmentId) : null,
            'txTypeEnum' => T::tryFrom($this->txType) ?? T::RECEIPT,
        ])->layout('layouts.admin.admin');
    }
}
