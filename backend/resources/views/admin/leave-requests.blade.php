@extends('layouts.adminlayout')
@section('title', 'Leave requests | PresenceHR')
@section('page-title', 'Leave requests')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/leave-requests.css') }}">
@endpush
@section('content')
<section data-leave-page>
  <div class="page-heading"><div><h1>Leave requests</h1><p>Review requests and record a clear decision.</p></div></div>
  <div class="notice" role="note"><span class="notice-icon" aria-hidden="true">i</span><span>Only requests your account is allowed to decide show review actions. Your own requests remain read-only in this queue.</span></div>
  <section class="page-insights" data-admin-insights="leave" aria-label="Leave and HR operations statistics"><div class="page-insights-loading">Loading live workspace statistics…</div></section>
  <section class="table-shell">
    <div class="table-tools">
      <div class="toolbar-row">
        <div class="field"><label for="leave-status-filter">Status</label><select id="leave-status-filter" class="control"><option value="">All requests</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="cancelled">Cancelled</option></select></div>
      </div>
    </div>
    <div data-leave-table><div class="loading-state">Loading requests…</div></div>
    <div class="pagination" data-leave-pagination></div>
  </section>
  <dialog class="dialog" data-decision-dialog aria-labelledby="decision-dialog-heading">
    <form data-decision-form>
      <header class="dialog-header"><h2 id="decision-dialog-heading">Review leave request</h2><button class="icon-button" type="button" data-close-dialog aria-label="Close">×</button></header>
      <div class="dialog-body">
        <p data-decision-summary></p>
        <div class="form-grid">
          <div class="field"><label for="decision-status">Decision</label><select id="decision-status" name="status" required><option value="approved">Approve</option><option value="rejected">Reject</option></select></div>
          <div class="field span-all"><label for="decision-comment">Decision comment</label><textarea id="decision-comment" name="decision_comment" maxlength="1000" placeholder="Required when rejecting"></textarea></div>
        </div>
        <div class="sr-status" data-form-feedback aria-live="polite"></div>
      </div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-dialog>Cancel</button><button class="button" type="submit">Save decision</button></footer>
    </form>
  </dialog>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/leave-requests.js') }}" defer></script>
@endpush
