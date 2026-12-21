@extends('layouts.website.verify')

@push('styles')
<style>
  @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap');

  body {
    padding: 10px;
    font-family: "Poppins", sans-serif;
  }

  body p {
    color: black;
  }

  section {
    border: 1px solid #b2b2b2;
    padding: 20px;
    background-color: #f9f9f9;
    /* Subtle background for distinction */
  }

  .logo {
    width: 100%;
    /* Full width in its column for better responsiveness */
    max-width: 150px;
    /* Limit maximum width */
  }

  .avatar {
    min-width: 180px;
    height: 200px;
    margin: 0 auto;
  }

  . .title,
  .text {
    font-weight: 500;
  }

  .table th,
  .table td {
    color: black;
    vertical-align: middle;
  }

  .mark-table th,
  .mark-table td {
    text-align: center;
  }

  .govtlicense {
    font-family: "Poppins", sans-serif;
  }

  .main-company {
    font-family: 'Times New Roman', Times, serif;
  }

  /* Responsive */
  @media (max-width: 768px) {

    .logo,
    .avatar {
      width: 5rem;
      /* Adjust width on smaller screens */
    }

    h1,
    h3,
    h5 {
      font-size: large;
    }

    .avatar {
      min-width: 100%;
      height: 100%;
      margin: 0;
    }

    .main-company {
    font-size: 5.5vw;
    margin-bottom: 0;
    line-height: 1.5rem;
}

    .profile-image-course .row {
      flex-direction: row-reverse;
      justify-content: space-between;

      -webkit-box-align: start !important;
      -webkit-align-items: start !important;
      -ms-flex-align: start !important;
      align-items: start !important;
    }

    .profile-image-course .row>.col-3.l {
      display: none;
      width: 0;
    }

    .profile-image-course .row>.col-6.m {
      max-width: 100%;
      padding-left: 3px;
      padding-right: 0px;
      text-align: left;
      width: 70%;
      flex: 0 0 70%;
      display: grid;
    }

    .profile-image-course .row>.col-3.r {
      max-width: 30%;
      flex: 0 0 30%;
      width: 30%;
    }
  

  .profile-image-course .row>.col-6.m h3,
  .profile-image-course .row>.col-6.m h5,
  .profile-image-course .row>.col-6.m p {
    text-align: left;
  }

  .profile-image-course .row>.col-6.m h5 {
    font-size: 5vw;
    order: 1;
    margin-bottom: 0 !important;
  }

  .profile-image-course .row>.col-6.m h3 {
    font-size: 4vw;
    font-weight: 500;
    order: 2;
    margin-bottom: 0 !important;
  }

  .profile-image-course .row>.col-6.m p {
    order: 3;
    margin-bottom: 0 !important;
  }
  .personaltable{}
  .personaltable tr{
    display: flex;
    flex-wrap: wrap;
  }
  .personaltable tr td{
    background-color: #dfdfdf;
    width: 50%;
    flex: 0 0 50%;
    
  }
  .personaltable tr td:nth-child(1),.personaltable tr td:nth-child(2){
    /* border-radius: 12px; */
    overflow: hidden;
    border: none;
    border-bottom: 1px solid #fff;
  }
  .personaltable tr td:nth-child(3),.personaltable tr td:nth-child(4){
    /* border-radius: 12px; */
    overflow: hidden;
    border: none;
    border-bottom: 1px solid #fff;
  }
  .personaltable tr td:nth-child(1),  .personaltable tr td:nth-child(3){

    font-weight: 700;
  }
  .table-bordered thead th, .table-bordered thead td{
    border-bottom-width:0 ;
  }
  .table thead th,.table-bordered th, .table-bordered td{
    border: 0;
  }
  .markstable{
    display: flex;
    border-bottom-width:0 ;
    border: none !important;
  }
  .markstable thead,.markstable tbody{
    background-color: #dfdfdf;
    flex: 0 0 50%;
    border: none;
  
  }
  .markstable thead tr,.markstable tbody tr{
    display: flex;
    flex-direction: column;
    flex: 0 0 50%;
    border: none !important;
    border-bottom-width:0 ;
  }
  .markstable thead tr th,.markstable tbody tr td{
    overflow: hidden;
    border: none !important;
    border-bottom-width:0 ;
    border-bottom: 1px solid #fff !important;
    text-align: left;
  }


}

  /* Responsive */
  @media (max-width: 360px) {

    
  }

  @media print {
    @page {
      size: landscape;
      margin: 10mm;
    }
  }
