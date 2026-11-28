@extends('layouts.site')
@section('title', 'Reset your password | TERVIQ')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/forgot-password.css') }}">
@endpush
@section('content')
<main class="auth-page">
  <section class="auth-side">
    <a class="brand-lockup" href="{{ route('terviq.home') }}"><span>{{ config('app.name', 'TERVIQ') }}</span></a>
    <div class="auth-story"><span class="eyebrow">ACCOUNT SUPPORT</span><h1>Get back to your workspace.</h1><p>Request a six-character password reset code using the email address associated with your TERVIQ account.</p></div>
    <span class="auth-foot">{{ config('app.name', 'TERVIQ') }} · HR and project management</span>
  </section>
  <section class="auth-main">
    <div class="auth-card">
      <h2 data-password-help-title>Forgot your password?</h2><p data-password-help-copy>We’ll send a six-character code that expires in five minutes.</p>
      <div class="auth-feedback notice notice-warning" data-first-login-note hidden>This account needs a new password before you can continue.</div>
      <form class="auth-form" data-forgot-form data-reset-page-url="{{ route('terviq.password.reset') }}">
        <div class="field"><label for="email">Work email</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="255"></div>
        <button class="button" type="submit">Send reset code</button>
      </form>
      <div class="auth-feedback" data-feedback aria-live="polite"></div>
      <div class="auth-links"><a href="{{ route('terviq.login') }}">Back to sign in</a><a href="{{ route('terviq.home') }}">Back to TERVIQ</a><a data-reset-link hidden>Enter reset code</a></div>
    </div>
  </section>
</main>
@endsection
@push('scripts')
<script src="{{ asset('js/auth/forgot-password.js') }}" defer></script>
@endpush
