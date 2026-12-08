@extends('layouts.adminlayout')
@section('title', 'Admin dashboard | PresenceHR')
@section('page-title', 'Dashboard')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
@endpush
@section('content')
<section class="admin-dashboard" data-admin-dashboard data-user-profile-route-template="{{ route('terviq.admin.users.show', ['id' => '__TERVIQ_USER_ID__']) }}">
  <div class="page-heading dashboard-heading">
    <div><span class="eyebrow">ADMIN WORKSPACE / TODAY</span><h1>A clear view of your employees and day.</h1><p>Current operations, from the data your team is working with now.</p></div>
    <time class="dashboard-date" data-dashboard-date></time>
  </div>
  <div class="notice notice-error dashboard-error" data-dashboard-error role="alert" hidden></div>
  <section class="dashboard-metrics" aria-label="Organization snapshot">
    <article class="dashboard-metric people"><span>Employees</span><strong data-metric="people">—</strong><small data-metric-detail="people">Loading employee totals…</small></article>
    <article class="dashboard-metric present"><span>Present today</span><strong data-metric="present">—</strong><small data-metric-detail="present">Loading today's attendance…</small></article>
    <article class="dashboard-metric leave"><span>Pending leave</span><strong data-metric="leave">—</strong><small data-metric-detail="leave">Loading requests…</small></article>
    <article class="dashboard-metric strikes"><span>Active strikes</span><strong data-metric="strikes">—</strong><small data-metric-detail="strikes">Loading discipline totals…</small></article>
  </section>
  <div class="dashboard-main-grid">
    <section class="dashboard-panel" aria-labelledby="attendance-chart-title">
      <div class="dashboard-panel-head"><div><h2 id="attendance-chart-title">Attendance status today</h2><p>Daily counts by status. No historical comparison is available here.</p></div><a class="dashboard-panel-link" href="{{ route('terviq.admin.attendance.index') }}">Open attendance</a></div>
      <div class="attendance-chart" data-attendance-chart role="img" aria-label="Today's attendance counts loading"></div>
      <p class="attendance-empty" data-attendance-empty hidden>There are no attendance records in any status today.</p>
      <div class="dashboard-ops-strip" aria-label="Operations snapshot">
        <h3>Operations snapshot</h3>
        <div class="dashboard-ops-grid">
          <div><span>Active departments</span><strong data-metric="departments">—</strong></div>
          <div><span>Without a department head</span><strong data-metric="without-head">—</strong></div>
          <div><span>Face enrollment needed</span><strong data-metric="face-enrollment">—</strong></div>
          <div><span>Open projects</span><strong data-metric="projects">—</strong></div>
        </div>
      </div>
    </section>
    <div class="dashboard-side-stack">
      <section class="dashboard-panel">
        <div class="dashboard-panel-head"><div><h2>Quick actions</h2><p>Go directly to a supported Admin workflow.</p></div></div>
        <nav class="dashboard-action-list" aria-label="Quick actions">
          <a class="dashboard-action" href="{{ route('terviq.admin.users.index') }}?create=1"><span class="dashboard-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M19 8v6m-3-3h6"/></svg></span><span><strong>Add employee</strong><small>Create an employee, HR or Admin account</small></span><span class="dashboard-action-arrow" aria-hidden="true">→</span></a>
          <a class="dashboard-action" href="{{ route('terviq.admin.attendance.index') }}"><span class="dashboard-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span><strong>Review attendance</strong><small>Find a record or make a correction</small></span><span class="dashboard-action-arrow" aria-hidden="true">→</span></a>
          <a class="dashboard-action" href="{{ route('terviq.admin.leave-requests.index') }}"><span class="dashboard-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4m8-4v4M3 10h18M8 14h5"/></svg></span><span><strong>Review leave requests</strong><small>See items waiting for a decision</small></span><span class="dashboard-action-arrow" aria-hidden="true">→</span></a>
          <a class="dashboard-action" href="{{ route('terviq.admin.discipline.index') }}"><span class="dashboard-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m12 3 9 17H3z"/><path d="M12 9v5m0 3h.01"/></svg></span><span><strong>Review warnings &amp; strikes</strong><small>Check active discipline records</small></span><span class="dashboard-action-arrow" aria-hidden="true">→</span></a>
          <a class="dashboard-action" href="{{ route('terviq.admin.departments.index') }}"><span class="dashboard-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4m8-4v4M3 10h18M8 14h3m2 0h3"/></svg></span><span><strong>Manage departments</strong><small>Review department structure and heads</small></span><span class="dashboard-action-arrow" aria-hidden="true">→</span></a>
        </nav>
      </section>
    </div>
  </div>
  <div class="dashboard-records-grid">
    <section class="dashboard-panel">
      <div class="dashboard-panel-head"><div><h2>Newest active employees</h2><p>Active employee, HR and Admin accounts.</p></div><a class="dashboard-panel-link" href="{{ route('terviq.admin.users.index') }}">View all employees</a></div>
      <div data-dashboard-people><div class="dashboard-loading" aria-label="Loading employees"><span></span><span></span><span></span></div></div>
    </section>
    <section class="dashboard-panel">
      <div class="dashboard-panel-head"><div><h2>Pending leave</h2><p>Requests waiting for a decision.</p></div><a class="dashboard-panel-link" href="{{ route('terviq.admin.leave-requests.index') }}">Open requests</a></div>
      <div data-dashboard-leave><div class="dashboard-loading" aria-label="Loading pending leave"><span></span><span></span></div></div>
    </section>
    <section class="dashboard-panel">
      <div class="dashboard-panel-head"><div><h2>Recent strikes</h2><p>Review the record or revoke it with a reason.</p></div><a class="dashboard-panel-link" href="{{ route('terviq.admin.discipline.index') }}">Open discipline</a></div>
      <div data-dashboard-strikes><div class="dashboard-loading" aria-label="Loading recent strikes"><span></span><span></span></div></div>
    </section>
  </div>
  <dialog class="dialog" data-dashboard-revoke-dialog aria-labelledby="dashboard-revoke-title">
    <form data-dashboard-revoke-form>
      <header class="dialog-header"><h2 id="dashboard-revoke-title">Revoke this strike?</h2><button class="icon-button" type="button" data-close-dashboard-revoke aria-label="Close">×</button></header>
      <div class="dialog-body">
        <p class="revoke-dialog-person" data-dashboard-revoke-person></p>
        <div class="field"><label for="dashboard-revoke-reason">Reason for revoking</label><textarea id="dashboard-revoke-reason" name="reason" required maxlength="255"></textarea></div>
        <div class="sr-status" data-dashboard-revoke-feedback aria-live="polite"></div>
      </div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-dashboard-revoke>Cancel</button><button class="button button-danger" type="submit"><span data-button-label>Revoke strike</span></button></footer>
    </form>
  </dialog>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/dashboard.js') }}" defer></script>
@endpush
