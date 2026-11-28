@extends('layouts.site')
@section('title', 'Choose a new password | TERVIQ')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/reset-password.css') }}">
@endpush
@section('content')
<main class="auth-page">
  <section class="auth-side">
    <a class="brand-lockup" href="{{ route('terviq.home') }}"><span>{{ config('app.name', 'TERVIQ') }}</span></a>
    <div class="auth-story"><span class="eyebrow">ACCOUNT SUPPORT</span><h1>Choose a new password.</h1><p>Use the six-character reset code sent to your work email.</p></div>
    <span class="auth-foot">{{ config('app.name', 'TERVIQ') }} · HR and project management</span>
  </section>
  <section class="auth-main">
    <div class="auth-card">
      <h2 data-reset-title>Set a new password</h2><p data-reset-copy>Enter the code sent to your email and choose a new password.</p>
      <div class="auth-feedback notice notice-warning" data-first-login-reset-note hidden>Your account must use a new password before opening the workspace.</div>
      <form class="auth-form" data-reset-form>
        <div class="field" data-reset-email-field><label for="reset-email">Work email</label><input id="reset-email" name="email" type="email" autocomplete="email" required maxlength="255"></div>
        <div class="field" data-reset-code-field><label for="reset-code">Six-character reset code</label><input id="reset-code" name="code" type="text" inputmode="text" autocomplete="one-time-code" minlength="6" maxlength="6" pattern="[A-Za-z0-9]{6}" required></div>
        <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8"></div>
        <div class="field"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8"></div>
        <button class="button" type="submit">Update password</button>
      </form>
      <div class="auth-feedback" data-feedback aria-live="polite"></div>
      <div class="auth-links"><a href="{{ route('terviq.login') }}">Back to sign in</a></div>
    </div>
  </section>
</main>
@endsection
@push('scripts')
<script src="{{ asset('js/auth/reset-password.js') }}" defer></script>
@endpush
