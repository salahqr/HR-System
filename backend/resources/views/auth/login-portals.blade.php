@extends('layouts.site')

@section('title', 'Choose your sign-in | PresenceHR')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">
<link rel="stylesheet" href="{{ asset('css/auth/portals.css') }}">
@endpush

@section('content')
<main class="auth-page auth-portal-page">
  <section class="auth-side auth-portal-side">
    <a class="brand-lockup" href="{{ route('terviq.home') }}" aria-label="PresenceHR home">
      <svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true">
        <path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/>
        <path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <span>PresenceHR</span>
    </a>
    <div class="auth-story">
      <span class="eyebrow">YOUR WORKPLACE, CONNECTED</span>
      <h1>Sign in to your workspace.</h1>
      <p>Choose the account portal assigned to you. Your account permissions determine what you can access.</p>
    </div>
    <span class="auth-foot">PresenceHR · Workforce management</span>
  </section>
  <section class="auth-main">
    <div class="auth-card auth-portal-card">
      <h2>Choose your account</h2>
      <p class="auth-lead">Select the portal for your role.</p>
      <nav class="auth-portal-options" aria-label="Sign-in portals">
        <a class="auth-portal-option" href="{{ route('terviq.login.admin') }}">
          <span class="auth-portal-mark" aria-hidden="true">A</span>
          <span><strong>Administrator</strong><small>Organization settings and HR operations</small></span>
          <span class="auth-portal-arrow" aria-hidden="true">→</span>
        </a>
        <a class="auth-portal-option" href="{{ route('terviq.login.hr') }}">
          <span class="auth-portal-mark" aria-hidden="true">HR</span>
          <span><strong>HR team</strong><small>Attendance, leave, salaries, and employee records</small></span>
          <span class="auth-portal-arrow" aria-hidden="true">→</span>
        </a>
        <a class="auth-portal-option" href="{{ route('terviq.login.employee') }}">
          <span class="auth-portal-mark" aria-hidden="true">E</span>
          <span><strong>Employee</strong><small>Your attendance, leave, salary, and appraisals</small></span>
          <span class="auth-portal-arrow" aria-hidden="true">→</span>
        </a>
      </nav>
      <div class="auth-links"><a href="{{ route('terviq.home') }}">Back to PresenceHR</a></div>
    </div>
  </section>
</main>
@endsection