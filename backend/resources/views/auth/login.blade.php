@extends('layouts.site')

@php
    $portalLabel = match ($loginRole ?? '') {
        'admin' => 'Administrator',
        'hr' => 'HR team',
        'employee' => 'Employee',
        default => 'Employee & HR',
    };
@endphp

@section('title', 'Sign in · ' . $portalLabel . ' | PresenceHR')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/login.css') }}">
<link rel="stylesheet" href="{{ asset('css/auth/sign-in-pages.css') }}?v=1">

<link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush

@section('content')
<main class="auth-page sign-in-page normal-sign-in">

    <section class="auth-side">
        <a class="brand-lockup" href="{{ route('terviq.home') }}">
            <svg class="brand-mark" viewBox="0 0 40 40" role="img" aria-label="PresenceHR">
                <path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/>
                <path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>PresenceHR</span>
        </a>

        <div class="auth-story">
            <span class="eyebrow">YOUR WORKPLACE, CONNECTED</span>

            <h1>Everything about your people, in one place.</h1>

            <p>
                A clearer way to manage your workforce, track attendance
                and keep everyday work moving.
            </p>

            <div class="auth-dashboard" aria-label="Decorative workforce dashboard preview">

                <div class="auth-dashboard-top">
                    <div class="auth-dashboard-heading">
                        <strong>Workforce overview</strong>
                        <span>Organization snapshot</span>
                    </div>
                    <span class="auth-live">Live workspace</span>
                </div>

                <div class="auth-dashboard-stats">
                    <div class="auth-stat">
                        <span class="auth-stat-label">Total employees</span>
                        <strong class="auth-stat-value">124</strong>
                        <small class="auth-stat-change">+8 this month</small>
                    </div>

                    <div class="auth-stat">
                        <span class="auth-stat-label">Attendance</span>
                        <strong class="auth-stat-value">96<small>%</small></strong>
                        <small class="auth-stat-change">Today's overview</small>
                    </div>

                    <div class="auth-stat">
                        <span class="auth-stat-label">Departments</span>
                        <strong class="auth-stat-value">08</strong>
                        <small class="auth-stat-change">Across your company</small>
                    </div>
                </div>

                <div class="auth-dashboard-activity">
                    <div class="auth-activity-heading">
                        <strong>Attendance overview</strong>
                        <span>Weekly activity</span>
                    </div>

                    <div class="auth-chart">
                        <div class="auth-chart-column">
                            <span style="height: 55%"></span>
                            <small>Sun</small>
                        </div>
                        <div class="auth-chart-column">
                            <span style="height: 78%"></span>
                            <small>Mon</small>
                        </div>
                        <div class="auth-chart-column">
                            <span style="height: 65%"></span>
                            <small>Tue</small>
                        </div>
                        <div class="auth-chart-column">
                            <span style="height: 92%"></span>
                            <small>Wed</small>
                        </div>
                        <div class="auth-chart-column">
                            <span style="height: 73%"></span>
                            <small>Thu</small>
                        </div>
                    </div>
                </div>

                <div class="auth-dashboard-bottom">
                    <div class="auth-team" aria-hidden="true">
                        <span class="auth-avatar">SA</span>
                        <span class="auth-avatar">AM</span>
                        <span class="auth-avatar">RK</span>
                        <span class="auth-avatar">+5</span>
                        <span class="auth-team-label">Your team</span>
                    </div>
                    <span class="auth-dashboard-caption">People · Attendance · Teams</span>
                </div>
            </div>

        </div>

        <span class="auth-foot">PresenceHR · Workforce management</span>
    </section>

    <section class="auth-main">
        <div class="auth-card">

            {{-- View 1: email + password --}}
            <div class="auth-view" data-view="login">
                <span class="auth-role-caption">Employee &amp; HR sign-in</span>
                <h2>Welcome back</h2>
                <p class="auth-lead">Use your work account to open your employee or HR workspace.</p>

                <form class="auth-form" data-login-form data-login-endpoint="/auth/login" novalidate>
                    <div class="field">
                        <label for="email">Work email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="username"
                            required
                            maxlength="255"
                            placeholder="name@company.com"
                            autofocus
                        >
                    </div>

                    <div class="field">
                        <div class="field-row">
                            <label for="password">Password</label>
                            <a class="field-link" href="{{ route('terviq.password.request') }}">
                                Forgot password?
                            </a>
                        </div>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button class="button" type="submit">Sign in to your workspace</button>
                </form>

                <div class="auth-feedback" data-feedback aria-live="polite"></div>

                <div class="auth-divider" role="separator">
                    <span>or</span>
                </div>

                <button class="button button-secondary view-switch" type="button" data-show-view="scan">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/>
                        <circle cx="12" cy="11" r="3"/>
                        <path d="M7.5 17c.8-2 2.5-3 4.5-3s3.7 1 4.5 3"/>
                    </svg>
                    <span>Check in with camera</span>
                </button>

                <div class="auth-links">
                    <a href="{{ route('terviq.home') }}">Back to PresenceHR home</a>
                </div>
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

                    <p class="face-scan-status" data-face-scan-status aria-live="polite">
                        Camera is off.
                    </p>

                    <button class="button face-scan-action" type="button" data-face-scan-start>
                        Start attendance scan
                    </button>
                </section>

                <div class="auth-divider" role="separator">
                    <span>or</span>
                </div>

                <button class="button button-secondary view-switch" type="button" data-show-view="login">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="10" width="16" height="10" rx="2"/>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    </svg>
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

            views.forEach(function (view) {
                view.hidden = view.getAttribute("data-view") !== target;
            });

            var focusEl = target === "login"
                ? document.getElementById("email")
                : document.querySelector("[data-face-scan-start]");

            if (focusEl) focusEl.focus();
        });
    });
});
</script>
@endpush