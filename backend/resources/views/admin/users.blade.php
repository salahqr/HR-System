@extends('layouts.adminlayout')
@section('title', 'Employees | PresenceHR')
@section('page-title', 'Employees')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/users.css') }}">
<link rel="stylesheet" href="{{ asset('css/people-pages.css') }}">
<link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush
@section('content')
<section class="people-page employee-directory" data-page-workspace data-users-page data-user-profile-route-template="{{ route('terviq.admin.users.show', ['id' => '__TERVIQ_USER_ID__']) }}">
  <div class="page-heading">
    <div><span class="dept-eyebrow">PEOPLE DIRECTORY</span><h1>Employees</h1><p data-directory-description>Find a person, update their HR record, or restore an archived account.</p></div>
      <button class="button" type="button" data-open-create hidden>Add employee</button>
  </div>
  <div class="notice" role="note"><span class="notice-icon" aria-hidden="true">i</span><span data-directory-scope>Search employee, HR and Admin accounts by name, title or department. Archived profiles remain available through the record filter.</span></div>
  <section class="page-insights" data-admin-insights="employees" aria-label="Employee and account totals"><div class="page-insights-loading">Loading live workspace statistics…</div></section>
  <section class="table-shell" aria-label="Employee directory">
    <div class="table-tools">
      <div class="toolbar-row people-toolbar">
        <div class="field search-field"><label for="people-search">Employee name</label><input id="people-search" class="control" type="search" placeholder="Search employees"></div>
        <div class="field"><label for="people-job">Job title</label><input id="people-job" class="control" type="search" placeholder="Filter by title"></div>
        <div class="field"><label for="people-department">Department</label><select id="people-department" class="control"><option value="">All departments</option></select></div>
        <div class="field"><label for="people-status">Account status</label><select id="people-status" class="control"><option value="active">Active</option><option value="archived">Archived</option><option value="all">All</option></select></div>
      </div>
    </div>
    <div data-people-table><div class="loading-state">Loading employees…</div></div>
    <div class="pagination" data-people-pagination></div>
  </section>
  <section class="workspace-page" data-person-dialog hidden aria-labelledby="person-dialog-heading">
    <form class="dialog-form" data-person-form>
      <header class="dialog-header"><h2 id="person-dialog-heading" data-dialog-title>Add employee</h2><button class="button button-secondary" type="button" data-close-dialog>Back to employees</button></header>
      <div class="dialog-body">
        <div class="form-grid">
          <div class="person-form-section span-all"><span>01</span><h3>Personal information</h3></div>
          <div class="field"><label for="person-name">Full name</label><input id="person-name" name="name" required maxlength="255"></div>
          <div class="field"><label for="person-email">Work email</label><input id="person-email" name="email" type="email" required maxlength="255"></div>
          <div class="field" data-password-field><label for="person-password">Temporary password</label><input id="person-password" name="password" type="password" minlength="8" autocomplete="new-password"></div>
          <div class="field" data-password-field><label for="person-password-confirmation">Confirm password</label><input id="person-password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password"></div>
          <div class="person-form-section span-all"><span>02</span><h3>Employment details</h3></div>
          <div class="field"><label for="person-role">Role</label><select id="person-role" name="role" required><option value="employee">Employee</option><option value="hr">HR</option><option value="admin">Admin</option></select></div>
          <div class="field"><label for="person-department">Department</label><select id="person-department" name="department_id"><option value="">No department</option></select></div>
          <div class="field"><label for="person-title">Job title</label><input id="person-title" name="job_title"></div>
          <div class="field"><label for="person-hire-date">Hire date</label><input id="person-hire-date" name="hire_date" type="date"></div>
          <div class="person-form-section span-all"><span>03</span><h3>Contact and salary</h3></div>
          <div class="field"><label for="person-salary">Salary information</label><input id="person-salary" name="salary" type="number" min="0" step="0.01"></div>
          <div class="field"><label for="person-phone">Phone</label><input id="person-phone" name="phone" maxlength="20"></div>
          <div class="field span-all"><label for="person-address">Address</label><textarea id="person-address" name="address" maxlength="500"></textarea></div>
           <label class="field" data-supervisor-field><span class="field-label">HR supervisor</span><span><input type="checkbox" name="is_supervisor" value="1"> Assign supervisor access</span></label>
           <label class="field" data-head-field><span class="field-label">Department head</span><span><input type="checkbox" name="is_head_of_department" value="1"> Assign department head</span></label>
        </div>
        <p class="user-form-note">New accounts must change their password at first sign-in. Medical and normal leave allowances are not editable through this API.</p>
        <div class="sr-status" data-form-feedback aria-live="polite"></div>
      </div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-dialog>Cancel</button><button class="button" type="submit">Save employee</button></footer>
    </form>
  </section>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/users.js') }}?v=2" defer></script>
@endpush
