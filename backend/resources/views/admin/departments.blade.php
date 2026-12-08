@extends('layouts.adminlayout')
@section('title', 'Departments | PresenceHR')
@section('page-title', 'Departments')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/departments.css') }}">
@endpush
@section('content')
  <section data-departments-page>
<div class="page-heading">
  <div>
    <span class="dept-eyebrow">WORKSPACE</span>
    <h1>Departments</h1>
    <p>Keep department leadership, schedules and active teams clear.</p>
  </div>
  <button class="button" type="button" data-open-department hidden>+ Create department</button>
</div>
    <section class="page-insights" data-admin-insights="departments" aria-label="Department statistics">
      <div class="page-insights-loading">Loading live workspace statistics…</div>
    </section>
    <section class="table-shell">
      <div class="table-tools">
        <div class="toolbar-row">
          <div class="field search-field"><label for="department-search">Search departments</label><input
              id="department-search" class="control" type="search" placeholder="Department name"></div>
          <div class="field"><label for="department-status">Records</label><select id="department-status" class="control">
              <option value="active">Active</option>
              <option value="archived">Archived</option>
              <option value="all">All</option>
            </select></div>
        </div>
      </div>
      <div data-departments-table>
        <div class="loading-state">Loading departments…</div>
      </div>
      <div class="pagination" data-departments-pagination></div>
    </section>
    <dialog class="dialog" data-department-dialog aria-labelledby="department-dialog-heading">
      <form data-department-form>
        <header class="dialog-header">
          <h2 id="department-dialog-heading" data-department-dialog-title>Create department</h2><button
            class="icon-button" type="button" data-close-dialog aria-label="Close">×</button>
        </header>
        <div class="dialog-body">
          <div class="form-grid">
            <div class="field" data-department-admin-field><label for="department-name">Department name</label><input
                id="department-name" name="name" required maxlength="255"></div>
            <div class="field department-head-field"><label for="department-head-search">Department head</label><input
                id="department-head-search" class="control" type="search" autocomplete="off"
                placeholder="Search active accounts"><select id="department-head" name="head_id">
                <option value="">No head assigned</option>
              </select><small class="field-help" data-department-head-help>Any active account can lead a department,
                including someone already assigned to another department.</small></div>
            <div class="field" data-department-admin-field><label for="work-start-time">Workday starts</label><input
                id="work-start-time" name="work_start_time" type="time" required value="09:00"></div>
            <div class="field" data-department-admin-field><label for="grace-period">Grace period (minutes)</label><input
                id="grace-period" name="grace_period_minutes" type="number" min="0" step="1" value="0" required></div>
            <div class="field" data-department-admin-field><label for="department-timezone">Timezone</label><input
                id="department-timezone" name="timezone" required value="Asia/Amman" placeholder="Asia/Amman"></div>
            <fieldset class="field span-all" data-department-admin-field>
              <legend class="field-label">Working days</legend>
              <div class="schedule-days">
                <label><input type="checkbox" name="working_days" value="mon" checked> Mon</label><label><input
                    type="checkbox" name="working_days" value="tue" checked> Tue</label><label><input type="checkbox"
                    name="working_days" value="wed" checked> Wed</label><label><input type="checkbox" name="working_days"
                    value="thu" checked> Thu</label><label><input type="checkbox" name="working_days" value="fri" checked>
                  Fri</label><label><input type="checkbox" name="working_days" value="sat"> Sat</label><label><input
                    type="checkbox" name="working_days" value="sun"> Sun</label>
              </div>
            </fieldset>
            <div class="field span-all status-field" data-department-active-field data-department-admin-field hidden>
  <span class="field-label">Department status</span>
  <label class="status-switch">
    <input type="checkbox" name="is_active" value="1" role="switch" checked>
    <span class="status-track" aria-hidden="true"></span>
    <span class="status-text" data-status-text>Active</span>
  </label>
  <small class="field-help" data-status-help></small>
</div>
          </div>
          <div class="notice notice-warning data-section" data-department-admin-field><span class="notice-icon"
              aria-hidden="true">!</span><span>Warnings-per-strike and strike amount are managed outside this form.</span>
          </div>
          <div class="sr-status" data-form-feedback aria-live="polite"></div>
        </div>
        <footer class="dialog-footer"><button class="button button-secondary" type="button"
            data-close-dialog>Cancel</button><button class="button" type="submit"><span
              data-department-submit-label>Create department</span></button></footer>
      </form>
    </dialog>
    <dialog class="dialog" data-department-view aria-labelledby="department-view-heading">
      <header class="dialog-header">
        <h2 id="department-view-heading">Department details</h2><button class="icon-button" type="button" data-close-view
          aria-label="Close">×</button>
      </header>
      <div class="dialog-body" data-department-view-content>
        <div class="loading-state">Loading department…</div>
      </div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-view>Close</button>
      </footer>
    </dialog>
  </section>
@endsection
@push('scripts')
  <script src="{{ asset('js/admin/departments.js') }}" defer></script>
@endpush