@extends('layouts.adminlayout')
@section('title', 'Projects | PresenceHR')
@section('page-title', 'Projects')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/project-common.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin/projects.css') }}">
<link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush
@section('content')
<section class="project-blocker" data-page-workspace data-projects-page data-project-route-template="{{ route('terviq.admin.projects.show', ['id' => '__TERVIQ_PROJECT_ID__']) }}">
  <div class="page-heading">
    <div><h1>Projects</h1><p>Keep project ownership, department scope and delivery together.</p></div>
    <button class="button" type="button" data-open-project hidden>New project</button>
  </div>
  <div class="notice notice-error" data-project-error role="alert" hidden></div>
  <div class="project-filter-bar panel content-card" aria-label="Project filters">
    <div class="toolbar-row">
      <div class="field search-field"><label for="project-search">Search projects</label><input id="project-search" class="control" type="search" placeholder="Name or description"></div>
      <div class="field"><label for="project-status">Status</label><select id="project-status" class="control"><option value="">All active statuses</option><option value="not_started">Not started</option><option value="in_progress">In progress</option><option value="on_hold">On hold</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></div>
      <div class="field"><label for="project-department">Department</label><select id="project-department" class="control"><option value="">All departments</option></select></div>
      <div class="field"><label for="project-archive-filter">Records</label><select id="project-archive-filter" class="control"><option value="active">Active projects</option><option value="archived">Archived projects</option></select></div>
    </div>
  </div>
  <section class="table-shell project-list-placeholder" aria-label="Project list">
    <div class="table-wrap" data-projects-table></div>
    <div class="pagination" data-projects-pagination></div>
  </section>
  <section class="workspace-page" data-project-dialog aria-labelledby="project-dialog-title" hidden>
    <form class="dialog-form" data-project-form>
      <header class="dialog-header"><h2 id="project-dialog-title" data-project-dialog-title>New project</h2><button class="button button-secondary" type="button" data-close-project>Back to projects</button></header>
      <div class="dialog-body">
        <div class="form-grid">
          <div class="project-form-heading span-all"><span>01</span><div><h3>Project details</h3><p>Name and describe the work, then set its dates.</p></div></div>
          <label class="field span-all"><span class="field-label">Project name</span><input class="control" name="name" required maxlength="255"></label>
          <label class="field span-all"><span class="field-label">Description</span><textarea class="control" name="description" rows="3"></textarea></label>
          <label class="field"><span class="field-label">Start date</span><input class="control" name="start_date" type="date" required></label>
          <label class="field"><span class="field-label">Due date</span><input class="control" name="due_date" type="date" required></label>
          <div class="project-form-heading span-all"><span>02</span><div><h3>Project team</h3><p>Choose departments, a lead, and initial members.</p></div></div>
          <label class="field"><span class="field-label">Project lead</span><select class="control" name="lead_id" required><option value="">Choose a department first</option></select></label>
          <label class="field"><span class="field-label">Departments</span><select class="control" name="department_ids" multiple size="5" required aria-describedby="project-department-help"></select><small class="field-help" id="project-department-help">Select one or more departments. The lead and members must belong to the selected departments.</small></label>
          <label class="field span-all" data-project-members-field><span class="field-label">Initial members</span><select class="control" name="member_ids" multiple size="6"></select><small class="field-help">Optional. Project leads are added as members automatically.</small></label>
        </div>
        <section class="attachment-section" data-project-create-files-section>
          <div class="attachment-section-heading">
            <div><h3>Project files</h3><p>Optional. Files upload after the project is created.</p></div>
            <label class="attachment-picker">
              <span>Choose files</span>
              <small>Up to 10 MB each</small>
              <input type="file" name="project_attachments" data-project-create-files multiple
                     accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                     aria-label="Choose project files">
            </label>
          </div>
          <div data-project-create-pending></div>
        </section>
        <div class="auth-feedback" data-project-form-feedback role="status"></div>
      </div>
      <footer class="dialog-footer"><button class="button button-secondary" type="button" data-close-project>Cancel</button><button class="button" type="submit"><span data-project-submit-label>Create project</span></button></footer>
    </form>
  </section>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/projects.js') }}?v=2" defer></script>
@endpush