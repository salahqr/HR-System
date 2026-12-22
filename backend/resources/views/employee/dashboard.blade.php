@extends('layouts.rolelayout')
@section('title', 'Dashboard | PresenceHR')
@section('role-label', 'Employee dashboard')
@section('role-key', 'employee')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/employee.css') }}">
@endpush
@section('content')
<section class="role-dashboard emp-page" data-emp-dashboard>
    <header class="emp-hero">
    <div class="emp-hero-main">
      <span class="emp-kicker">YOUR WORKDAY</span>
      <h1 data-greeting>Welcome back</h1>
      <p>Attendance, leave, salary and performance in one place.</p>
      <div class="emp-badges emp-chips" data-role-chips hidden></div>
    </div>
    <span class="emp-date" data-date></span>
  </header>

  @unless(request()->query('mode') === 'admin-preview')
    <div class="emp-toolbar">
      @include('employee.partials.nav', ['active' => 'dashboard'])
    </div>
  @endunless
  
  <div class="notice notice-error" data-access-error role="alert" hidden></div>
  <div class="notice notice-error" data-error role="alert" hidden></div>

  <section class="emp-cards" aria-label="Your workday at a glance">
    <article class="emp-card">
      <div class="emp-card-top">
        <span class="emp-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
      </div>
      <p class="emp-card-label">Today’s attendance</p>
      <div class="emp-value-row">
        <span data-today-badge><span class="emp-badge">--</span></span>
        <strong class="emp-value" data-today-time>--</strong>
      </div>
      <p class="emp-card-note" data-today-note>Checking today’s record…</p>
    </article>

    <article class="emp-card">
      <div class="emp-card-top">
        <span class="emp-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></span>
        <a class="emp-link" href="{{ route('terviq.employee.profile', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : []) }}#leave">View leave</a>
      </div>
      <p class="emp-card-label">Leave balance</p>
      <p class="emp-value"><span data-leave-left>--</span> <small>days left</small></p>
      <p class="emp-card-note">Medical and normal leave this year</p>
    </article>

    <article class="emp-card">
      <div class="emp-card-top">
        <span class="emp-icon emp-icon-accent" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="13" rx="2"/><circle cx="12" cy="12.5" r="2.5"/></svg></span>
      </div>
      <p class="emp-card-label">Salary</p>
      <p class="emp-value emp-value-money" data-salary>--</p>
      <p class="emp-card-note">Set by HR</p>
    </article>

    <article class="emp-card">
      <div class="emp-card-top">
        <span class="emp-icon emp-icon-accent" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/></svg></span>
        <a class="emp-link" href="{{ route('terviq.employee.profile', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : []) }}#records">View records</a>
      </div>
      <p class="emp-card-label">Open strikes</p>
      <p class="emp-value" data-open-strikes>--</p>
      <p class="emp-card-note" data-open-warnings>Checking your warnings…</p>
    </article>

  </section>

  <section class="emp-grid-2 emp-overview-grid">
    <article class="emp-panel emp-panel-attendance" id="employee-attendance">
      <div class="emp-panel-head">
        <div><span class="emp-panel-kicker">TIME · YOUR RECORD</span><h2>Attendance</h2></div>
        <select class="control" data-period aria-label="Attendance period">
          <option value="month">This month</option>
          <option value="last_month">Last month</option>
          <option value="three_months">Last 3 months</option>
        </select>
      </div>
      <div class="emp-stack" data-attendance-bar></div>
      <div class="emp-legend" data-attendance-legend><p class="emp-muted">Loading attendance…</p></div>
      <div class="emp-foot"><span>Days counted</span><strong data-working-days>--</strong></div>
    </article>

    <article class="emp-panel emp-panel-leave" id="employee-leave">
      <div class="emp-panel-head"><div><span class="emp-panel-kicker">TIME AWAY</span><h2>Leave balance</h2></div></div>
      <div class="emp-list" data-leave-balance><p class="emp-muted">Loading leave balance…</p></div>
      <div class="emp-foot"><span>Total allowance</span><strong data-leave-total>--</strong></div>
    </article>

    <article class="emp-panel" id="employee-appraisals">
      <div class="emp-panel-head"><div><span class="emp-panel-kicker">GROWTH · PERFORMANCE</span><h2>My appraisals</h2></div></div>
      <div data-appraisal-summary><p class="emp-muted">Loading appraisals…</p></div>
      <div class="emp-foot"><a class="emp-link" href="{{ route('terviq.employee.appraisals', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : []) }}">Open my appraisals</a></div>
    </article>
  </section>

  <section class="emp-panel emp-requests-panel" id="employee-leave-requests">
    <div class="emp-panel-head">
      <h2>Recent leave requests</h2>
      <a class="button button-primary" href="{{ route('terviq.employee.profile', request()->query('mode') === 'personal' ? ['mode' => 'personal', 'request' => 1] : ['request' => 1]) }}#leave">Request leave</a>
    </div>
    <div data-request-list><p class="emp-muted">Loading leave requests…</p></div>
    <div class="emp-foot"><a class="emp-link" href="{{ route('terviq.employee.profile', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : []) }}#leave">See all leave requests</a></div>
  </section>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/employee/common.js') }}" defer></script>
<script src="{{ asset('js/employee/dashboard.js') }}" defer></script>
@endpush
