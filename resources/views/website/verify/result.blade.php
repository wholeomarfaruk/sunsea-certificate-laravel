@extends('layouts.website.verify')

@section('title', ($found ? 'Verified' : 'Not found') . ' - Sunsea Overseas Training Centre')

@push('styles')
<style>
  @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

  body { background: #eef2f7; }
  /* Also on .vp-sheet: html2pdf copies the sheet outside .vp. */
  .vp, .vp *, .vp-sheet, .vp-sheet * { box-sizing: border-box; }
  .vp *, .vp-sheet, .vp-sheet * { font-family: "Poppins", sans-serif; }
  /* html2pdf centres its copy; keep it at the left so the crop matches. */
  .html2pdf__container { margin: 0 !important; }
  .vp { font-family: "Poppins", sans-serif; color: #1f2937; padding: 24px 12px 32px; }
  .vp p, .vp-sheet p { margin: 0; color: inherit; }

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
  .vp-sheet { color: #1f2937; position: relative; max-width: 840px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 12px 40px rgba(15, 23, 42, .12); }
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
  .vp-status.is-verified { display: grid; grid-template-columns: auto auto 1fr; grid-template-areas: "photo badge title" "photo badge desc"; column-gap: 16px; row-gap: 2px; align-items: center; }
  .vp-status.is-verified.no-photo { grid-template-columns: auto 1fr; grid-template-areas: "badge title" "badge desc"; }
  .vp-status.is-verified .vp-photo-box { grid-area: photo; }
  .vp-status.is-verified .vp-verified { grid-area: badge; }
  .vp-status-title { grid-area: title; align-self: end; }
  .vp-status-desc { grid-area: desc; align-self: start; }
  .vp-status h2, .vp-status p, .vp-validity, .vp-foot { font-family: "Poppins", sans-serif; }
  .vp-photo-box { flex-shrink: 0; padding-right: 16px; border-right: 1px solid #bfdbfe; }
  .vp-verified { flex-shrink: 0; width: 64px; height: 64px; }
  .vp-verified img { width: 100%; height: 100%; display: block; }
  .vp-status h2 { font-size: 21px; font-weight: 700; color: #1877F2; margin: 0; line-height: 1.3; }
  .vp-status p { font-size: 16px; color: #334155; }
  .vp-status.is-failed { background: #fef2f2; border-color: #fecaca; }
  .vp-status.is-failed .vp-tick { background: #dc2626; box-shadow: 0 0 0 6px #fee2e2; }
  .vp-status.is-failed h2 { color: #dc2626; }

  .vp-section { margin-top: 18px; }
  .vp-section-title { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; letter-spacing: 1.2px; text-transform: uppercase; color: #1d4ed8; margin: 0 0 10px; }
  .vp-section-title::after { content: ""; flex: 1; height: 1px; background: #e5e7eb; }

  .vp-photo { width: 96px; height: 114px; background-color: #f1f5f9; background-size: cover; background-position: center 25%; background-repeat: no-repeat; border-radius: 10px; border: 3px solid #fff; box-shadow: 0 0 0 1px #cbd5e1; }



  .vp-kv { display: grid; grid-template-columns: max-content 1fr max-content 1fr; gap: 1px; background: #94a3b8; border: 1px solid #94a3b8; }
  .vp-kv > div { padding: 7px 12px; font-size: 14px; background: #fff; }
  .vp-kv .k { font-weight: 700; color: #0f172a; background: #eff6ff; }
  .vp-kv .v { color: #1f2937; }
  .vp-kv .nw { white-space: nowrap; }
  .vp-kv .v.full { grid-column: span 3; }
  .vp-validity { margin-top: 10px !important; font-size: 14px; color: #1f2937; }
  .vp-validity strong { color: #0f172a; }
  .vp-kv .h { grid-column: 1 / -1; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; background: #f1f5f9; color: #0f172a; font-weight: 600; font-size: 14px; }
  .vp-badge { display: inline-flex; align-items: center; gap: 6px; padding: 3px 12px 3px 3px; border-radius: 999px; background: linear-gradient(135deg, #22c55e, #15803d); color: #fff; font-size: 12px; font-weight: 600; letter-spacing: .4px; text-transform: uppercase; line-height: 1; box-shadow: 0 2px 6px rgba(21, 128, 61, .3), inset 0 1px 0 rgba(255, 255, 255, .25); }
  .vp-badge i { width: 18px; height: 18px; border-radius: 50%; background: #fff; display: inline-flex; align-items: center; justify-content: center; }
  .vp-badge i img { width: 11px; height: 11px; display: block; }

  .vp-marks { width: 100%; border-collapse: collapse; text-align: center; font-size: 14px; border: 1px solid #e5e7eb; }
  .vp-marks th { background: #eff6ff; color: #1e3a8a; font-weight: 600; font-size: 12px; padding: 8px 6px; border: 1px solid #e5e7eb; }
  .vp-marks td { padding: 10px 6px; font-weight: 600; border: 1px solid #e5e7eb; }

  .vp-foot { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-top: 22px; padding-top: 14px; border-top: 1px dashed #cbd5e1; font-size: 11.5px; color: #64748b; }

  @media (max-width: 640px) {
    html:not(.vp-pdf) .vp { padding: 12px 8px 24px; }
    html:not(.vp-pdf) .vp-inner { padding: 18px 16px; }
    html:not(.vp-pdf) .vp-head { grid-template-columns: 56px 1fr 56px; gap: 10px; }
    html:not(.vp-pdf) .vp-logo { height: 56px; }
    html:not(.vp-pdf) .vp-head img { max-width: 56px; max-height: 56px; }
    html:not(.vp-pdf) .vp-head-text h1 { font-size: 15px; }
    html:not(.vp-pdf) .vp-head-text p { font-size: 11px; }
    html:not(.vp-pdf) .vp-status { padding: 14px; gap: 12px; }
    html:not(.vp-pdf) .vp-tick { width: 46px; height: 46px; }
    html:not(.vp-pdf) .vp-tick svg { width: 26px; height: 26px; }
    html:not(.vp-pdf) .vp-status h2 { font-size: 17px; }
    html:not(.vp-pdf) .vp-status p { font-size: 14px; }
    html:not(.vp-pdf) .vp-status.is-verified { grid-template-areas: "photo badge title" "desc desc desc"; row-gap: 12px; }
    html:not(.vp-pdf) .vp-status.is-verified.no-photo { grid-template-areas: "badge title" "desc desc"; }
    html:not(.vp-pdf) .vp-status-title { align-self: center; }
    html:not(.vp-pdf) .vp-status-desc { padding-top: 10px; border-top: 1px solid #bfdbfe; }
    html:not(.vp-pdf) .vp-photo-box { padding-right: 12px; }
    html:not(.vp-pdf) .vp-photo { width: 64px; height: 76px; border-width: 2px; }
    html:not(.vp-pdf) .vp-verified { width: 42px; height: 42px; }
    html:not(.vp-pdf) .vp-kv { grid-template-columns: max-content 1fr; }
    html:not(.vp-pdf) .vp-kv > div { font-size: 13px; padding: 7px 10px; }
    html:not(.vp-pdf) .vp-kv .v.full { grid-column: auto; }
    html:not(.vp-pdf) .vp-marks { font-size: 12px; }
    html:not(.vp-pdf) .vp-buttons { width: 100%; }
    html:not(.vp-pdf) .vp-buttons .vp-btn { flex: 1; justify-content: center; }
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

  // Icons as <img> data URIs: html2canvas doesn't draw inline <svg> reliably.
  $verifiedBadge = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="104" height="104" viewBox="-1 -1 26 26"><path fill="#1877F2" d="M12.00 1.60Q15.35 -0.52 17.20 2.99Q21.16 2.84 21.01 6.80Q24.52 8.65 22.40 12.00Q24.52 15.35 21.01 17.20Q21.16 21.16 17.20 21.01Q15.35 24.52 12.00 22.40Q8.65 24.52 6.80 21.01Q2.84 21.16 2.99 17.20Q-0.52 15.35 1.60 12.00Q-0.52 8.65 2.99 6.80Q2.84 2.84 6.80 2.99Q8.65 -0.52 12.00 1.60Z"/><path d="M7.6 12.3l3.1 3.1 5.9-6.2" fill="none" stroke="#fff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/></svg>');
  $issuedCheck = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>');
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
        <div class="vp-status is-verified {{ $photo ? '' : 'no-photo' }}">
          @if ($photo)
            <div class="vp-photo-box">
              <div class="vp-photo" role="img" aria-label="Student photo" style="background-image: url('{{ $photo }}')"></div>
            </div>
          @endif
          <div class="vp-verified"><img src="{{ $verifiedBadge }}" alt="Verified"></div>
          <h2 class="vp-status-title">Verification Successful</h2>
          <p class="vp-status-desc">This certificate is genuine and registered in the records of {{ $instituteName }}.</p>
        </div>

        {{-- All details in one table: label | value | label | value --}}
        @php
          $T = \App\Enums\Certificate\Type::class;
          $dash = fn ($v) => filled($v) ? $v : '—';
          // Each word in a no-wrap span, so lines break only at spaces. html2canvas
          // also splits at hyphens, and a piece that crosses a line is drawn on top
          // of the next one in the PDF.
          $words = fn ($v) => collect(preg_split('/\s+/', trim((string) $dash($v))))
              ->map(fn ($w) => '<span class="nw">' . e($w) . '</span>')->implode(' ');
          $centre = ($certificate?->field('institute_name') ?: $institute?->name)
              . (($code = $certificate?->field('institute_code') ?: $institute?->code) ? " (Centre code: {$code})" : '');

          $badges = [];
          if ($isWelder) {
              $dob = $certificate->field('dob') ?: $profile?->date_of_birth;
              try { $dob = $dob ? \Illuminate\Support\Carbon::parse($dob)->format('d-M-Y') : null; } catch (\Throwable) {}

              $badges = ['Certificate details' => $certificate->status->label()];
              $sections = ['Certificate details' => [
                  ['Welder Name', $certificate->field('welder_name') ?: $student?->name()],
                  ['Welder ID No', $certificate->field('welder_id_no')],
                  ['Date of Birth', $dob],
                  ['Passport Number', $passport],
                  ['WPS Reference', $certificate->field('wps_reference')],
                  ['Test Coupon', $certificate->field('test_coupon')],
                  ['Visual Inspection', $certificate->field('visual_inspection')],
                  ['Radiography Test', $certificate->field('radiography_test')],
              ]];
          } else {
              $sections = [
                  'Student details' => [
                      ['Name', $certificate?->field('student_name') ?: $student?->name()],
                      ['Student ID', $profile?->codeFor(\App\Models\StudentProfile::PROFILE_TYPE)],
                      ["Father's Name", $certificate?->field('father_name') ?: $student?->father_name],
                      ["Mother's Name", $certificate?->field('mother_name') ?: $student?->mother_name],
                      ['Date of Birth', $date($profile?->date_of_birth)],
                      ['Gender', $profile?->gender ? ucfirst($profile->gender) : null],
                  ],
                  'Enrollment & course' => [
                      ['Course', $course],
                      ['Training Centre', $centre],
                      ['Roll No', $enrollment->roll_no],
                      ['Registration No', $enrollment->reg_no],
                      ['Serial No', $enrollment->serial_no],
                      ['Enrollment Status', $enrollment->status?->label()],
                      ['Session Start', $date($sessionStart)],
                      ['Session End', $date($sessionEnd)],
                  ],
              ];
          }

          foreach ($isWelder ? [] : $certificates as $cert) {
              $badges[$cert->type->label()] = $cert->status->label();
              $sections[$cert->type->label()] = $cert->type === $T::WELDER
                  ? [
                      ['Certificate No', $cert->field('certificate_number')],
                      ['Date of Test', $date($cert->field('test_date'))],
                      ['Visual Inspection', $cert->field('visual_inspection')],
                      ['Radiography Test', $cert->field('radiography_test')],
                      ['Validity', $cert->field('validity') ?: $cert->template?->setting('validity')],
                  ]
                  : array_values(array_filter([
                      ['Serial No', $cert->field('serial_no') ?: $enrollment->serial_no],
                      $cert->type === $T::TEST ? ['Date of Test', $date($cert->field('test_date'))] : null,
                      ['Issue Date', $date($cert->field('issue_date') ?: $cert->issued_at)],
                      ['Grade', $cert->field('grade')],
                      $cert->field('recommendation') ? ['Recommendation', $cert->field('recommendation')] : null,
                  ]));
          }
        @endphp
        <div class="vp-section">
          <div class="vp-kv">
            @foreach ($sections as $heading => $rows)
              <div class="h">
                <span>{{ $heading }}</span>
                @if ($badges[$heading] ?? null)<span class="vp-badge"><i><img src="{{ $issuedCheck }}" alt=""></i>{{ $badges[$heading] }}</span>@endif
              </div>
              @foreach ($rows as $i => [$key, $value])
                {{-- A last row on its own takes the full width. --}}
                <div class="k">{{ $key }}:</div><div class="v {{ $loop->last && count($rows) % 2 ? 'full' : '' }}">{!! $words($value) !!}</div>
              @endforeach
            @endforeach
          </div>
          @if ($isWelder && ($validity = $certificate->field('validity') ?: $certificate->template?->setting('validity')))
            <p class="vp-validity"><strong>Validity:</strong> {{ $validity }}</p>
          @endif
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
      document.documentElement.classList.add('vp-pdf');
      var done = function () {
        document.documentElement.classList.remove('vp-pdf');
        button.disabled = false;
        label.textContent = 'Download PDF';
      };
      html2pdf().set({
        margin: [6, 6, 6, 6],
        filename: button.dataset.file,
        image: { type: 'jpeg', quality: 0.95 },
        // Render at desktop width so phones get the same A4 layout.
        html2canvas: { scale: 2, useCORS: true, windowWidth: 900, scrollX: 0, scrollY: 0 },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['avoid-all', 'css'] },
      }).from(document.getElementById('vp-sheet')).save().then(done, function () {
        done();
        window.print();
      });
    });
  </script>
@endif
@endsection
