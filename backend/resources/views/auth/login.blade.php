@extends('layouts.site')
@section('title', 'Sign in | TERVIQ')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">
@endpush
@section('content')
<main class="auth-page">
  <section class="auth-side">
    <a class="brand-lockup" href="{{ route('terviq.home') }}">
      <svg class="brand-mark" viewBox="0 0 40 40" role="img" aria-label="{{ config('app.name', 'TERVIQ') }}"><path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/><path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span>{{ config('app.name', 'TERVIQ') }}</span>
    </a>
    <div class="auth-story"><span class="eyebrow">PEOPLE · TIME · DELIVERY</span><h1>Your workday, in one clear workspace.</h1><p>Sign in to continue to the HR and project workspace for your organization.</p><div class="auth-story-list"><span>People records and department information</span><span>Attendance history and leave requests</span><span>Project work where enabled by your organization</span></div></div>
    <span class="auth-foot">{{ config('app.name', 'TERVIQ') }} · HR and project management</span>
  </section>
  <section class="auth-main">
    <div class="auth-card">
      <h2>Welcome back</h2><p>Enter your work account details to sign in.</p>
      <form class="auth-form" data-login-form>
        <div class="field"><label for="email">Work email</label><input id="email" name="email" type="email" autocomplete="username" required maxlength="255"></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="button" type="submit">Sign in</button>
      </form>
      <div class="auth-feedback" data-feedback aria-live="polite"></div>
      <div class="auth-links"><a href="{{ route('terviq.password.request') }}">Forgot password?</a><a href="{{ route('terviq.home') }}">Back to TERVIQ</a></div>
    </div>
  </section>
</main>
@endsection
@push('scripts')
<script src="{{ asset('js/auth/login.js') }}" defer></script>
@endpush
