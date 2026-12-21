<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An enrollment is for a course. Existing enrollments get the course of their
 * oldest certificate that has one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->after('institute_id')->constrained('courses')->restrictOnDelete();
        });

        DB::table('student_certificates')
            ->whereNotNull('course_id')
            ->orderBy('id')
            ->get(['student_enrollment_id', 'course_id'])
            ->unique('student_enrollment_id')
            ->each(fn ($row) => DB::table('student_enrollments')
                ->where('id', $row->student_enrollment_id)
                ->whereNull('course_id')
                ->update(['course_id' => $row->course_id]));
    }

    public function down(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
        });
    }
};
