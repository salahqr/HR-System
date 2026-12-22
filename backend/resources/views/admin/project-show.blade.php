@extends('layouts.adminlayout')
@section('title', 'Project details | PresenceHR')
@section('page-title', 'Project details')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/project-common.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin/project-show.css') }}">
<link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush
@section('content')
<section data-page-workspace data-project-detail data-project-id="{{ $id }}">
  <div class="page-heading">
    <div><h1 data-project-title>Loading project…</h1><p data-project-subtitle>Project overview, departments, members and tasks.</p></div>
    <a class="button button-secondary" href="{{ route('terviq.admin.projects.index') }}">Back to projects</a>
  </div>
  <div class="notice notice-error" data-project-error role="alert" hidden></div>
  <section class="panel project-header-card">
    <div><span class="eyebrow">PROJECT OVERVIEW</span><h2 data-project-name>Loading…</h2><p data-project-description></p></div>
    <div class="project-actions">
      <a class="button button-secondary" data-edit-project href="{{ route('terviq.admin.projects.index') }}">Edit project</a>
      <label class="field project-status-control"><span class="field-label">Status</span><select class="control" data-project-status><option value="not_started">Not started</option><option value="in_progress">In progress</option><option value="on_hold">On hold</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></label>
      <button class="button button-secondary" type="button" data-save-project-status>Save status</button>
      <button class="button button-secondary" type="button" data-archive-project>Archive</button>
      <button class="button button-secondary" type="button" data-restore-project hidden>Restore</button>
    </div>
  </section>
  <div class="project-detail-grid">
    <section class="panel content-card">
      <h2>Project information</h2>
      <dl class="project-facts" data-project-facts></dl>
    </section>
    <section class="panel content-card">
      <div class="content-card-heading"><div><h2>Team members</h2><p data-member-count>Loading…</p></div><button class="button" type="button" data-add-member>Add member</button></div>
      <div class="project-members" data-project-members></div>
    </section>
  </div>
  <section class="panel content-card project-attachments" aria-labelledby="project-files-title">
    <div class="content-card-heading">
      <div><h2 id="project-files-title">Project files</h2><p>Shared files and images for this project.</p></div>
      <label class="attachment-picker" data-project-attachment-picker hidden>
        <span>Attach files</span>
        <small>Up to 10 MB each</small>
        <input type="file" data-project-attachment-input multiple
               accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
               aria-label="Choose files to attach to the project">
      </label>
    </div>
    <div data-project-attachments></div>
    <p class="attachment-status" data-project-attachments-status role="status" hidden></p>
  </section>
  <section class="panel content-card project-tasks">
    <div class="content-card-heading"><div><h2>Tasks</h2><p>Assign work to active project members.</p></div><button class="button" type="button" data-create-task>New task</button></div>
    <div data-project-tasks></div>
  </section>

  <!-- Task dialog -->
  <section class="workspace-page" data-task-dialog aria-labelledby="task-dialog-title" hidden>
    <form class="dialog-form" data-task-form>
      <header class="dialog-header">
        <div class="dialog-heading">
          <span class="dialog-icon" aria-hidden="true">✓</span>
          <div>
            <h2 id="task-dialog-title" data-task-dialog-title>New task</h2>
            <p class="dialog-subtitle">Describe the work and choose who is responsible.</p>
          </div>
        </div>
        <button class="icon-button" type="button" data-close-task aria-label="Close">×</button>
      </header>

      <div class="dialog-body">
        <section class="form-section">
          <h3 class="form-section-title"><span>1</span> Task</h3>
          <div class="form-grid">
            <label class="field span-all"><span class="field-label">Task title</span><input class="control" name="title" required maxlength="255" placeholder="e.g. Prepare the design mockups"></label>
          </div>
        </section>

        <section class="form-section">
          <h3 class="form-section-title"><span>2</span> Assignment</h3>
          <div class="form-grid">
            <label class="field"><span class="field-label">Assignee</span><select class="control" name="assignee_id" required></select><small class="field-help">Only active project members are listed.</small></label>
            <label class="field"><span class="field-label">Due date <em class="optional">Optional</em></span><input class="control" name="due_date" type="date"></label>
          </div>
        </section>

        <section class="form-section" data-task-create-files-section>
          <h3 class="form-section-title"><span>3</span> Files</h3>
          <div class="attachment-section">
            <div class="attachment-section-heading">
              <div><h3>Task attachments</h3><p>Selected files upload after the task is saved.</p></div>
              <label class="attachment-picker">
                <span>Choose files</span>
                <small>Up to 10 MB each</small>
                <input type="file" name="task_attachments" data-task-create-files multiple
                       accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                       aria-label="Choose task attachments">
              </label>
            </div>
            <div data-task-create-pending></div>
          </div>
        </section>

        <div class="auth-feedback" data-task-feedback role="status"></div>
      </div>

      <footer class="dialog-footer">
        <button class="button button-secondary" type="button" data-close-task>Cancel</button>
        <button class="button" type="submit"><span data-task-submit-label>Create task</span></button>
      </footer>
    </form>
  </section>

  <!-- Member dialog -->
  <section class="workspace-page" data-member-dialog aria-labelledby="member-dialog-title" hidden>
    <form class="dialog-form" data-member-form>
      <header class="dialog-header">
        <div class="dialog-heading">
          <span class="dialog-icon" aria-hidden="true">+</span>
          <div>
            <h2 id="member-dialog-title">Add project member</h2>
            <p class="dialog-subtitle">Add someone from the project's departments to the team.</p>
          </div>
        </div>
        <button class="icon-button" type="button" data-close-member aria-label="Close">×</button>
      </header>

      <div class="dialog-body">
        <section class="form-section">
          <div class="form-grid">
            <label class="field span-all"><span class="field-label">Active member in a project department</span><select class="control" name="user_id" required></select><small class="field-help">People already on the project are not shown.</small></label>
          </div>
        </section>

        <div class="auth-feedback" data-member-feedback role="status"></div>
      </div>

      <footer class="dialog-footer">
        <button class="button button-secondary" type="button" data-close-member>Cancel</button>
        <button class="button" type="submit">Add member</button>
      </footer>
    </form>
  </section>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/admin/project-show.js') }}?v=2" defer></script>
@endpush