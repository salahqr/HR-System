@extends('layouts.rolelayout')
@section('title', 'My workspace | TERVIQ')
@section('role-label', 'Employee workspace')
@section('role-key', 'employee')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/role/employee-dashboard.css') }}">
@endpush
@section('content')
<section class="role-dashboard employee-dashboard" data-employee-dashboard data-project-route-template="{{ route('terviq.admin.projects.show', ['id' => '__TERVIQ_PROJECT_ID__']) }}">
  <header class="role-page-heading">
    <div>
      <span class="eyebrow">YOUR WORK · YOUR DETAILS</span>
      <h1>Your workspace</h1>
      <p>A clear view of your day, your team, and the work currently in your hands.</p>
    </div>
    <span class="role-heading-mark employee-mark" aria-hidden="true">ME</span>
  </header>
  <section class="panel employee-profile-panel" aria-labelledby="employee-profile-title">
    <div class="employee-profile-symbol" aria-hidden="true" data-profile-initials>—</div>
    <div class="employee-profile-copy">
      <span class="eyebrow">YOUR ACCOUNT</span>
      <h2 id="employee-profile-title" data-profile-name>Loading your profile…</h2>
      <p data-profile-meta>Checking account details</p>
    </div>
    <span class="employee-profile-tag">Personal workspace</span>
    <button class="button button-secondary employee-profile-edit" type="button" data-edit-my-profile>Edit contact details</button>
  </section>
  <div class="employee-info-grid">
    <section class="panel employee-info-panel" id="employee-attendance" aria-labelledby="today-title">
      <div class="role-panel-heading"><div><span class="eyebrow">TODAY</span><h2 id="today-title">Your attendance</h2><p data-today-date>Checking your latest record…</p></div><span class="panel-glyph" aria-hidden="true">01</span></div>
      <div data-today-attendance><div class="loading-state">Loading attendance…</div></div>
    </section>
    <section class="panel employee-info-panel" id="employee-department" aria-labelledby="department-title">
      <div class="role-panel-heading"><div><span class="eyebrow">YOUR TEAM</span><h2 id="department-title">Your department</h2><p>Schedule and department contact.</p></div><span class="panel-glyph panel-glyph-accent" aria-hidden="true">02</span></div>
      <div data-my-department><div class="loading-state">Loading department…</div></div>
    </section>
  </div>
  <section class="panel employee-work-panel" data-my-work>
    <div class="role-panel-heading employee-work-heading">
      <div><span class="eyebrow">WHAT’S MOVING</span><h2>My projects and tasks</h2><p>Current project work and tasks assigned to you.</p></div>
      <span class="employee-work-caption">Updates save to your workspace</span>
    </div>
    <div class="employee-work-grid">
      <section id="employee-projects" aria-labelledby="my-projects-title">
        <h3 id="my-projects-title">Projects</h3>
        <div data-my-projects><div class="loading-state">Loading projects…</div></div>
        <div class="pagination employee-work-pagination" data-my-projects-pagination></div>
      </section>
      <section id="employee-tasks" aria-labelledby="my-tasks-title">
        <h3 id="my-tasks-title">Your tasks</h3>
        <div data-my-tasks><div class="loading-state">Loading tasks…</div></div>
        <div class="pagination employee-work-pagination" data-my-tasks-pagination></div>
      </section>
    </div>
  </section>
  <section class="panel employee-leave-panel" id="employee-leave" aria-labelledby="employee-leave-title">
    <div class="role-panel-heading employee-leave-heading">
      <div><span class="eyebrow">TIME AWAY</span><h2 id="employee-leave-title">Your leave</h2><p>Submit a request or keep track of a pending one.</p></div>
      <button type="button" class="button button-primary" data-leave-create>Request leave</button>
    </div>
    <div class="employee-leave-filter">
      <label for="employee-leave-filter">Filter requests</label>
      <select class="control" id="employee-leave-filter" data-leave-filter>
        <option value="">All requests</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    <div data-my-leave aria-live="polite"><div class="loading-state">Loading your leave…</div></div>
    <div class="pagination" data-my-leave-pagination></div>
  </section>
  <section class="employee-records-grid" id="employee-discipline" aria-label="Personal records">
    <section class="panel employee-record-panel" aria-labelledby="warnings-title">
      <div class="role-panel-heading"><div><span class="eyebrow">PERSONAL RECORD</span><h2 id="warnings-title">Warnings</h2><p>Your recorded warnings.</p></div><span class="panel-glyph">04</span></div>
      <div data-my-warnings><div class="loading-state">Loading records…</div></div>
      <div class="pagination" data-warning-pagination></div>
    </section>
    <section class="panel employee-record-panel" aria-labelledby="strikes-title">
      <div class="role-panel-heading"><div><span class="eyebrow">PERSONAL RECORD</span><h2 id="strikes-title">Strikes</h2><p>Your recorded strikes.</p></div><span class="panel-glyph panel-glyph-accent">05</span></div>
      <div data-my-strikes><div class="loading-state">Loading records…</div></div>
      <div class="pagination" data-strike-pagination></div>
    </section>
  </section>
  <p class="employee-note">Attendance is shown from your latest record. Check-in and face-recognition actions are not available through this workspace.</p>
  <dialog class="leave-dialog" data-leave-dialog aria-labelledby="leave-dialog-title">
    <form data-leave-form>
      <div class="leave-dialog-heading">
        <div><span class="eyebrow">TIME AWAY</span><h2 id="leave-dialog-title">Request leave</h2><p>Share the dates and a short note for your reviewer.</p></div>
        <button type="button" class="leave-dialog-close" data-leave-close aria-label="Close leave form">Close</button>
      </div>
      <input type="hidden" name="request_id">
      <label>Leave type
        <select class="control" name="leave_type" required>
          <option value="normal">Normal leave</option>
          <option value="medical">Medical leave</option>
        </select>
      </label>
      <label>Request type
        <select class="control" name="leave_kind" data-leave-kind required>
          <option value="full_day">Full day</option>
          <option value="early">Early departure</option>
        </select>
      </label>
      <label>Start date
        <input class="control" type="date" name="start_date" required>
      </label>
      <label data-full-day-fields>End date
        <input class="control" type="date" name="end_date">
      </label>
      <label data-early-fields hidden>Leave time
        <input class="control" type="time" name="leave_time">
      </label>
      <label class="leave-note-field">Note <span class="optional-label">Optional</span>
        <textarea class="control" name="note" maxlength="255" rows="3" placeholder="Add a little context"></textarea>
      </label>
      <div class="leave-form-error" data-leave-form-error role="alert" tabindex="-1" hidden></div>
      <div class="leave-dialog-actions">
        <button type="button" class="button button-secondary" data-leave-close>Cancel</button>
        <button type="submit" class="button button-primary" data-leave-submit>Send request</button>
      </div>
    </form>
  </dialog>
  <dialog class="leave-dialog account-dialog" data-account-dialog aria-labelledby="account-dialog-title">
    <form data-account-form>
      <div class="leave-dialog-heading">
        <div><span class="eyebrow">YOUR ACCOUNT</span><h2 id="account-dialog-title">Contact details</h2><p>Your name and email are managed by HR. You can update your phone number and address.</p></div>
        <button type="button" class="leave-dialog-close" data-account-close aria-label="Close contact details">Close</button>
      </div>
      <label>Phone number
        <input class="control" type="tel" name="phone" maxlength="20" autocomplete="tel">
      </label>
      <label>Address
        <textarea class="control" name="address" maxlength="500" rows="3" autocomplete="street-address"></textarea>
      </label>
      <div class="leave-form-error" data-account-error role="alert" tabindex="-1" hidden></div>
      <div class="leave-dialog-actions">
        <button type="button" class="button button-secondary" data-account-close>Cancel</button>
        <button type="submit" class="button button-primary" data-account-save>Save details</button>
      </div>
    </form>
  </dialog>
  <dialog class="leave-dialog cancel-leave-dialog" data-cancel-confirm aria-labelledby="cancel-leave-title">
    <form data-cancel-confirm-form>
      <div class="leave-dialog-heading">
        <div><span class="eyebrow">TIME AWAY</span><h2 id="cancel-leave-title">Cancel this request?</h2><p data-cancel-leave-summary>This will update the leave request in your account.</p></div>
        <button type="button" class="leave-dialog-close" data-cancel-close aria-label="Close confirmation">Close</button>
      </div>
      <div class="leave-form-error" data-cancel-leave-error role="alert" tabindex="-1" hidden></div>
      <div class="leave-dialog-actions">
        <button type="button" class="button button-secondary" data-cancel-close>Keep request</button>
        <button type="submit" class="button button-danger" data-cancel-confirm-submit>Cancel request</button>
      </div>
    </form>
  </dialog>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/role/employee-dashboard.js') }}" defer></script>
@endpush
