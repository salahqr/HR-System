@extends('layouts.adminlayout')
@section('title', 'Attendance | PresenceHR')
@section('page-title', 'Attendance')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/attendance.css') }}">
@endpush
@section('content')
<section data-attendance-page>
  <div class="page-heading"><div><h1>Attendance</h1><p>Review daily records and make corrections with an audit reason.</p></div></div>
  <div class="notice" role="note"><span class="notice-icon" aria-hidden="true">i</span><span>Face recognition itself is not run from this Admin page. The public recognition route is marked unsafe until the backend changes it to POST behind signature verification.</span></div>
  <section class="page-insights" data-admin-insights="attendance" aria-label="Today's attendance statistics"><div class="page-insights-loading">Loading live workspace statistics…</div></section>
  <section class="table-shell">
    <div class="table-tools">
      <div class="toolbar-row">
        <div class="field search-field"><label for="attendance-name">Employee name</label><input id="attendance-name" class="control" type="search" placeholder="Search employee"></div>
        <div class="field"><label for="attendance-date">Exact date</label><input id="attendance-date" class="control" type="date"></div>
        <div class="field"><label for="attendance-from">From</label><input id="attendance-from" class="control" type="date"></div>
        <div class="field"><label for="attendance-to">To</label><input id="attendance-to" class="control" type="date"></div>
        <div class="field"><label for="attendance-status">Status</label><select id="attendance-status" class="control"><option value="">All statuses</option><option value="present">Present</option><option value="late">Late</option><option value="absent">Absent</option><option value="on_leave">On leave</option><option value="incomplete">Incomplete</option></select></div>
      </div>
    </div>
    <div data-attendance-table><div class="loading-state">Loading attendance…</div></div>
    <div class="pagination" data-attendance-pagination></div>
  </section>
  <dialog class="dialog" data-attendance-dialog aria-labelledby="attendance-dialog-heading">
    <form data-attendance-form>
      <header class="dialog-header"><h2 id="attendance-dialog-heading">Edit attendance record</h2><button class="icon-button" type="button" data-close-dialog aria-label="Close">×</button></header>
      <div class="dialog-body">
        <div class="notice"><span class="notice-icon" aria-hidden="true">i</span><span>Times are submitted as entered in the department timezone. You cannot edit your own attendance.</span></div>
        <div class="form-grid">
          <div class="field"><label for="attendance-check-in">Check in</label><input id="attendance-check-in" name="come_in" type="datetime-local"></div>
          <div class="field"><label for="attendance-check-out">Check out</label><input id="attendance-check-out" name="get_out" type="datetime-local"></div>
          <div class="field"><label for="attendance-break">Break minutes</label><input id="attendance-break" name="break_minutes" type="number" min="0" max="1440" step="1"></div>
          <div class="field"><label for="attendance-edit-status">Status</label><select id="attendance-edit-status" name="status"><option value="">Recalculate from check-in</option><option value="present">Present</option><option value="late">Late</option><option value="absent">Absent</option><option value="on_leave">On leave</option><option value="incomplete">Incomplete</option></select></div>
          <div class="field span-all"><label for="attendance-edit-reason">Reason for correction</label><textarea id="attendance-edit-reason" name="edit_reason" minlength="3" maxlength="255" required></textarea></div>
        </div>
        <div class="sr-status" data-form-feedback aria-live="polite"></div>
      </div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-dialog>Cancel</button><button class="button" type="submit">Save correction</button></footer>
    </form>
  </dialog>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/attendance.js') }}" defer></script>
@endpush
