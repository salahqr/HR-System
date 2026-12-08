@extends('layouts.adminlayout')
@section('title', 'Warnings and strikes | PresenceHR')
@section('page-title', 'Warnings & strikes')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/discipline.css') }}">
@endpush
@section('content')
<section data-discipline-page>
  <div class="page-heading"><div><h1>Warnings &amp; strikes</h1><p>Document discipline actions and keep their status clear.</p></div><button type="button" class="button" data-open-discipline>Create record</button></div>
  <div class="notice" role="note"><span class="notice-icon" aria-hidden="true">i</span><span>This is not payroll. PresenceHR does not calculate or execute deductions. Strike amounts are only recorded when supported by the API. Warnings and strikes can be created or revoked; editing requires an update route that the API does not currently provide.</span></div>
  <section class="page-insights" data-admin-insights="discipline" aria-label="Active discipline statistics"><div class="page-insights-loading">Loading live workspace statistics…</div></section>
  <section class="panel content-card">
    <div class="discipline-controls">
      <div class="tabs discipline-tabs" role="tablist" aria-label="Discipline records">
        <button type="button" role="tab" aria-selected="true" data-discipline-tab="warnings">Warnings</button>
        <button type="button" role="tab" aria-selected="false" data-discipline-tab="strikes">Strikes</button>
      </div>
      <div class="toolbar-row">
        <div class="field"><label for="discipline-status">Status</label><select class="control" id="discipline-status" data-discipline-status><option value="">All statuses</option><option value="active">Active</option><option value="used">Used</option><option value="revoked">Revoked</option></select></div>
      </div>
    </div>
    <div class="data-section" data-discipline-table><div class="loading-state">Loading warnings…</div></div>
    <div class="pagination" data-discipline-pagination></div>
  </section>
  <dialog class="dialog" data-discipline-dialog aria-labelledby="discipline-dialog-heading">
    <form data-discipline-form>
      <header class="dialog-header"><h2 id="discipline-dialog-heading" data-discipline-dialog-title>Create warning</h2><button class="icon-button" type="button" data-close-dialog aria-label="Close">×</button></header>
      <div class="dialog-body">
        <div class="field"><label for="discipline-kind">Record type</label><select id="discipline-kind" name="kind"><option value="warning">Warning</option><option value="strike">Strike</option></select></div>
        <div class="form-grid data-section">
          <div class="field span-all"><label for="discipline-user-search">Find an employee account</label><input id="discipline-user-search" class="control" type="search" autocomplete="off" placeholder="Type a name to search"><label class="sr-only" for="discipline-user">Employee account</label><select id="discipline-user" name="user_id" required><option value="">Search and choose an account</option></select><small class="field-help">Only active accounts are listed.</small></div>
          <div class="field span-all"><label for="discipline-reason">Reason</label><textarea id="discipline-reason" name="reason" required maxlength="255"></textarea></div>
          <div class="field" data-penalty-field hidden><label for="discipline-penalty">Penalty amount</label><input id="discipline-penalty" name="penalty_amount" type="number" min="0" step="0.01"></div>
        </div>
        <div class="sr-status" data-form-feedback aria-live="polite"></div>
      </div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-dialog>Cancel</button><button class="button" type="submit">Create record</button></footer>
    </form>
  </dialog>
  <dialog class="dialog" data-revoke-dialog aria-labelledby="revoke-dialog-heading">
    <form data-revoke-form>
      <header class="dialog-header"><h2 id="revoke-dialog-heading">Revoke this record?</h2><button class="icon-button" type="button" data-close-revoke aria-label="Close">×</button></header>
      <div class="dialog-body"><div class="field"><label for="revoke-reason">Reason for revoking</label><textarea id="revoke-reason" name="reason" required maxlength="255"></textarea></div><div class="sr-status" data-revoke-feedback aria-live="polite"></div></div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-revoke>Cancel</button><button class="button button-danger" type="submit">Revoke</button></footer>
    </form>
  </dialog>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/discipline.js') }}" defer></script>
@endpush
