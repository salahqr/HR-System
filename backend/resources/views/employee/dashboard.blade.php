@extends('layouts.rolelayout')
@section('title', 'Dashboard | PresenceHR')
@section('role-label', 'Employee dashboard')
@section('role-key', 'employee')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/employee.css') }}">
@endpush
@section('content')
<section class="role-dashboard emp-page" data-emp-dashboard data-projects-url="{{ route('terviq.employee.projects', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : [], false) }}">
    <header class="emp-hero">
    <div class="emp-hero-main">
      <span class="emp-kicker">YOUR WORKDAY</span>
      <h1 data-greeting>Welcome back</h1>
      <p>Here is your work summary.</p>
      <div class="emp-badges emp-chips" data-role-chips hidden></div>
    </div>
    <span class="emp-date" data-date></span>
  </header>

  <div class="emp-toolbar">
    @include('employee.partials.nav', ['active' => 'dashboard'])
    <div class="emp-management-actions" data-dashboard-actions hidden>
      <a class="button emp-action" data-dashboard-project-create hidden href="{{ route('terviq.employee.projects', request()->query('mode') === 'personal' ? ['mode' => 'personal', 'create' => 1] : ['create' => 1], false) }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        <span>Add project</span>
      </a>
      <a class="button button-secondary emp-action" data-dashboard-department-settings hidden href="{{ route('terviq.employee.projects', request()->query('mode') === 'personal' ? ['mode' => 'personal', 'edit_department' => 1] : ['edit_department' => 1], false) }}#department">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V8l8-5 8 5v13M9 21v-6h6v6"/></svg>
        <span>Update department</span>
      </a>
    </div>
  </div>
  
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

    <article class="emp-card">
      <div class="emp-card-top">
        <span class="emp-icon emp-icon-accent" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></span>
        <a class="emp-link" href="{{ route('terviq.employee.projects', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : []) }}">View projects</a>
      </div>
      <p class="emp-card-label">Active projects</p>
      <p class="emp-value" data-active-projects>--</p>
      <p class="emp-card-note" data-open-tasks>Checking your tasks…</p>
    </article>
  </section>

  <section class="emp-grid-3 emp-overview-grid">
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

    <article class="emp-panel emp-panel-projects" id="employee-projects">
      <div class="emp-panel-head"><div><span class="emp-panel-kicker">DELIVERY · ACTIVE WORK</span><h2>My projects</h2></div></div>
      <div data-project-list><p class="emp-muted">Loading projects…</p></div>
      <div class="emp-foot"><a class="emp-link" href="{{ route('terviq.employee.projects', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : []) }}">Open all projects</a></div>
    </article>
  </section>

  {{-- Shown by dashboard.js only for a project lead or a department head. --}}
  <section class="emp-panel" data-managed-panel hidden>
    <div class="emp-panel-head">
      <div>
        <h2>Projects you manage</h2>
        <p class="emp-muted">Open one from the Projects page to add tasks or change the team.</p>
      </div>
       <a class="button button-secondary" href="{{ route('terviq.employee.projects', request()->query('mode') === 'personal' ? ['mode' => 'personal'] : []) }}">Manage projects</a>
    </div>
    <div data-managed-list></div>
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