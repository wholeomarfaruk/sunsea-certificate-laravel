@extends('layouts.website.verify')

@section('title', ($found ? 'Verified' : 'Not found') . ' - Sunsea Overseas Training Centre')

@push('styles')
<style>
  @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

  body { background: #eef2f7; }
  .vp, .vp * { box-sizing: border-box; }
  .vp { font-family: "Poppins", sans-serif; color: #1f2937; padding: 24px 12px 32px; }
  .vp p { margin: 0; color: inherit; }

  /* Action bar */
  .vp-actions { max-width: 840px; margin: 0 auto 14px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center; }
  .vp-back { color: #475569; font-size: 14px; text-decoration: none; }
  .vp-back:hover { color: #1d4ed8; text-decoration: none; }
  .vp-buttons { display: flex; gap: 8px; }
  .vp-btn { display: inline-flex; align-items: center; gap: 8px; border: 0; border-radius: 10px; padding: 10px 18px; font-size: 14px; font-weight: 600; cursor: pointer; font-family: inherit; }
  .vp-btn svg { width: 18px; height: 18px; }
  .vp-btn-primary { background: #1d4ed8; color: #fff; box-shadow: 0 6px 16px rgba(29, 78, 216, .25); }
  .vp-btn-primary:hover { background: #1e40af; }
  .vp-btn-primary:disabled { opacity: .7; cursor: wait; }
  .vp-btn-light { background: #fff; color: #1f2937; border: 1px solid #d1d5db; }
  .vp-btn-light:hover { background: #f8fafc; }

  /* The sheet (what is downloaded) */
  .vp-sheet { position: relative; max-width: 840px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 12px 40px rgba(15, 23, 42, .12); }
  .vp-sheet::before { content: ""; display: block; height: 8px; background: linear-gradient(90deg, #1d4ed8, #0ea5e9); }
  .vp-watermark { position: absolute; top: 0; right: 0; bottom: 0; left: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; z-index: 0; }
  .vp-watermark img { width: 55%; max-width: 380px; opacity: .05; }
  .vp-inner { position: relative; z-index: 1; padding: 28px 36px 24px; }

  .vp-head { display: grid; grid-template-columns: 90px 1fr 90px; align-items: center; gap: 16px; padding-bottom: 18px; border-bottom: 2px solid #e5e7eb; }
  .vp-logo { display: flex; align-items: center; justify-content: center; height: 90px; }
  .vp-head img { max-width: 90px; max-height: 90px; width: auto; height: auto; }
  .vp-head-text { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
  .vp-head-text h1 { font-family: "Poppins", sans-serif; line-height: 1.3; font-size: 22px; font-weight: 700; letter-spacing: .5px; color: #0f172a; margin: 0 0 4px; text-transform: uppercase; }
  .vp-head-text p { font-family: "Poppins", sans-serif; font-size: 12.5px; line-height: 1.5; color: #475569; }

  .vp-status { display: flex; align-items: center; gap: 16px; margin: 22px 0; padding: 16px 20px; border-radius: 14px; background: #eff6ff; border: 1px solid #bfdbfe; }
  .vp-tick { flex-shrink: 0; width: 60px; height: 60px; border-radius: 50%; background: #1d4ed8; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 6px #dbeafe; }
  .vp-tick svg { width: 34px; height: 34px; }
  .vp-status-text { flex: 1; min-width: 0; }
  .vp-photo-box { flex-shrink: 0; padding-right: 16px; border-right: 1px solid #bfdbfe; }
  .vp-verified { flex-shrink: 0; width: 64px; height: 64px; }
  .vp-verified svg { width: 100%; height: 100%; display: block; }
  .vp-status h2 { font-size: 21px; font-weight: 700; color: #1877F2; margin: 0 0 2px; }
  .vp-status p { font-size: 13px; color: #334155; }
  .vp-status.is-failed { background: #fef2f2; border-color: #fecaca; }
  .vp-status.is-failed .vp-tick { background: #dc2626; box-shadow: 0 0 0 6px #fee2e2; }
  .vp-status.is-failed h2 { color: #dc2626; }

  .vp-section { margin-top: 18px; }
  .vp-section-title { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; letter-spacing: 1.2px; text-transform: uppercase; color: #1d4ed8; margin: 0 0 10px; }
  .vp-section-title::after { content: ""; flex: 1; height: 1px; background: #e5e7eb; }

  .vp-photo { width: 96px; height: 114px; background-color: #f1f5f9; background-size: cover; background-position: center 25%; background-repeat: no-repeat; border-radius: 10px; border: 3px solid #fff; box-shadow: 0 0 0 1px #cbd5e1; }

  .vp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; }
  .vp-grid.cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .vp-item { padding: 10px 14px; border-bottom: 1px solid #eef2f7; border-right: 1px solid #eef2f7; background: rgba(255, 255, 255, .85); }
  .vp-item span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
  .vp-item strong { display: block; font-size: 14px; font-weight: 600; color: #0f172a; word-break: break-word; }
  .vp-item.wide { grid-column: 1 / -1; }
  .vp-item.span-2 { grid-column: span 2; }
  .vp-item .ok { color: #15803d; }

  .vp-badge { display: inline-block; font-size: 11px; font-weight: 600; padding: 2px 10px; border-radius: 999px; background: #dcfce7; color: #15803d; }

  .vp-certs { display: grid; gap: 10px; }
  .vp-cert { border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; }
  .vp-cert-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; padding: 10px 14px; background: #f8fafc; border-bottom: 1px solid #e5e7eb; }
  .vp-cert-head strong { font-size: 14px; color: #0f172a; }
  .vp-cert .vp-grid { border: 0; border-radius: 0; }

  .vp-marks { width: 100%; border-collapse: collapse; text-align: center; font-size: 14px; border: 1px solid #e5e7eb; }
  .vp-marks th { background: #eff6ff; color: #1e3a8a; font-weight: 600; font-size: 12px; padding: 8px 6px; border: 1px solid #e5e7eb; }
  .vp-marks td { padding: 10px 6px; font-weight: 600; border: 1px solid #e5e7eb; }

  .vp-foot { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-top: 22px; padding-top: 14px; border-top: 1px dashed #cbd5e1; font-size: 11.5px; color: #64748b; }
  .vp-foot a { color: #1d4ed8; word-break: break-all; }

  @media (max-width: 640px) {
    .vp { padding: 12px 8px 24px; }
    .vp-inner { padding: 18px 16px; }
    .vp-head { grid-template-columns: 56px 1fr 56px; gap: 10px; }
    .vp-logo { height: 56px; }
    .vp-head img { max-width: 56px; max-height: 56px; }
    .vp-head-text h1 { font-size: 15px; }
    .vp-head-text p { font-size: 11px; }
    .vp-status { padding: 14px; gap: 12px; }
    .vp-tick { width: 46px; height: 46px; }
    .vp-tick svg { width: 26px; height: 26px; }
    .vp-status h2 { font-size: 17px; }
    .vp-status p { font-size: 12px; }
    .vp-photo-box { padding-right: 12px; }
    .vp-photo { width: 64px; height: 76px; border-width: 2px; }
    .vp-verified { width: 42px; height: 42px; }
    .vp-grid, .vp-grid.cols-3 { grid-template-columns: 1fr; }
    .vp-item { border-right: 0; }
    .vp-item.span-2 { grid-column: auto; }
    .vp-marks { font-size: 12px; }
    .vp-buttons { width: 100%; }
    .vp-buttons .vp-btn { flex: 1; justify-content: center; }
  }

  @media print {
    @page { size: A4 portrait; margin: 8mm; }
    body { background: #fff; }
    .vp { padding: 0; }
    .vp-actions, .footer { display: none !important; }
    .vp-sheet { box-shadow: none; border-radius: 0; max-width: none; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }
</style>
@endpush

@section('content')
@php
  // Certificate values are stored as typed; show dates the same way everywhere.
  $date = function ($value) {
      if (blank($value)) {
          return null;
      }
      try {
          return ($value instanceof \DateTimeInterface ? \Illuminate\Support\Carbon::instance($value) : \Illuminate\Support\Carbon::parse($value))->format('d M Y');
      } catch (\Throwable) {
          return (string) $value;
      }
  };

  $profile = $student?->profile;
  // Welder results leave out the enrollment numbers, session and student ID.
  $isWelder = $certificate?->type === \App\Enums\Certificate\Type::WELDER;
  $passport = $certificate?->field('passport_number') ?: $student?->passport_number;
  $institute = $enrollment?->institute;
  $certificates = $enrollment?->certificates->sortBy(fn ($c) => array_search($c->type->value, ['test', 'course', 'welder'])) ?? collect();
  $course = $enrollment?->course?->name ?? $certificate?->field('course_name') ?? $certificate?->course?->name;
  $sessionStart = $enrollment?->start_date ?? $certificate?->field('session_start');
  $sessionEnd = $enrollment?->end_date ?? $certificate?->field('session_end');
  // The photo on the welder certificate, else the student's profile photo.
  $certPhoto = is_numeric($certificate?->field('welder_photo')) ? file_path($certificate->field('welder_photo')) : null;
  $photo = $certPhoto ?: ($profile ? (($profile->avatar_id ? file_path($profile->avatar_id) : null) ?: $profile->avatarUrl()) : null);
  $instituteName = $company['institute_name'] ?: 'Sunsea Overseas Training Centre';
  $fileName = 'verification-' . \Illuminate\Support\Str::slug($student?->name() ?: 'certificate') . '.pdf';
@endphp

<div class="vp">
  <div class="vp-actions">
    <a href="{{ route('home') }}" class="vp-back">&larr; Verify another</a>
    @if ($found)
      <div class="vp-buttons">
        <button type="button" class="vp-btn vp-btn-light" onclick="window.print()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
          Print
        </button>
        <button type="button" class="vp-btn vp-btn-primary" id="vp-download" data-file="{{ $fileName }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
          <span>Download PDF</span>
        </button>
      </div>
    @endif
  </div>

  <div class="vp-sheet" id="vp-sheet">
    @if ($logos['sunsea'])
      <div class="vp-watermark"><img src="{{ $logos['sunsea'] }}" alt=""></div>
    @endif

    <div class="vp-inner">
      {{-- Header --}}
      <div class="vp-head">
        <div class="vp-logo">@if ($logos['nsda'])<img src="{{ $logos['nsda'] }}" alt="NSDA logo">@endif</div>
        <div class="vp-head-text">
          <h1>{{ $instituteName }}</h1>
          <p>{{ $certificate?->template?->setting('approval_text') ?: 'Approved by National Skills Development Authority (NSDA), Bangladesh' }}</p>
          @if ($company['license_no'])<p>Govt. License No: {{ $company['license_no'] }}</p>@endif
        </div>
        <div class="vp-logo">@if ($logos['sunsea'])<img src="{{ $logos['sunsea'] }}" alt="Sunsea logo">@endif</div>
      </div>

      @if ($found)
        {{-- Verified --}}
        <div class="vp-status">
          @if ($photo)
            <div class="vp-photo-box">
              <div class="vp-photo" role="img" aria-label="Student photo" style="background-image: url('{{ $photo }}')"></div>
            </div>
          @endif
          <div class="vp-verified"><svg viewBox="-1 -1 26 26" aria-hidden="true"><path fill="#1877F2" d="M12.00 1.60Q15.35 -0.52 17.20 2.99Q21.16 2.84 21.01 6.80Q24.52 8.65 22.40 12.00Q24.52 15.35 21.01 17.20Q21.16 21.16 17.20 21.01Q15.35 24.52 12.00 22.40Q8.65 24.52 6.80 21.01Q2.84 21.16 2.99 17.20Q-0.52 15.35 1.60 12.00Q-0.52 8.65 2.99 6.80Q2.84 2.84 6.80 2.99Q8.65 -0.52 12.00 1.60Z"/><path d="M7.6 12.3l3.1 3.1 5.9-6.2" fill="none" stroke="#fff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
          <div class="vp-status-text">
            <h2>Verification Successful</h2>
            <p>This certificate is genuine and registered in the records of {{ $instituteName }}.</p>
          </div>
        </div>

        {{-- Student --}}
        <div class="vp-section">
          <p class="vp-section-title">Student details</p>
          <div class="vp-grid">
            <div class="vp-item wide"><span>Full name</span><strong>{{ $certificate?->field('welder_name') ?: $certificate?->field('student_name') ?: $student?->name() }}</strong></div>
            <div class="vp-item"><span>Father's name</span><strong>{{ $certificate?->field('father_name') ?: $student?->father_name ?: '—' }}</strong></div>
            <div class="vp-item"><span>Mother's name</span><strong>{{ $certificate?->field('mother_name') ?: $student?->mother_name ?: '—' }}</strong></div>
            <div class="vp-item"><span>Date of birth</span><strong>{{ $date($certificate?->field('dob') ?: $profile?->date_of_birth) ?? '—' }}</strong></div>
            <div class="vp-item"><span>Gender</span><strong>{{ $profile?->gender ? ucfirst($profile->gender) : '—' }}</strong></div>
            @if ($isWelder)
              <div class="vp-item"><span>Passport no.</span><strong>{{ $passport ?: '—' }}</strong></div>
            @else
              <div class="vp-item"><span>Student ID</span><strong>{{ $profile?->codeFor(\App\Models\StudentProfile::PROFILE_TYPE) ?: '—' }}</strong></div>
            @endif
          </div>
        </div>

        {{-- Enrollment, session and course --}}
        <div class="vp-section">
          <p class="vp-section-title">{!! $isWelder ? 'Course' : 'Enrollment &amp; course' !!}</p>
          <div class="vp-grid cols-3">
            <div class="vp-item wide"><span>Course</span><strong>{{ $course ?: '—' }}</strong></div>
            @unless ($isWelder)
              <div class="vp-item"><span>Roll no.</span><strong>{{ $enrollment->roll_no ?: '—' }}</strong></div>
              <div class="vp-item"><span>Registration no.</span><strong>{{ $enrollment->reg_no ?: '—' }}</strong></div>
              <div class="vp-item"><span>Serial no.</span><strong>{{ $enrollment->serial_no ?: '—' }}</strong></div>
              <div class="vp-item"><span>Session start</span><strong>{{ $date($sessionStart) ?? '—' }}</strong></div>
              <div class="vp-item"><span>Session end</span><strong>{{ $date($sessionEnd) ?? '—' }}</strong></div>
              <div class="vp-item"><span>Enrollment status</span><strong>{{ $enrollment->status?->label() }}</strong></div>
            @endunless
            <div class="vp-item wide">
              <span>Training centre</span>
              <strong>
                {{ $certificate?->field('institute_name') ?: $institute?->name ?: '—' }}
                @if ($code = $certificate?->field('institute_code') ?: $institute?->code) (Centre code: {{ $code }}) @endif
              </strong>
            </div>
          </div>
        </div>

        {{-- Verified certificates --}}
        <div class="vp-section">
          <p class="vp-section-title">Verified certificates</p>
          <div class="vp-certs">
            @foreach ($certificates as $cert)
              <div class="vp-cert">
                <div class="vp-cert-head">
                  <strong>{{ $cert->type->label() }} Certificate</strong>
                  <span class="vp-badge">&#10003; {{ $cert->status->label() }}</span>
                </div>
                <div class="vp-grid cols-3">
                  @if ($cert->type === \App\Enums\Certificate\Type::WELDER)
                    <div class="vp-item"><span>Certificate no.</span><strong>{{ $cert->field('certificate_number') ?: '—' }}</strong></div>
                    <div class="vp-item"><span>Date of test</span><strong>{{ $date($cert->field('test_date')) ?? '—' }}</strong></div>
                    <div class="vp-item"><span>Welder ID no.</span><strong>{{ $cert->field('welder_id_no') ?: '—' }}</strong></div>
                    <div class="vp-item"><span>WPS reference</span><strong>{{ $cert->field('wps_reference') ?: '—' }}</strong></div>
                    <div class="vp-item"><span>Test coupon</span><strong>{{ $cert->field('test_coupon') ?: '—' }}</strong></div>
                    <div class="vp-item"><span>Visual inspection</span><strong class="ok">{{ $cert->field('visual_inspection') ?: '—' }}</strong></div>
                    <div class="vp-item"><span>Radiography test</span><strong class="ok">{{ $cert->field('radiography_test') ?: '—' }}</strong></div>
                    <div class="vp-item span-2"><span>Validity</span><strong>{{ $cert->field('validity') ?: $cert->template?->setting('validity') ?: '—' }}</strong></div>
                  @else
                    <div class="vp-item"><span>Serial no.</span><strong>{{ $cert->field('serial_no') ?: $enrollment->serial_no ?: '—' }}</strong></div>
                    @if ($cert->type === \App\Enums\Certificate\Type::TEST)
                      <div class="vp-item"><span>Date of test</span><strong>{{ $date($cert->field('test_date')) ?? '—' }}</strong></div>
                    @endif
                    <div class="vp-item"><span>Issue date</span><strong>{{ $date($cert->field('issue_date') ?: $cert->issued_at) ?? '—' }}</strong></div>
                    <div class="vp-item"><span>Grade</span><strong>{{ $cert->field('grade') ?: '—' }}</strong></div>
                    @if ($cert->field('recommendation'))
                      <div class="vp-item"><span>Recommendation</span><strong>{{ $cert->field('recommendation') }}</strong></div>
                    @endif
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>

        {{-- Only the test certificate carries marks. --}}
        @if ($certificate?->type === \App\Enums\Certificate\Type::TEST)
          <div class="vp-section">
            <p class="vp-section-title">Marks</p>
            <div style="overflow-x:auto">
              <table class="vp-marks">
                <thead>
                  <tr><th>Written</th><th>Practical</th><th>Viva</th><th>Total</th><th>Full mark</th><th>Grade</th></tr>
                </thead>
                <tbody>
                  <tr>
                    <td>{{ $marks['written'] ?? '—' }}</td>
                    <td>{{ $marks['practical'] ?? '—' }}</td>
                    <td>{{ $marks['viva'] ?? '—' }}</td>
                    <td>{{ $marks['total'] }}</td>
                    <td>{{ $marks['full'] ?? '—' }}</td>
                    <td>{{ $marks['grade'] ?? '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        @endif

        <div class="vp-foot">
          <span>Verified online on {{ local_time(now())->format('d M Y, h:i A') }}</span>
          <a href="{{ request()->fullUrl() }}">{{ request()->fullUrl() }}</a>
        </div>
      @else
        <div class="vp-status is-failed">
          <div class="vp-tick">
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
          </div>
          <div>
            <h2>No record found</h2>
            <p>We could not find an issued certificate for these details. Check the numbers and try again.</p>
          </div>
        </div>
      @endif
    </div>
  </div>
</div>

@if ($found)
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.2/html2pdf.bundle.min.js" defer></script>
  <script>
    document.getElementById('vp-download').addEventListener('click', function () {
      var button = this, label = button.querySelector('span');
      // Library didn't load (offline / blocked): fall back to the browser's "Save as PDF".
      if (typeof html2pdf === 'undefined') { window.print(); return; }

      button.disabled = true;
      label.textContent = 'Preparing…';
      html2pdf().set({
        margin: [6, 6, 6, 6],
        filename: button.dataset.file,
        image: { type: 'jpeg', quality: 0.95 },
        // Render at desktop width so phones get the same A4 layout.
        html2canvas: { scale: 2, useCORS: true, windowWidth: 900 },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['avoid-all', 'css'] },
      }).from(document.getElementById('vp-sheet')).save().then(function () {
        button.disabled = false;
        label.textContent = 'Download PDF';
      }, function () {
        button.disabled = false;
        label.textContent = 'Download PDF';
        window.print();
      });
    });
  </script>
@endif
@endsection
