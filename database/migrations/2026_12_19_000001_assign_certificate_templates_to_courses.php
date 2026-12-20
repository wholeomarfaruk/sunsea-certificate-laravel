<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Certificate templates become one row per type (test / course / welder),
 * assigned to courses through course_certificate_template. The design
 * (background, fields, PDF layout, versions) lives in
 * resources/certificate-templates/, so its columns go. Each certificate now
 * stores its own course.
 *
 * Existing data: per type, the template rows are merged into one (settings
 * combined), each old row's course is assigned to it, and certificates get
 * the course of the template they were made with.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_certificate_template', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certificate_template_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['course_id', 'certificate_template_id'], 'course_cert_template_unique');
        });

        Schema::table('student_certificates', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->after('student_enrollment_id')->constrained()->restrictOnDelete();
        });

        $this->mergeTemplatesPerType();

        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
            $table->dropForeign(['background_file_id']);
        });

        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'type']);
            $table->dropColumn(['course_id', 'background_file_id', 'form_schema', 'pdf_config', 'version']);
            $table->unique('type');
        });
    }

    protected function mergeTemplatesPerType(): void
    {
        $now = now();
        $rows = DB::table('certificate_templates')->orderBy('id')->get()->groupBy('type');

        foreach ($rows as $templates) {
            // Keep the oldest live row of the type (or the oldest, if all are trashed).
            $keep = $templates->firstWhere('deleted_at', null) ?? $templates->first();
            $settings = [];
            $active = false;

            foreach ($templates as $row) {
                $settings += json_decode($row->settings ?? '[]', true) ?: [];
                $active = $active || ($row->is_active && $row->deleted_at === null);

                if ($row->deleted_at === null) {
                    DB::table('course_certificate_template')->insertOrIgnore([
                        'course_id' => $row->course_id,
                        'certificate_template_id' => $keep->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('student_certificates')
                    ->where('certificate_template_id', $row->id)
                    ->update(['course_id' => $row->course_id, 'certificate_template_id' => $keep->id]);
            }

            DB::table('certificate_templates')->where('id', $keep->id)->update([
                'settings' => $settings ? json_encode($settings) : null,
                'is_active' => $active,
                'deleted_at' => $templates->contains('deleted_at', null) ? null : $keep->deleted_at,
            ]);
            DB::table('certificate_templates')->where('type', $keep->type)->where('id', '!=', $keep->id)->delete();
        }
    }

    public function down(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->dropUnique(['type']);
            $table->foreignId('course_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->foreignId('background_file_id')->nullable()->after('name')->constrained('files')->nullOnDelete();
            $table->json('form_schema')->nullable()->after('background_file_id');
            $table->json('pdf_config')->nullable()->after('form_schema');
            $table->string('version', 32)->default('v1')->after('settings');
        });

        // Back to one template row per (course, type).
        foreach (DB::table('certificate_templates')->get() as $template) {
            $courseIds = DB::table('course_certificate_template')->where('certificate_template_id', $template->id)->pluck('course_id');

            foreach ($courseIds as $i => $courseId) {
                $id = $template->id;
                if ($i === 0) {
                    DB::table('certificate_templates')->where('id', $id)->update(['course_id' => $courseId]);
                } else {
                    $copy = (array) $template;
                    unset($copy['id']);
                    $id = DB::table('certificate_templates')->insertGetId(['course_id' => $courseId] + $copy);
                }

                DB::table('student_certificates')
                    ->where('certificate_template_id', $template->id)
                    ->where('course_id', $courseId)
                    ->update(['certificate_template_id' => $id]);
            }
        }

        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->unique(['course_id', 'type']);
        });

        Schema::table('student_certificates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
        });

        Schema::dropIfExists('course_certificate_template');
    }
};
