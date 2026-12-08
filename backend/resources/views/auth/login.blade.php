@extends('layouts.site')
@section('title', 'Sign in | PresenceHR')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">
@endpush
@section('content')
<main class="auth-page">
  <section class="auth-side">
    <a class="brand-lockup" href="{{ route('terviq.home') }}">
      <svg class="brand-mark" viewBox="0 0 40 40" role="img" aria-label="PresenceHR"><path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/><path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span>PresenceHR</span>
    </a>

    <div class="auth-story">
      <h1>Your workday, in one clear workspace.</h1>
      <p>Sign in to continue to the HR and project workspace for your organization.</p>
      <ul class="auth-features">
        <li>
          <span class="auth-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c.6-3.4 3-5.2 6-5.2s5.4 1.8 6 5.2"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6M18 14.9c1.8.6 2.8 2.2 3 4.6"/></svg></span>
          <div><strong>People and departments</strong><span>Employee records, teams and department information in one place.</span></div>
        </li>
        <li>
          <span class="auth-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>
          <div><strong>Attendance and leave</strong><span>Check in, review your attendance history and request leave.</span></div>
        </li>
        <li>
          <span class="auth-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="4" width="17" height="16" rx="2.5"/><path d="M8 4v16M13 9h4M13 13h4"/></svg></span>
          <div><strong>Project work</strong><span>Follow tasks and delivery where your organization enables it.</span></div>
        </li>
      </ul>
    </div>

    <span class="auth-foot">PresenceHR &middot; HR and project management</span>
  </section>

  <section class="auth-main">
    <div class="auth-card">

      {{-- View 1: email + password --}}
      <div class="auth-view" data-view="login">
        <h2>Welcome back</h2>
        <p class="auth-lead">Enter your work account details to sign in.</p>

        <form class="auth-form" data-login-form novalidate>
          <div class="field">
            <label for="email">Work email</label>
            <input id="email" name="email" type="email" autocomplete="username" required maxlength="255" placeholder="name@company.com" autofocus>
          </div>
          <div class="field">
            <div class="field-row">
              <label for="password">Password</label>
              <a class="field-link" href="{{ route('terviq.password.request') }}">Forgot password?</a>
            </div>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
          </div>
          <button class="button" type="submit">Sign in</button>
        </form>

        <div class="auth-feedback" data-feedback aria-live="polite"></div>

        <div class="auth-divider" role="separator"><span>or</span></div>

        <button class="button button-secondary view-switch" type="button" data-show-view="scan">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><circle cx="12" cy="11" r="3"/><path d="M7.5 17c.8-2 2.5-3 4.5-3s3.7 1 4.5 3"/></svg>
          <span>Check in with camera</span>
        </button>

        <div class="auth-links"><a href="{{ route('terviq.home') }}">Back to PresenceHR</a></div>
      </div>

      {{-- View 2: attendance scan --}}
      <div class="auth-view" data-view="scan" hidden>
        <section class="face-scan-card" data-face-attendance-scan aria-labelledby="face-scan-title">
          <h2 id="face-scan-title">Attendance scan</h2>
          <p class="auth-lead">Use the camera check-in made available by your organization.</p>

          <div class="face-scan-stage" data-face-scan-camera>
            <video data-face-scan-video playsinline muted aria-label="Attendance scan camera preview"></video>
            <div class="face-scan-placeholder" data-face-scan-placeholder>
              <span class="face-scan-frame" aria-hidden="true"></span>
              <span>Camera preview will appear when you begin scanning.</span>
            </div>
          </div>

          <p class="face-scan-status" data-face-scan-status aria-live="polite">Camera is off.</p>
          <button class="button face-scan-action" type="button" data-face-scan-start>Start attendance scan</button>
        </section>

        <div class="auth-divider" role="separator"><span>or</span></div>

        <button class="button button-secondary view-switch" type="button" data-show-view="login">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
          <span>Sign in with email and password</span>
        </button>
      </div>

    </div>
  </section>
</main>
@endsection
@push('scripts')
<script src="{{ asset('js/face-camera.js') }}" defer></script>
<script src="{{ asset('js/auth/login.js') }}" defer></script>
<script src="{{ asset('js/auth/face-attendance.js') }}" defer></script>
<script defer>
document.addEventListener("DOMContentLoaded", function () {
  var views = document.querySelectorAll("[data-view]");
  document.querySelectorAll("[data-show-view]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var target = btn.getAttribute("data-show-view");
      views.forEach(function (v) { v.hidden = v.getAttribute("data-view") !== target; });
      var focusEl = target === "login"
        ? document.getElementById("email")
        : document.querySelector("[data-face-scan-start]");
      if (focusEl) focusEl.focus();
    });
  });
});
</script>
@endpush