@extends('layouts.adminlayout')
@section('title', 'Holidays | PresenceHR')
@section('page-title', 'Holidays')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin/holidays.css') }}">
@endpush
@section('content')
  <section data-holidays-page>
    <div class="page-heading">
      <div>
        <span class="dept-eyebrow">COMPANY SETTINGS</span>
        <h1>Holidays</h1>
        <p>Admin and HR supervisors can set company holidays for attendance and leave.</p>
      </div>
      <button class="button" type="button" data-open-holiday>+ Add holiday</button>
    </div>

    <div class="notice" role="note">
      <span class="notice-icon" aria-hidden="true">i</span>
      <span>Active holidays are skipped when daily attendance is created. Face scans on those dates are ignored. Archived holidays stay in the history.</span>
    </div>

    <section class="table-shell">
      <div class="table-tools">
        <div class="toolbar-row">
          <div class="field">
            <label for="holiday-status-filter">Records</label>
            <select id="holiday-status-filter" class="control">
              <option value="active">Active holidays</option>
              <option value="archived">Archived holidays</option>
              <option value="all">All holidays</option>
            </select>
          </div>
        </div>
      </div>
      <div data-holidays-table><div class="loading-state">Loading holidays…</div></div>
      <div class="pagination" data-holidays-pagination></div>
    </section>

    <dialog class="dialog" data-holiday-dialog aria-labelledby="holiday-dialog-heading">
      <form data-holiday-form>
        <header class="dialog-header">
          <h2 id="holiday-dialog-heading" data-holiday-dialog-title>Add holiday</h2>
          <button class="icon-button" type="button" data-close-holiday aria-label="Close">×</button>
        </header>
        <div class="dialog-body">
          <div class="form-grid">
            <div class="field">
              <label for="holiday-date">Date</label>
              <input class="control" id="holiday-date" name="date" type="date" required>
            </div>
            <div class="field span-all">
              <label for="holiday-name">Holiday name</label>
              <input class="control" id="holiday-name" name="name" maxlength="255" required placeholder="e.g. Company holiday">
            </div>
          </div>
          <div class="sr-status" data-holiday-feedback aria-live="polite"></div>
        </div>
        <footer class="dialog-footer">
          <button class="button button-secondary" type="button" data-close-holiday>Cancel</button>
          <button class="button" type="submit" data-holiday-submit>Add holiday</button>
        </footer>
      </form>
    </dialog>
  </section>
@endsection
@push('scripts')
  <script src="{{ asset('js/admin/holidays.js') }}" defer></script>
@endpush
