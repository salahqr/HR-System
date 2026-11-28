@extends('layouts.rolelayout')
@section('title', 'HR workspace | TERVIQ')
@section('role-label', 'HR workspace')
@section('role-key', 'hr')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/role/hr-dashboard.css') }}">
@endpush
@section('content')
<section class="role-dashboard" data-hr-dashboard data-project-route-template="{{ route('terviq.admin.projects.show', ['id' => '__TERVIQ_PROJECT_ID__']) }}">
  <header class="role-page-heading">
    <div>
      <span class="eyebrow">PEOPLE · TIME · SUPPORT</span>
      <h1>HR workspace</h1>
      <p>Keep a clear view of attendance and leave requests within the access your account has been granted.</p>
    </div>
    <span class="role-heading-mark" aria-hidden="true">HR</span>
  </header>
  <section class="panel hr-profile-panel" aria-labelledby="hr-profile-title">
    <div class="hr-profile-symbol" aria-hidden="true">T</div>
    <div class="hr-profile-copy">
      <span class="eyebrow">SIGNED IN AS</span>
      <h2 id="hr-profile-title" data-hr-profile-name>Loading your profile…</h2>
      <p data-hr-profile-meta>Checking account details</p>
    </div>
    <span class="hr-access-label"><span aria-hidden="true"></span>Permission-aware workspace</span>
  </section>
  <section class="panel role-data-panel" id="hr-attendance" aria-labelledby="hr-attendance-title">
    <div class="role-panel-heading">
      <div><span class="eyebrow">TIME RECORDS</span><h2 id="hr-attendance-title">Recent attendance</h2><p>Records available to your HR account, supplied directly by the service.</p></div>
      <span class="role-live-label"><span aria-hidden="true"></span>Current data</span>
    </div>
    <div data-hr-attendance><div class="loading-state">Loading attendance…</div></div>
    <div class="pagination" data-hr-pagination></div>
    <a class="hr-panel-link" href="{{ route('terviq.admin.attendance.index') }}">Open attendance filters and corrections</a>
  </section>
  <section class="panel hr-leave-panel" id="hr-leave" aria-labelledby="hr-leave-title">
    <div class="role-panel-heading hr-leave-heading">
      <div><span class="eyebrow">REQUESTS · REVIEW</span><h2 id="hr-leave-title">Leave requests</h2><p>Review requests in your role-scoped queue. A decision is final once accepted by the service.</p></div>
      <label class="hr-filter-label" for="hr-leave-filter">Show
        <select class="control" id="hr-leave-filter" data-hr-leave-filter>
          <option value="">All requests</option>
          <option value="pending">Pending</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </label>
    </div>
    <div data-hr-leave aria-live="polite"><div class="loading-state">Loading leave requests…</div></div>
    <div class="pagination" data-hr-leave-pagination></div>
    <a class="hr-panel-link" href="{{ route('terviq.admin.leave-requests.index') }}">Open leave request queue</a>
  </section>
  <div class="hr-operations-grid">
    <section class="panel hr-compact-panel" id="hr-employees" aria-labelledby="hr-employees-title">
      <div class="role-panel-heading">
        <div><span class="eyebrow">PEOPLE DIRECTORY</span><h2 id="hr-employees-title">Employees</h2><p>People visible to your HR account.</p></div>
        <span class="hr-section-mark" aria-hidden="true">01</span>
      </div>
      <div data-hr-employees><div class="loading-state">Loading people…</div></div>
      <div class="pagination" data-hr-employees-pagination></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.users.index') }}">Open employee directory</a>
    </section>
    <section class="panel hr-compact-panel" id="hr-departments" aria-labelledby="hr-departments-title">
      <div class="role-panel-heading">
        <div><span class="eyebrow">TEAM STRUCTURE</span><h2 id="hr-departments-title">Departments</h2><p>Search for an active account and assign or clear the department head.</p></div>
        <span class="hr-section-mark" aria-hidden="true">02</span>
      </div>
      <p class="hr-head-scope-note" data-hr-head-scope>Loading the account visibility for this role…</p>
      <div data-hr-departments><div class="loading-state">Loading departments…</div></div>
      <div class="pagination" data-hr-department-pagination></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.departments.index') }}">Open department settings</a>
    </section>
    <section class="panel hr-compact-panel hr-discipline-panel" id="hr-discipline" aria-labelledby="hr-discipline-title">
      <div class="role-panel-heading">
        <div><span class="eyebrow">PEOPLE SUPPORT</span><h2 id="hr-discipline-title">Warnings &amp; strikes</h2><p>Current active records returned by the HR endpoints.</p></div>
        <span class="hr-section-mark" aria-hidden="true">03</span>
      </div>
      <div data-hr-discipline><div class="loading-state">Loading discipline records…</div></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.discipline.index') }}">Open warning and strike controls</a>
    </section>
    <section class="panel hr-compact-panel" id="hr-projects" aria-labelledby="hr-projects-title">
      <div class="role-panel-heading">
        <div><span class="eyebrow">TEAM DELIVERY</span><h2 id="hr-projects-title">Projects</h2><p>Current projects visible to your HR account.</p></div>
        <span class="hr-section-mark" aria-hidden="true">04</span>
      </div>
      <div data-hr-projects><div class="loading-state">Loading projects…</div></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.projects.index') }}">Open project workspace</a>
    </section>
  </div>
  <p class="role-security-note">Your access to attendance and leave decisions is determined by your account permissions. No payroll information is shown here.</p>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/role/hr-dashboard.js') }}" defer></script>
@endpush
