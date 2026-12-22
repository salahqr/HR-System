@extends('layouts.adminlayout')
@section('title', 'Salary management | PresenceHR')
@section('page-title', 'Salary management')
@push('styles')<link rel="stylesheet" href="{{ asset('css/people-pages.css') }}"><link rel="stylesheet" href="{{ asset('css/admin/salary-stats.css') }}?v=3">@endpush
@section('content')
<section class="people-page salary-workspace" data-salaries-page>
  <section class="salary-analytics" aria-labelledby="salary-overview-title">
    <div class="salary-analytics-heading">
      <div>
        <span class="dept-eyebrow">COMPENSATION</span>
        <h1 id="salary-overview-title">Salary management</h1>
        <p>See current salary records and keep each change tied to an effective date and reason.</p>
      </div>
      <span class="salary-scope">Current records · JOD</span>
    </div>
    <div class="salary-stat-grid" data-salary-stats aria-live="polite">
      <div class="loading-state">Loading salary statistics…</div>
    </div>
    <section class="salary-chart" aria-labelledby="salary-department-title">
      <div class="salary-chart-heading">
        <div><h3 id="salary-department-title">Salary by department</h3><p>Total current salary amounts for each department.</p></div>
        <span class="salary-chart-key"><i aria-hidden="true"></i> Salary total</span>
      </div>
      <div class="salary-chart-rows" data-salary-chart><p class="salary-chart-empty">Loading breakdown…</p></div>
    </section>
  </section>
  <section class="table-shell people-table-shell"><div class="people-table-heading"><div><h2>Current salaries</h2><p>Select a person to open their salary history.</p></div></div><div data-salaries-table><div class="loading-state">Loading salary records…</div></div><div class="pagination" data-salary-people-pagination></div></section>
  <section class="panel content-card people-history" data-salary-history-section hidden><div class="content-card-heading"><div><span class="dept-eyebrow">EMPLOYEE RECORD</span><h2 data-salary-selected>Salary history</h2><p>Previous amounts and effective dates.</p></div><button class="button" type="button" data-open-salary>+ Record salary change</button></div><div data-salary-history></div><div class="pagination" data-salary-pagination></div></section>
  <dialog class="dialog" data-salary-dialog aria-labelledby="salary-dialog-title"><form data-salary-form>
    <header class="dialog-header"><h2 id="salary-dialog-title">Record salary change</h2><button class="icon-button" type="button" data-close-salary aria-label="Close">×</button></header>
    <div class="dialog-body"><div class="form-grid">
      <div class="field"><label for="salary-amount">New salary</label><input class="control" id="salary-amount" name="new_amount" type="number" min="0" step="0.01" required></div>
      <div class="field"><label for="salary-effective">Effective date</label><input class="control" id="salary-effective" name="effective_date" type="date" max="{{ now()->toDateString() }}" required></div>
      <div class="field span-all"><label for="salary-reason">Reason</label><textarea class="control" id="salary-reason" name="reason" maxlength="255"></textarea></div>
    </div><div class="sr-status" data-salary-feedback aria-live="polite"></div></div>
    <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-salary>Cancel</button><button class="button" type="submit" data-salary-submit>Save change</button></footer>
  </form></dialog>
</section>
@endsection
@push('scripts')<script src="{{ asset('js/admin/salaries.js') }}?v=3" defer></script>@endpush
