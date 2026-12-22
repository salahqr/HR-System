@extends('layouts.adminlayout')
@section('title', 'Performance & Appraisals | PresenceHR')
@section('page-title', 'Performance & Appraisals')
@push('styles')<link rel="stylesheet" href="{{ asset('css/people-pages.css') }}"><link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush
@section('content')
<section class="people-page appraisal-workspace" data-page-workspace data-appraisals-page>
  <div class="page-heading"><div><span class="dept-eyebrow">PEOPLE DEVELOPMENT</span><h1>Performance &amp; Appraisals</h1><p>Give employees clear feedback with review periods, ratings, achievements, development areas and next steps.</p></div><button class="button" type="button" data-open-appraisal>+ New appraisal</button></div>
  <section class="people-summary" aria-label="Appraisal workflow"><div class="people-summary-icon" aria-hidden="true">✦</div><div><strong>A useful review ends with a next step.</strong><p>Save a draft while you gather feedback, then publish it when it’s ready for the employee.</p></div><span class="people-summary-tag">Private until published</span></section>
  <section class="table-shell people-table-shell"><div class="people-table-heading"><div><h2>Review history</h2><p>Draft and published reviews for employees in your scope.</p></div></div><div data-appraisals-table><div class="loading-state">Loading appraisals…</div></div><div class="pagination" data-appraisals-pagination></div></section>
  <section class="workspace-page" data-appraisal-dialog aria-labelledby="appraisal-title" hidden><form data-appraisal-form>
    <header class="dialog-header"><h2 id="appraisal-title">New appraisal</h2><button class="icon-button" type="button" data-close-appraisal aria-label="Close">×</button></header>
    <div class="dialog-body"><div class="form-grid">
      <div class="field span-all"><label for="appraisal-employee">Employee</label><select class="control" id="appraisal-employee" name="employee_id" required></select></div>
      <div class="field"><label for="appraisal-start">Period start</label><input class="control" id="appraisal-start" name="period_start" type="date" required></div>
      <div class="field"><label for="appraisal-end">Period end</label><input class="control" id="appraisal-end" name="period_end" type="date" required></div>
      <div class="field"><label for="appraisal-rating">Rating (1–5)</label><select class="control" id="appraisal-rating" name="rating" required><option value="">Choose rating</option><option value="1">1 · Needs improvement</option><option value="2">2 · Developing</option><option value="3">3 · Meets expectations</option><option value="4">4 · Exceeds expectations</option><option value="5">5 · Outstanding</option></select></div>
      <div class="field"><label for="appraisal-status">Save as</label><select class="control" id="appraisal-status" name="status"><option value="draft">Draft</option><option value="published">Published to employee</option></select></div>
      <div class="field span-all"><label for="appraisal-achievements">Achievements</label><textarea class="control" id="appraisal-achievements" name="achievements" maxlength="5000"></textarea></div>
      <div class="field span-all"><label for="appraisal-improvements">Development areas</label><textarea class="control" id="appraisal-improvements" name="improvements" maxlength="5000"></textarea></div>
      <div class="field span-all"><label for="appraisal-goals">Goals for next period</label><textarea class="control" id="appraisal-goals" name="goals" maxlength="5000"></textarea></div>
    </div><div class="sr-status" data-appraisal-feedback aria-live="polite"></div></div>
    <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-appraisal>Cancel</button><button class="button" type="submit" data-appraisal-submit>Save appraisal</button></footer>
  </form></section>
</section>
@endsection
@push('scripts')<script src="{{ asset('js/admin/appraisals.js') }}?v=2" defer></script>@endpush
