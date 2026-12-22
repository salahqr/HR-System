@extends('layouts.rolelayout')
@section('title', 'My appraisals | PresenceHR')
@section('page-title', 'My appraisals')
@section('role-key', 'employee')
@section('role-label', 'Employee')
@push('styles')<link rel="stylesheet" href="{{ asset('css/employee.css') }}"><link rel="stylesheet" href="{{ asset('css/people-pages.css') }}"><link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush
@section('content')
<section class="emp-page employee-reviews-page people-page" data-my-appraisals-page>
  <header class="emp-hero"><div><span class="emp-kicker">GROWTH &amp; PERFORMANCE</span><h1>My appraisals</h1><p>Feedback, progress and goals shared by your HR team.</p></div><span class="people-summary-tag">Private employee record</span></header>
  <div class="emp-toolbar">
    @include('employee.partials.nav', ['active' => 'appraisals'])
  </div>
  <section class="people-summary"><div class="people-summary-icon" aria-hidden="true">✦</div><div><strong>Your review is a conversation starter.</strong><p>Use the achievements and goals below to plan your next check-in.</p></div></section>
  <div data-my-appraisals><div class="loading-state">Loading published appraisals…</div></div>
</section>
@endsection
@push('scripts')<script src="{{ asset('js/employee/appraisals.js') }}" defer></script>@endpush
