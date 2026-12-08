@extends('layouts.rolelayout')
@section('title', 'Profile | PresenceHR')
@section('role-label', 'Employee')
@section('role-key', 'employee')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/employee.css') }}">
@endpush
@section('content')
<section class="role-dashboard emp-page" data-emp-profile>
    <header class="emp-hero">
    <div class="emp-hero-main">
      <span class="emp-kicker">YOUR EMPLOYEE RECORD</span>
      <h1>Profile</h1>
      <p>Your details, leave requests, and personal records.</p>
    </div>
  </header>

  <div class="emp-toolbar">
    @include('employee.partials.nav', ['active' => 'profile'])
  </div>

  <section class="emp-panel emp-strip" aria-label="Your account">
    <div class="emp-avatar" data-initials aria-hidden="true">--</div>
    <div>
      <h2 data-name>Loading your profile…</h2>
      <p class="emp-muted" data-meta></p>
      <div class="emp-badges emp-chips" data-role-chips hidden></div>
    </div>
    <button type="button" class="button button-secondary emp-push" data-edit-profile disabled>Edit contact details</button>
  </section>

  <div class="emp-subtabs" role="tablist" aria-label="Profile sections">
    <button type="button" class="emp-subtab" role="tab" data-tab="info">Info</button>
    <button type="button" class="emp-subtab" role="tab" data-tab="leave">Leave</button>
    <button type="button" class="emp-subtab" role="tab" data-tab="records">Warnings and strikes</button>
  </div>

  <div class="emp-grid-2" data-tab-panel="info">
    <section class="emp-panel" aria-labelledby="details-title">
      <div class="emp-panel-head">
        <div>
          <h2 id="details-title">Your details</h2>
          <p class="emp-muted">HR manages your name, email, and job title.</p>
        </div>
      </div>
      <div data-details><div class="loading-state">Loading your details…</div></div>
    </section>
    <section class="emp-panel" aria-labelledby="department-title">
      <div class="emp-panel-head">
        <div>
          <h2 id="department-title">Your department</h2>
          <p class="emp-muted">Your work schedule and who leads the team.</p>
        </div>
      </div>
      <div data-department><div class="loading-state">Loading your department…</div></div>
    </section>
    <section class="emp-panel emp-face-panel" data-face-enrollment aria-labelledby="face-enrollment-title">
      <div class="emp-panel-head">
        <div>
          <span class="emp-panel-kicker">ACCOUNT · OPTIONAL</span>
          <h2 id="face-enrollment-title">Face attendance</h2>
          <p class="emp-muted">Register once for public attendance check-in. Ask an administrator to reset it before enrolling again.</p>
        </div>
        <span class="emp-face-mark" aria-hidden="true">ID</span>
      </div>
      <div class="emp-camera-stage" data-face-enrollment-camera>
        <video data-face-enrollment-video playsinline muted aria-label="Face enrollment camera preview"></video>
        <div class="emp-camera-placeholder" data-face-enrollment-placeholder>
          <span class="emp-camera-frame" aria-hidden="true"></span>
          <p>Camera preview will appear here when you begin.</p>
        </div>
      </div>
      <p class="emp-camera-status" data-face-enrollment-status aria-live="polite">Camera is off.</p>
      <button type="button" class="button button-secondary emp-camera-action" data-face-enrollment-start>Set up face attendance</button>
      <button type="button" class="button button-secondary emp-camera-action" data-face-enrollment-stop hidden>Stop camera</button>
    </section>
  </div>

  <section class="emp-panel" data-tab-panel="leave" aria-labelledby="leave-title" hidden>
    <div class="emp-panel-head">
      <div>
        <h2 id="leave-title">Your leave requests</h2>
        <p class="emp-muted">Send a request, or edit one that is still pending.</p>
      </div>
      <button type="button" class="button button-primary" data-leave-create>Request leave</button>
    </div>
    <div class="emp-filter">
      <label for="leave-filter">Show</label>
      <select class="control" id="leave-filter" data-leave-filter>
        <option value="">All requests</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    <div data-leave-list aria-live="polite"><div class="loading-state">Loading your leave requests…</div></div>
    <div class="pagination" data-leave-pager></div>
  </section>

  <div class="emp-grid-2" data-tab-panel="records" hidden>
    <section class="emp-panel" aria-labelledby="warnings-title">
      <div class="emp-panel-head">
        <div>
          <h2 id="warnings-title">Warnings</h2>
          <p class="emp-muted">Warnings HR has recorded for you.</p>
        </div>
      </div>
      <div data-warnings><div class="loading-state">Loading records…</div></div>
      <div class="pagination" data-warning-pager></div>
    </section>
    <section class="emp-panel" aria-labelledby="strikes-title">
      <div class="emp-panel-head">
        <div>
          <h2 id="strikes-title">Strikes</h2>
          <p class="emp-muted">Strikes recorded for you.</p>
        </div>
      </div>
      <div data-strikes><div class="loading-state">Loading records…</div></div>
      <div class="pagination" data-strike-pager></div>
    </section>
  </div>

  <dialog class="emp-dialog" data-leave-dialog aria-labelledby="leave-dialog-title">
    <form data-leave-form>
      <div class="emp-dialog-head">
        <div>
          <h2 id="leave-dialog-title" data-leave-title>Request leave</h2>
          <p>Choose the dates and add a short note for your reviewer.</p>
        </div>
        <button type="button" class="button button-secondary" data-leave-close aria-label="Close leave form">Close</button>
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
          <option value="early">Leave early</option>
        </select>
      </label>
      <label>Start date
        <input class="control" type="date" name="start_date" required>
      </label>
      <label data-full-day-fields>End date
        <input class="control" type="date" name="end_date">
      </label>
      <label data-early-fields hidden>Time you will leave
        <input class="control" type="time" name="leave_time">
      </label>
      <label>Note <span class="emp-optional">Optional</span>
        <textarea class="control" name="note" maxlength="255" rows="3" placeholder="Add a little context"></textarea>
      </label>
      <div class="emp-form-error" data-leave-error role="alert" tabindex="-1" hidden></div>
      <div class="emp-dialog-actions">
        <button type="button" class="button button-secondary" data-leave-close>Cancel</button>
        <button type="submit" class="button button-primary" data-leave-submit>Send request</button>
      </div>
    </form>
  </dialog>

  <dialog class="emp-dialog" data-account-dialog aria-labelledby="account-dialog-title">
    <form data-account-form>
      <div class="emp-dialog-head">
        <div>
          <h2 id="account-dialog-title">Contact details</h2>
          <p>You can change your phone number and address. HR manages everything else.</p>
        </div>
        <button type="button" class="button button-secondary" data-account-close aria-label="Close contact details">Close</button>
      </div>
      <label>Phone number
        <input class="control" type="tel" name="phone" maxlength="20" autocomplete="tel">
      </label>
      <label>Address
        <textarea class="control" name="address" maxlength="500" rows="3" autocomplete="street-address"></textarea>
      </label>
      <div class="emp-form-error" data-account-error role="alert" tabindex="-1" hidden></div>
      <div class="emp-dialog-actions">
        <button type="button" class="button button-secondary" data-account-close>Cancel</button>
        <button type="submit" class="button button-primary" data-account-save>Save details</button>
      </div>
    </form>
  </dialog>

  <dialog class="emp-dialog" data-cancel-dialog aria-labelledby="cancel-dialog-title">
    <form data-cancel-form>
      <div class="emp-dialog-head">
        <div>
          <h2 id="cancel-dialog-title">Cancel this request?</h2>
          <p data-cancel-summary>This will cancel the leave request.</p>
        </div>
      </div>
      <div class="emp-form-error" data-cancel-error role="alert" tabindex="-1" hidden></div>
      <div class="emp-dialog-actions">
        <button type="button" class="button button-secondary" data-cancel-close>Keep request</button>
        <button type="submit" class="button button-danger" data-cancel-submit>Cancel request</button>
      </div>
    </form>
  </dialog>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/employee/common.js') }}" defer></script>
<script src="{{ asset('js/employee/profile.js') }}" defer></script>
<script src="{{ asset('js/face-camera.js') }}" defer></script>
<script src="{{ asset('js/employee/face-enrollment.js') }}" defer></script>
@endpush