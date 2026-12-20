<?php

namespace App\Services;

use App\Enums\Certificate\Status;
use App\Enums\Certificate\Type;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Support\CertificateSchema;
use Illuminate\Support\Facades\DB;

/**
 * Certificates of an enrollment: one per (enrollment, type), edited in place
 * whatever its status (changes are kept in the activity log).
 *
 * Versioning belongs to the design, not the data: each certificate stores the
 * template version it uses (template_version, see CertificateSchema). New
 * certificates get the latest version; existing ones keep theirs until they
 * are moved to a newer one.
 *
 * Rows with is_current = false are old versions from before this rule.
 */
class CertificateService
{
    public function current(StudentEnrollment $enrollment, Type $type): ?StudentCertificate
    {
        return $enrollment->certificates()
            ->where('type', $type->value)
            ->where('is_current', true)
            ->latest('version')
            ->first();
    }

    /**
     * Values for schema fields that can be filled from the student, the
     * enrollment and the course: [field name => value].
     */
    public function autofill(StudentEnrollment $enrollment, CertificateTemplate $template, ?Course $course = null, ?string $version = null): array
    {
        $enrollment->loadMissing('student.profile', 'institute');
        $student = $enrollment->student;
        $profile = $student?->profile;

        $sources = [
            'student.full_name' => $profile?->display_name,
            'student.father_name' => $student?->father_name,
            'student.mother_name' => $student?->mother_name,
            'student.dob' => $profile?->date_of_birth?->format('Y-m-d'),
            'student.email' => $profile?->email,
            'student.phone' => $profile?->fullPhone(),
            'student.gender' => $profile?->gender,
            'student.address' => $profile?->address_line_1,
            'student.passport_number' => $student?->passport_number,
            'student.nid_number' => $student?->nid_number,
            'student.birth_certificate_number' => $student?->birth_certificate_number,
            'student.photo' => $profile?->avatar_id,
            'session.course_name' => $course?->name,
            'session.session_start' => $enrollment->start_date?->format('Y-m-d'),
            'session.session_end' => $enrollment->end_date?->format('Y-m-d'),
            'session.institute_name' => $enrollment->institute?->name,
            'session.institute_code' => $enrollment->institute?->code,
        ];

        // Fields without a source but named like an enrollment number.
        $byName = [
            'serial_no' => $enrollment->serial_no,
            'roll_no' => $enrollment->roll_no,
            'reg_no' => $enrollment->reg_no,
        ];

        $values = [];
        foreach (CertificateSchema::fields(CertificateSchema::form($template->type, $version)) as $name => $field) {
            $value = isset($field['source']) ? ($sources[$field['source']] ?? null) : ($byName[$name] ?? null);
            if (filled($value)) {
                $values[$name] = (string) $value;
            }
        }

        return $values;
    }

    /**
     * Save certificate data. Updates the enrollment's certificate of this type
     * in place (any status), or creates it as a draft. $version is the template
     * version the data was entered against (default: the latest).
     */
    public function save(StudentEnrollment $enrollment, CertificateTemplate $template, Course $course, array $data, ?string $version = null): StudentCertificate
    {
        return DB::transaction(function () use ($enrollment, $template, $course, $data, $version) {
            $attributes = [
                'course_id' => $course->id,
                'certificate_template_id' => $template->id,
                'data' => $data,
                'template_version' => CertificateSchema::resolve($template->type, $version),
            ];

            if ($current = $this->current($enrollment, $template->type)) {
                $current->update($attributes);

                return $current;
            }

            // Number after any old versions left from before in-place editing.
            $version = (int) StudentCertificate::withTrashed()
                ->where('student_enrollment_id', $enrollment->id)
                ->where('type', $template->type->value)
                ->max('version') + 1;

            return $enrollment->certificates()->create($attributes + [
                'type' => $template->type,
                'status' => Status::DRAFT,
                'version' => $version,
                'is_current' => true,
            ]);
        });
    }

    public function issue(StudentCertificate $certificate): void
    {
        $certificate->update([
            'status' => Status::ISSUED,
            'issued_at' => now(),
            'issued_by' => auth()->id(),
        ]);
    }

    public function void(StudentCertificate $certificate): void
    {
        $certificate->update(['status' => Status::VOID]);
    }
}
