@extends('layouts.site')

@section('title', 'Administrator sign-in | PresenceHR')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">
<link rel="stylesheet" href="{{ asset('css/auth/sign-in-pages.css') }}?v=1">

<link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush

@section('content')
<main class="auth-page sign-in-page admin-sign-in">
  <section class="auth-side sign-in-story">
    <a class="brand-lockup" href="{{ route('terviq.home') }}" aria-label="PresenceHR home">
      <svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true">
        <path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8-8-12z" fill="none" stroke-width="3" stroke-linejoin="round"/>
        <path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <span>PresenceHR</span>
    </a>
    <div class="sign-in-story-copy">
      <span class="sign-in-eyebrow">Administration</span>
      <h1>Organization workspace.</h1>
      <p>Manage organization settings, people and HR operations from the administrator workspace.</p>
      <div class="admin-story-details" aria-hidden="true">
        <span>Organization</span><span>People</span><span>Reports</span>
      </div>
    </div>
    <span class="auth-foot">PresenceHR · Workforce management</span>
  </section>

  <section class="auth-main">
    <div class="auth-card">
      <span class="auth-role-caption">Administrator sign-in</span>
      <h2>Admin login</h2>
      <p class="auth-lead">Enter your administrator account details.</p>

      <form class="auth-form" data-login-form data-login-endpoint="/auth/admin/login" novalidate>
        <div class="field">
          <label for="email">Work email</label>
          <input id="email" name="email" type="email" required maxlength="255"
                 placeholder="admin@company.com" autocomplete="username" autofocus>
        </div>
        <div class="field">
          <div class="field-row">
            <label for="password">Password</label>
            <a class="field-link" href="{{ route('terviq.password.request') }}">Forgot password?</a>
          </div>
          <input id="password" name="password" type="password" required
                 placeholder="Enter your password" autocomplete="current-password">
        </div>
        <button class="button" type="submit">Sign in as Admin</button>
      </form>

      <div class="auth-feedback" data-feedback aria-live="polite"></div>

      <div class="auth-links">
        <a href="{{ route('terviq.login') }}">Employee &amp; HR sign-in</a>
        <a href="{{ route('terviq.home') }}">Back to PresenceHR</a>
      </div>
    </div>
  </section>
</main>
@endsection

@push('scripts')
<script src="{{ asset('js/auth/login.js') }}" defer></script>
@endpush