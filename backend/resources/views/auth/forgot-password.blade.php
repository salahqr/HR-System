
@extends('layouts.site')

@section('title', 'Reset your password | PresenceHR')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/forgot-password.css') }}">
@endpush

@section('content')
<main class="auth-page">

    <section class="auth-side">
        <a class="brand-lockup" href="{{ route('terviq.home') }}">
            <span>PresenceHR</span>
        </a>

        <div class="auth-story">
            <span class="eyebrow">ACCOUNT SUPPORT</span>

            <h1>Let's get you back to work.</h1>

            <p>
                Your team's workspace is just a step away.
                Recover your account securely and get back to managing your workday.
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
            <h2 data-password-help-title>Forgot your password?</h2>

            <p data-password-help-copy>
                Enter your work email and we'll send you a six-character reset code.
                The code expires in five minutes.
            </p>

            <div class="auth-feedback notice notice-warning" data-first-login-note hidden>
                This account needs a new password before you can continue.
            </div>

            <form
                class="auth-form"
                data-forgot-form
                data-reset-page-url="{{ route('terviq.password.reset') }}"
            >
                <div class="field">
                    <label for="email">Work email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        maxlength="255"
                        placeholder="name@company.com"
                    >
                </div>

                <button class="button" type="submit">Send reset code</button>
            </form>

            <div class="auth-feedback" data-feedback aria-live="polite"></div>

            <div class="auth-links">
                <a href="{{ route('terviq.login') }}">Back to sign in</a>
                <a href="{{ route('terviq.home') }}">Back to PresenceHR</a>
                <a data-reset-link hidden>Enter reset code</a>
            </div>
        </div>
    </section>
</main>
@endsection

@push('scripts')
<script src="{{ asset('js/auth/forgot-password.js') }}" defer></script>
@endpush