</style>
@endpush

@section('content')
@php
  $date = fn ($d) => $d ? $d->format('d-M-Y') : '';
  $institute = $enrollment?->institute;
@endphp
<section class="mt-3 p-3">
  @if ($found)

    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-md-3 text-center">
          <img class="logo" src="{{ asset('frontend/images/logo.jpg') }}" alt="Training Center Logo" />
        </div>
        <div class="col-md-6 text-center">
          <h1 class="title main-company mb-md-1">{{ $company['institute_name'] }}</h1>
          <p class="govtlicense">Govt. License No: {{ $company['license_no'] }}</p>
        </div>
        <div class="col-md-3"></div>
      </div>
    </div>

    <div class="container-fluid profile-image-course">
      <div class="row align-items-center justify-content-evenly ">
        <div class="l col-3"></div>
        <div class="m col-6 text-center">
          <h3 class="text mb-2">{{ $certificate?->field('institute_name') ?: $institute?->name }}</h3>
          <h5>{{ $certificate?->field('course_name') ?: $certificate?->course?->name }}</h5>
          <p>Centre Code: {{ $certificate?->field('institute_code') ?: $institute?->code }}</p>
        </div>
        <div class="r col-3 text-center mb-3">
          <img class="avatar img-thumbnail" src="{{ ($student?->profile?->avatar_id ? file_path($student->profile->avatar_id) : null) ?: $student?->profile?->avatarUrl() }}" alt="Student Photo" />
        </div>
      </div>
    </div>
    <div class="px-3 d-md-none">
      <h4 class="tabletitle mb-0">Student Details</h4>
    </div>
    <div class="container-fluid">
      <table class="personaltable table table-bordered ">
        <tbody>
          <tr>
            <td>Name</td>
            <td>{{ $certificate?->field('student_name') ?: $student?->name() }}</td>
            <td>Roll</td>
            <td>{{ $enrollment->roll_no }}</td>
          </tr>
          <tr>
            <td>Father's Name</td>
            <td>{{ $certificate?->field('father_name') ?: $student?->father_name }}</td>
            <td>Registration Number</td>
            <td>{{ $enrollment->reg_no }}</td>
          </tr>
          <tr>
            <td>Mother's Name</td>
            <td>{{ $certificate?->field('mother_name') ?: $student?->mother_name }}</td>
            <td>Session</td>
            <td>
              @if ($enrollment->start_date)
                {{ $date($enrollment->start_date) }} to {{ $date($enrollment->end_date) }}
              @endif
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    {{-- Only the test certificate carries marks. --}}
    @if ($certificate?->type === \App\Enums\Certificate\Type::TEST)
    <div class="px-3">
      <h4 class="tabletitle text-md-center mb-0 mb-md-2">Marks</h4>
    </div>

    <div class="container-fluid text-center">
      <table class="markstable table table-bordered mark-table">
        <thead>
          <tr>
            <th>Written</th>
            <th>Practical</th>
            <th>Viva</th>
            <th>Total</th>
            <th>Full Mark</th>
            <th>Grade</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>{{ $marks['written'] }}</td>
            <td>{{ $marks['practical'] }}</td>
            <td>{{ $marks['viva'] }}</td>
            <td>{{ $marks['total'] }}</td>
            <td>{{ $marks['full'] }}</td>
            <td>{{ $marks['grade'] }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    @endif

  @else
    <div class="container-fluid"><div class="alert alert-danger text-center" role="alert">
      Data not found
    </div></div>
  @endif
</section>
@endsection
