@extends('layouts.adminlayout')
@section('title', 'Add employee | PresenceHR')
@section('page-title', 'Add employee')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/person-create.css') }}">
@endpush
@section('content')
<section class="person-create-page" data-person-create data-people-url="{{ route('terviq.admin.users.index') }}">
  <nav class="person-create-top" aria-label="Breadcrumb"><a href="{{ route('terviq.admin.users.index') }}">Employees</a><span aria-hidden="true">/</span><span>Add employee</span></nav>
  <div class="person-create-card">
    <header class="person-create-intro"><h1>Add employee</h1><p>Create an employee account and add the details needed to get started.</p></header>
    <form class="person-create-form" data-create-person-form novalidate>
      <div class="notice notice-error person-feedback" data-person-feedback role="alert" hidden></div>
      <section class="person-form-section" aria-labelledby="person-account-heading">
        <h2 id="person-account-heading">Account details</h2>
        <div class="person-form-grid">
          <div class="field person-field" data-field="name"><label for="create-name">Full name</label><input id="create-name" name="name" required maxlength="255" autocomplete="name"></div>
          <div class="field person-field" data-field="email"><label for="create-email">Work email</label><input id="create-email" name="email" type="email" required maxlength="255" autocomplete="email"></div>
          <div class="field person-field" data-field="password"><label for="create-password">Temporary password</label><input id="create-password" name="password" type="password" required minlength="8" autocomplete="new-password"><span class="field-help">At least 8 characters.</span></div>
          <div class="field person-field" data-field="password_confirmation"><label for="create-password-confirmation">Confirm password</label><input id="create-password-confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div>
          <div class="field person-field" data-field="role"><label for="create-role">Role</label><select id="create-role" name="role" required><option value="employee">Employee</option><option value="hr">HR</option><option value="admin">Admin</option></select></div>
          <div class="field person-field" data-field="department_id"><label for="create-department">Department <span class="field-help">Optional</span></label><select id="create-department" name="department_id" disabled><option value="">Loading departments…</option></select><span class="person-department-state" data-department-state aria-live="polite">Loading department list…</span></div>
        </div>
      </section>
      <section class="person-form-section" aria-labelledby="person-work-heading">
        <h2 id="person-work-heading">Work details</h2>
        <div class="person-form-grid">
          <div class="field person-field" data-field="job_title"><label for="create-job-title">Job title</label><input id="create-job-title" name="job_title" maxlength="255" autocomplete="organization-title"></div>
          <div class="field person-field" data-field="hire_date"><label for="create-hire-date">Hire date</label><input id="create-hire-date" name="hire_date" type="date"></div>
          <div class="field person-field" data-field="salary"><label for="create-salary">Salary</label><input id="create-salary" name="salary" type="number" min="0" step="0.01" inputmode="decimal"></div>
          <div class="field person-field" data-field="phone"><label for="create-phone">Phone</label><input id="create-phone" name="phone" maxlength="20" autocomplete="tel"></div>
          <div class="field person-field span-all" data-field="address"><label for="create-address">Address</label><textarea id="create-address" name="address" maxlength="500" autocomplete="street-address"></textarea></div>
        </div>
      </section>
      <section class="person-form-section" data-hr-fields aria-labelledby="person-hr-heading" hidden>
        <h2 id="person-hr-heading">HR responsibilities</h2>
        <div class="person-flag-box">
          <label class="person-check"><input type="checkbox" name="is_supervisor" value="1"><span>Assign HR supervisor access</span></label>
          <label class="person-check person-field" data-field="is_head_of_department"><input type="checkbox" name="is_head_of_department" value="1"><span>Set as head of the selected department</span></label>
          <p class="person-form-hint">These responsibilities are available to HR accounts only. Department head requires a department selection.</p>
        </div>
      </section>
       <p class="person-submit-note">New accounts must change their password at first sign-in.</p>
      <div class="person-department-state" data-form-status role="status" aria-live="polite"></div>
      <footer class="person-create-footer">
        <a class="button button-secondary" href="{{ route('terviq.admin.users.index') }}">Cancel</a>
         <button class="button" type="submit" data-submit-person disabled>Create employee account</button>
      </footer>
    </form>
  </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/person-create.js') }}" defer></script>
@endpush
