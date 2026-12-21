<?php

namespace App\Console\Commands;

use App\Enums\Certificate\Status;
use App\Enums\Certificate\Type;
use App\Enums\File\Type as FileType;
use App\Enums\Student\EnrollmentStatus;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\File;
use App\Models\FileItem;
use App\Models\Institute;
use App\Models\ProfileType;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Models\StudentProfile;
use App\Services\Media\ThumbnailService;
use App\Services\ProfileService;
use App\Support\CertificateSchema;
use App\Support\Import\SqlDump;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Brings the old Sunsea certificate site's data (its .sql backup) into this
 * project.
 *
 * The old `students` table holds one row per student + course, with the test
 * certificate and the course certificate mixed in the same row. Here it is
 * split into:
 *
 *   students             one per person (same name + phone + date of birth)
 *                        → profiles + student_profiles
 *   enrollments          one per old row (serial, roll, reg, session)
 *   test certificates    every old row (test date, marks, grade…)
 *   course certificates  old rows with a course issue date or session
 *
 * Certificate data is copied exactly as the old site stored it, so the
 * verification page shows the same text as before.
 *
 *   php artisan sunsea:old-data export            separate backup files (CSV + JSON)
 *   php artisan sunsea:old-data import --dry-run  check everything, save nothing
 *   php artisan sunsea:old-data import            save to the database
 */
