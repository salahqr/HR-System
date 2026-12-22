
@extends('layouts.site')

@section('title', 'Choose a new password | PresenceHR')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth/reset-password.css') }}">
@endpush

@section('content')
<main class="auth-page">

    <section class="auth-side">
        <a class="brand-lockup" href="{{ route('terviq.home') }}">
            <span>PresenceHR</span>
        </a>

        <div class="auth-story">
            <span class="eyebrow">ACCOUNT SECURITY</span>

            <h1>A fresh start for your workspace.</h1>

            <p>
                Choose a secure password to protect your account
                and keep your organization's information safe.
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
            <h2 data-reset-title>Set a new password</h2>

            <p data-reset-copy>
                Enter the code sent to your work email and choose a new password.
            </p>

            <div class="auth-feedback notice notice-warning" data-first-login-reset-note hidden>
                Your account must use a new password before opening the workspace.
            </div>

            <form class="auth-form" data-reset-form>
                <div class="field" data-reset-email-field>
                    <label for="reset-email">Work email</label>
                    <input
                        id="reset-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        maxlength="255"
                        placeholder="name@company.com"
                    >
                </div>

                <div class="field" data-reset-code-field>
                    <label for="reset-code">Six-character reset code</label>
                    <input
                        id="reset-code"
                        name="code"
                        type="text"
                        inputmode="text"
                        autocomplete="one-time-code"
                        minlength="6"
                        maxlength="6"
                        pattern="[A-Za-z0-9]{6}"
                        required
                        placeholder="Enter your code"
                    >
                </div>

                <div class="field">
                    <label for="password">New password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        minlength="8"
                        placeholder="At least 8 characters"
                    >
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        minlength="8"
                        placeholder="Enter your password again"
                    >
                </div>

                <button class="button" type="submit">Update password</button>
            </form>

            <div class="auth-feedback" data-feedback aria-live="polite"></div>

            <div class="auth-links">
                <a href="{{ route('terviq.login') }}">Back to sign in</a>
            </div>
        </div>
    </section>
</main>
@endsection

@push('scripts')
<script src="{{ asset('js/auth/reset-password.js') }}" defer></script>
@endpush
