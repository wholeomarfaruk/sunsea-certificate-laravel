<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student / course / certificate module.
 *
 *  student_profiles       — student-only data for a master profile (parents, ID documents)
 *  courses                — course catalogue
 *  institutes             — training institutes (name, code, registration / license no)
 *  student_enrollments    — a student's enrollment (roll, reg, serial…)
 *  certificate_templates  — per-course template for each certificate type (test / course / welder)
 *  student_certificates   — versioned certificate data for an enrollment
 *
 *  Profile 1─1 StudentProfile 1─* StudentEnrollment *─1 Institute
 *                          1─* StudentCertificate *─1 CertificateTemplate *─1 Course
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * Student-only data, extending the master profile (profiles).
         * Name, email, phone, gender, date of birth, address, photo and status
         * live on `profiles`; the 8-digit student number is the code of the
         * profile's "student" type assignment (profile_type_assignments.code).
         */
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->unique()->constrained('profiles')->restrictOnDelete();

            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('emergency_phone', 30)->nullable();

            // Identity documents
            $table->string('nid_number', 100)->nullable()->index();
            $table->string('passport_number', 100)->nullable()->index();
            $table->string('birth_certificate_number', 100)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('institutes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->nullable()->unique();     // e.g. 1167
            $table->string('registration_no', 100)->nullable();
            $table->string('license_no', 100)->nullable();

            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('logo_id')->nullable()->constrained('files')->nullOnDelete();

            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('institute_id')->nullable()->constrained('institutes')->restrictOnDelete();

            $table->string('serial_no')->nullable();
            $table->string('roll_no')->nullable();
            $table->string('reg_no')->nullable();

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->string('status', 20)->default('active')->index();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['reg_no', 'roll_no']);            // public verification lookup
            $table->index('serial_no');
        });

        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->string('type', 20);                      // App\Enums\Certificate\Type
            $table->string('name');
            $table->foreignId('background_file_id')->nullable()->constrained('files')->nullOnDelete();

            $table->json('form_schema')->nullable();         // input fields / sections; null = default for type
            $table->json('pdf_config')->nullable();          // field positions on the PDF; null = default for type
            $table->json('settings')->nullable();            // institute name, license no, signatures…

            $table->string('version', 32)->default('v1');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['course_id', 'type']);
        });

        Schema::create('student_certificates', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();                  // public verification link
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->foreignId('certificate_template_id')->nullable()->constrained('certificate_templates')->nullOnDelete();

            $table->string('type', 20);                      // App\Enums\Certificate\Type
            $table->string('status', 20)->default('draft')->index(); // App\Enums\Certificate\Status
            $table->json('data');                            // the filled certificate fields

            $table->unsignedInteger('version')->default(1);  // data revision for this enrollment + type
            $table->string('template_version', 32)->default('v1');
            $table->boolean('is_current')->default(true);

            $table->timestamp('issued_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['student_enrollment_id', 'type', 'version']);
            $table->index(['student_enrollment_id', 'type', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_certificates');
        Schema::dropIfExists('certificate_templates');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('institutes');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('student_profiles');
    }
};