class OldSunseaData extends Command
{
    protected $signature = 'sunsea:old-data
        {action : export or import}
        {--file=database/old_sunsea_certificate_data.sql : The old site\'s .sql backup}
        {--photos=storage/app/old-sunsea/photos : Folder with the old upload/student photos; each one used is added to the media library}
        {--institute=Sunsea Technical Training Centre : The one institute (name or id) every imported enrollment belongs to}
        {--out=storage/app/old-sunsea/export : Where export writes the backup files}
        {--dry-run : Import inside a transaction and roll it back; no files are copied}';

    protected $description = 'Export or import the old Sunsea site\'s `students` table (students, test and course certificates)';

    protected array $stats = [];

    protected array $warnings = [];

    /** Rows given new registration + roll numbers. */
    protected array $renumbered = [];

    /** @var array{roll_no: array, reg_no: array}|null numbers already in use */
    protected ?array $taken = null;

    public function handle(): int
    {
        $this->stats = $this->warnings = $this->renumbered = [];
        $this->taken = null;

        // Only the old `students` table is used; its `certificate` (settings)
        // and `user` tables are set up fresh in this project.
        $rows = (new SqlDump($this->path('file')))->rows('students');

        $this->info(count($rows).' old student rows read.');

        return match ($this->argument('action')) {
            'export' => $this->export($rows),
            'import' => $this->import($rows),
            default => tap(self::FAILURE, fn () => $this->error('Action must be "export" or "import".')),
        };
    }

    /* ═══════════════════════════ Split ═══════════════════════════ */

    /** Same person = same name, phone and date of birth. */
    protected function personKey(array $row): string
    {
        return Str::upper(preg_replace('/\s+/', ' ', (string) $row['full_name'])).'|'.$row['phone'].'|'.$row['dob'];
    }

    /** @return array<string, array> person key => student */
    protected function students(array $rows): array
    {
        $students = [];
        foreach ($rows as $row) {
            $key = $this->personKey($row);
            $students[$key] ??= ['key' => $key, 'old_ids' => []];
            // The latest row wins for the student's own details.
            $students[$key] = [
                'key' => $key,
                'full_name' => $row['full_name'],
                'father_name' => $row['father_name'],
                'mother_name' => $row['mother_name'],
                'dob' => $row['dob'],
                'gender' => $row['gender'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'address' => $row['address'],
                'photo' => $row['photo'],
                'old_ids' => [...$students[$key]['old_ids'], $row['id']],
            ];
        }

        return $students;
    }

    /** Test certificate fields (resources/certificate-templates/test). */
    protected function testData(array $row): array
    {
        return $this->filled([
            'student_name' => $row['full_name'],
            'father_name' => $row['father_name'],
            'mother_name' => $row['mother_name'],
            'course_name' => $row['course_name'],
            'institute_name' => $row['institute_name'],
            'institute_code' => $row['institute_code'],
            'serial_no' => $row['serial_no'],
            'roll_no' => $row['roll_no'],
            'reg_no' => $row['reg_no'],
            'test_date' => $row['test_date'],
            'issue_date' => $row['test_issue_date'],
            'grade' => $row['grade'],
            'written_mark' => $row['written_mark'],
            'practical_mark' => $row['practical_mark'],
            'viva_mark' => $row['viva_mark'],
            'total_mark' => $row['total_mark'],
            'recommendation' => $row['recommendation'],
        ]);
    }

    /** Course certificate fields (resources/certificate-templates/course). */
    protected function courseData(array $row): array
    {
        return $this->filled([
            'student_name' => $row['full_name'],
            'father_name' => $row['father_name'],
            'mother_name' => $row['mother_name'],
            'course_name' => $row['course_name'],
            'session_start' => $row['session_start'],
            'session_end' => $row['session_end'],
            'institute_name' => $row['institute_name'],
            'institute_code' => $row['institute_code'],
            'serial_no' => $row['serial_no'],
            'roll_no' => $row['roll_no'],
            'reg_no' => $row['reg_no'],
            'issue_date' => $row['course_issue_date'],
            'grade' => $row['grade'],
            'recommendation' => $row['recommendation'],
        ]);
    }

    protected function filled(array $data): array
    {
        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }

    /* ═══════════════════════════ Export ═══════════════════════════ */

    protected function export(array $rows): int
    {
        $dir = $this->path('out');
        if (! is_dir($dir) && ! mkdir($dir, 0775, true)) {
            $this->error("Cannot create {$dir}");

            return self::FAILURE;
        }

        $students = array_values(array_map(
            fn ($s) => ['old_ids' => implode(' ', $s['old_ids'])] + array_diff_key($s, ['old_ids' => 1, 'key' => 1]),
            $this->students($rows)
        ));

        $enrollment = fn ($row) => [
            'old_id' => $row['id'],
            'student_email' => $row['email'],
            'student_phone' => $row['phone'],
        ];

        $test = array_map(fn ($row) => $enrollment($row) + $this->testData($row), $rows);
        // Like the old site, every student has a course certificate (dates blank where the old data had none).
        $course = array_map(
            fn ($row) => $enrollment($row) + $this->courseData($row) + ['session_start' => null, 'session_end' => null, 'issue_date' => null],
            $rows
        );

        $this->writeFiles($dir, 'students', $students);
        $this->writeFiles($dir, 'test_certificates', $test);
        $this->writeFiles($dir, 'course_certificates', $course);

        $this->table(['File', 'Rows'], [
            ['students.csv / .json', count($students)],
            ['test_certificates.csv / .json', count($test)],
            ['course_certificates.csv / .json', count($course)],
        ]);
        $this->info("Written to {$dir}");

        return self::SUCCESS;
    }

    protected function writeFiles(string $dir, string $name, array $rows): void
    {
        file_put_contents("{$dir}/{$name}.json", json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $columns = [];
        foreach ($rows as $row) {
            $columns += array_fill_keys(array_keys($row), true);
        }
        $columns = array_keys($columns);

        $out = fopen("{$dir}/{$name}.csv", 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bangla / symbols correctly
        fputcsv($out, $columns, escape: '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($c) => $row[$c] ?? '', $columns), escape: '');
        }
        fclose($out);
    }

    /* ═══════════════════════════ Import ═══════════════════════════ */

    protected function import(array $rows): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $photos = rtrim($this->path('photos'), '/\\');

        if (! is_dir($photos)) {
            $this->warn("Photo folder not found: {$photos} — students will be imported without photos.");
        }

        // Every enrollment gets the same institute. Each certificate still
        // keeps the institute name / code the old site printed on it.
        $institute = $this->institute((string) $this->option('institute'));
        if (! $institute) {
            $this->error("Institute \"{$this->option('institute')}\" not found. Add it under Institutes first, or pass --institute=<name or id>.");

            return self::FAILURE;
        }
        $this->info("Institute for all enrollments: {$institute->name} (#{$institute->id})");

        DB::beginTransaction();

        try {
            $templates = [
                Type::TEST->value => CertificateTemplate::for(Type::TEST),
                Type::COURSE->value => CertificateTemplate::for(Type::COURSE),
            ];

            $studentType = ProfileType::where('slug', StudentProfile::PROFILE_TYPE)->firstOrFail();
            $profiles = [];
            $pairs = [];
            $bar = $this->output->createProgressBar(count($rows));

            foreach ($rows as $row) {
                $bar->advance();

                // A later row with the registration + roll of an earlier one
                // (a different student) gets new numbers; the earlier keeps them.
                $pair = $row['reg_no'].'|'.$row['roll_no'];
                $earlier = $pairs[$pair] ?? null;
                $pairs[$pair] ??= $row;

                if ($imported = $this->alreadyImported($row)) {
                    $this->count('rows already imported (skipped)');
                    $this->addMissingCourseCertificate($imported, $row, $templates);
                    continue;
                }

                if ($earlier) {
                    $row = $this->renumber($row, $earlier, $rows);
                }

                $key = $this->personKey($row);
                $student = $profiles[$key] ??= $this->student($row, $studentType, $photos, $dryRun);

                $enrollment = StudentEnrollment::create([
                    'student_profile_id' => $student->id,
                    'institute_id' => $institute->id,
                    'serial_no' => $row['serial_no'],
                    'roll_no' => $row['roll_no'],
                    'reg_no' => $row['reg_no'],
                    'start_date' => $row['session_start'],
                    'end_date' => $row['session_end'],
                    'status' => EnrollmentStatus::COMPLETED,
                ]);
                $this->count('enrollments');

                $course = $this->course($row['course_name'], $templates);

                $this->certificate($enrollment, $templates[Type::TEST->value], $course, $this->testData($row), $row['test_issue_date'] ?? $row['test_date']);
                $this->count('test certificates');

                // The old site printed a course certificate for every student.
                $this->certificate($enrollment, $templates[Type::COURSE->value], $course, $this->courseData($row), $row['course_issue_date'] ?? $row['session_end']);
                $this->count('course certificates');
            }

            $bar->finish();
            $this->newLine(2);

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Import stopped, nothing was saved: '.$e->getMessage());
            $this->line($e->getFile().':'.$e->getLine());

            return self::FAILURE;
        }

        $this->table(['', 'Count'], collect($this->stats)->map(fn ($n, $label) => [$label, $n])->values()->all());
        $this->reportRenumbered($dryRun);
        foreach (array_unique($this->warnings) as $warning) {
            $this->warn($warning);
        }

        $this->info($dryRun ? 'Dry run: everything checked, nothing saved.' : 'Import finished.');

        return self::SUCCESS;
    }

    /** An option's folder / file: absolute as given, otherwise inside the project. */
    protected function path(string $option): string
    {
        $path = (string) $this->option($option);

        return preg_match('#^([a-zA-Z]:[\\\\/]|[\\\\/])#', $path) ? $path : base_path($path);
    }

    protected function count(string $label, int $by = 1): void
    {
        $this->stats[$label] = ($this->stats[$label] ?? 0) + $by;
    }

    /** An institute of this project by id, or by name (case and extra spaces ignored). */
    protected function institute(string $value): ?Institute
    {
        $value = trim($value);

        if (ctype_digit($value) && ($institute = Institute::find((int) $value))) {
            return $institute;
        }

        return Institute::query()
            ->whereRaw('UPPER(name) = ?', [Str::upper(preg_replace('/\s+/', ' ', $value))])
            ->first();
    }

    /** Serial + name identify an old row (unique in the old data), even after renumbering. */
    protected function alreadyImported(array $row): ?StudentEnrollment
    {
        return StudentEnrollment::query()
            ->where('serial_no', $row['serial_no'])
            ->whereHas('student.profile', fn ($q) => $q->where('display_name', $row['full_name']))
            ->first();
    }

    /**
     * An earlier import made course certificates only for rows with course
     * dates; this adds the missing one. Its numbers are the enrollment's
     * (a renumbered student keeps the new ones). One deleted by hand is not
     * brought back.
     */
    protected function addMissingCourseCertificate(StudentEnrollment $enrollment, array $row, array $templates): void
    {
        $exists = StudentCertificate::withTrashed()
            ->where('student_enrollment_id', $enrollment->id)
            ->where('type', Type::COURSE->value)
            ->exists();

        if ($exists) {
            return;
        }

        $row = ['roll_no' => $enrollment->roll_no, 'reg_no' => $enrollment->reg_no] + $row;
        $courseId = StudentCertificate::where('student_enrollment_id', $enrollment->id)->value('course_id');
        $course = ($courseId ? Course::withTrashed()->find($courseId) : null) ?? $this->course($row['course_name'], $templates);

        $this->certificate($enrollment, $templates[Type::COURSE->value], $course, $this->courseData($row), $row['course_issue_date'] ?? $row['session_end']);
        $this->count('course certificates added to earlier import');
    }

    /** Finds the student (from an earlier run) or creates profile + student profile. */
    protected function student(array $row, ProfileType $studentType, string $photos, bool $dryRun): StudentProfile
    {
        $existing = StudentProfile::query()
            ->whereHas('profile', fn ($q) => $q
                ->where('display_name', $row['full_name'])
                ->where('phone', $row['phone'])
                ->when(
                    $row['dob'],
                    fn ($q, $dob) => $q->whereDate('date_of_birth', $dob),
                    fn ($q) => $q->whereNull('date_of_birth')
                ))
            ->first();

        if ($existing) {
            return $existing;
        }

        $avatarId = null;
        if (filled($row['photo'])) {
            $path = "{$photos}/{$row['photo']}";
            if (is_file($path)) {
                $avatarId = $dryRun ? null : $this->storeImage($path);
                $this->count('photos found');
            } else {
                $this->count('photos missing');
            }
        }

        $profile = app(ProfileService::class)->create([
            'kind' => 'individual',
            'display_name' => $row['full_name'],
            'first_name' => $row['full_name'],
            'gender' => match ($row['gender']) {
                'male', 'female' => $row['gender'],
                'others' => 'other',
                default => null,
            },
            'date_of_birth' => $row['dob'],
            'email' => $row['email'],
            'country_code' => filled($row['phone']) ? default_phone_code() : null,
            'phone' => $row['phone'],
            'address_line_1' => $row['address'],
            'avatar_id' => $avatarId,
            'status' => 'active',
        ], [$studentType->id => []]);

        $this->count('students');

        return StudentProfile::create([
            'profile_id' => $profile->id,
            'father_name' => $row['father_name'],
            'mother_name' => $row['mother_name'],
        ]);
    }

    /** One course per name, ignoring case and extra spaces ("PIPE &  FITTER" = "PIPE & FITTER"). */
    protected function course(string $name, array $templates): Course
    {
        $clean = Str::upper(preg_replace('/\s+/', ' ', trim($name)));

        $course = Course::withTrashed()->whereRaw('UPPER(name) = ?', [$clean])->first();

        if (! $course) {
            $course = Course::create(['name' => $clean, 'is_active' => true]);
            $this->count('courses created');
        } elseif ($course->trashed()) {
            $course->restore();
        }

        foreach ($templates as $template) {
            $template->courses()->syncWithoutDetaching([$course->id]);
        }

        return $course;
    }

    protected function certificate(StudentEnrollment $enrollment, CertificateTemplate $template, Course $course, array $data, ?string $issuedAt): void
    {
        StudentCertificate::create([
            'student_enrollment_id' => $enrollment->id,
            'course_id' => $course->id,
            'certificate_template_id' => $template->id,
            'type' => $template->type,
            'status' => Status::ISSUED,
            'data' => $data,
            'version' => 1,
            'template_version' => CertificateSchema::resolve($template->type),
            'is_current' => true,
            'issued_at' => $issuedAt ? Carbon::parse($issuedAt) : null,
        ]);
    }

    /**
     * Registers an image the way uploads are stored (File + original + thumbnail).
     * A photo already in public storage (storage/app/public/uploads) is used
     * where it is; one from anywhere else is copied into uploads/.
     */
    protected function storeImage(string $path): int
    {
        $name = basename($path);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        $public = str_replace('\\', '/', realpath(storage_path('app/public')) ?: storage_path('app/public'));
        $real = str_replace('\\', '/', realpath($path) ?: $path);

        if (str_starts_with($real, $public.'/')) {
            $target = substr($real, strlen($public) + 1);

            // Already registered by an earlier run.
            if ($existing = FileItem::where('path', $target)->where('type', 'original')->value('file_id')) {
                return $existing;
            }
        } else {
            $target = 'uploads/'.uniqid().'-'.$name;
            is_dir(storage_path('app/public/uploads')) || mkdir(storage_path('app/public/uploads'), 0775, true);
            copy($path, storage_path('app/public/'.$target));
        }

        $file = File::create([
            'name' => $name,
            'type' => FileType::fromExtension($extension),
            'extension' => $extension,
        ]);

        FileItem::create([
            'file_id' => $file->id,
            'type' => 'original',
            'size' => filesize($path),
            'path' => $target,
        ]);

        if (FileType::fromExtension($extension) === FileType::IMAGE) {
            app(ThumbnailService::class)->generate($file);
        }

        return $file->id;
    }

    /**
     * New registration + roll numbers for a row: the old numbers counted up
     * until neither is used by any old row or any enrollment in this project.
     */
    protected function renumber(array $row, array $earlier, array $rows): array
    {
        $taken = &$this->taken;
        $taken ??= [
            'roll_no' => array_flip(array_column($rows, 'roll_no')),
            'reg_no' => array_flip(array_column($rows, 'reg_no')),
        ];

        $new = $row;
        foreach (['roll_no', 'reg_no'] as $column) {
            $base = (string) $row[$column];
            $step = 0;
            do {
                $step++;
                $number = ctype_digit($base) ? (string) ((int) $base + $step) : "{$base}-{$step}";
            } while (isset($taken[$column][$number])
                || StudentEnrollment::withTrashed()->where($column, $number)->exists());

            $taken[$column][$number] = true;
            $new[$column] = $number;
        }

        $this->renumbered[] = [
            'old_id' => $row['id'],
            'name' => $row['full_name'],
            'course' => $row['course_name'],
            'old_reg_no' => $row['reg_no'],
            'old_roll_no' => $row['roll_no'],
            'new_reg_no' => $new['reg_no'],
            'new_roll_no' => $new['roll_no'],
            'keeps_old_numbers' => "#{$earlier['id']} {$earlier['full_name']}",
        ];
        $this->count('students given new reg + roll');

        return $new;
    }

    protected function reportRenumbered(bool $dryRun): void
    {
        if (! $this->renumbered) {
            return;
        }

        $this->warn('These students shared a registration + roll number with an earlier student. The earlier one keeps it; these get new numbers (print them new certificates):');
        $this->table(
            ['Old id', 'Name', 'Course', 'Old reg', 'Old roll', 'New reg', 'New roll', 'Old numbers stay with'],
            array_map('array_values', $this->renumbered)
        );

        if (! $dryRun) {
            $dir = $this->path('out');
            is_dir($dir) || mkdir($dir, 0775, true);
            $this->writeFiles($dir, 'renumbered_students', $this->renumbered);
            $this->info("List saved to {$dir}/renumbered_students.csv");
        }
    }
}
