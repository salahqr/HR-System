@extends('layouts.rolelayout')
@section('title', 'My projects | PresenceHR')
@section('role-label', 'Employee')
@section('role-key', 'employee')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/employee.css') }}">
<link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
@endpush
@section('content')
<section class="role-dashboard emp-page" data-page-workspace data-emp-projects>
   <header class="emp-hero">
    <div class="emp-hero-main">
      <span class="emp-kicker">PROJECTS &amp; TASKS</span>
      <h1>My projects</h1>
      <p>The projects you are part of and the tasks assigned to you.</p>
      <div class="emp-badges emp-chips" data-role-chips hidden></div>
    </div>
  </header>

  <div class="emp-toolbar">
    @include('employee.partials.nav', ['active' => 'projects'])
    <div class="emp-management-actions">
      <button type="button" class="button emp-action" data-project-create hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        <span>Add project</span>
      </button>
      <button type="button" class="button button-secondary emp-action" data-edit-department-header hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V8l8-5 8 5v13M9 21v-6h6v6"/></svg>
        <span>Update department</span>
      </button>
    </div>
  </div>

  <div class="notice notice-error" data-access-error role="alert" hidden></div>

  <div class="emp-subtabs" role="tablist" aria-label="Project sections">
    <button type="button" class="emp-subtab" role="tab" data-tab="projects">Projects</button>
    <button type="button" class="emp-subtab" role="tab" data-tab="tasks">My tasks</button>
      {{-- Removed by projects.js for anyone who is not a department head. --}}
    <button type="button" class="emp-subtab" role="tab" data-tab="department">Department projects</button>
  </div>

  <section class="emp-panel emp-projects-panel" data-tab-panel="projects" aria-label="Projects">
    <div class="emp-filter">
      <label for="project-filter">Show</label>
      <select class="control" id="project-filter" data-project-filter>
        <option value="">All projects</option>
        <option value="not_started">Not started</option>
        <option value="in_progress">In progress</option>
        <option value="on_hold">On hold</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    <div data-project-list aria-live="polite"><div class="loading-state">Loading projects…</div></div>
    <div class="pagination" data-project-pager></div>
  </section>

  <section class="emp-panel emp-tasks-panel" data-tab-panel="tasks" aria-label="My tasks" hidden>
    <div class="emp-filter">
      <label for="task-filter">Show</label>
      <select class="control" id="task-filter" data-task-filter>
        <option value="">All tasks</option>
        <option value="todo">To do</option>
        <option value="in_progress">In progress</option>
        <option value="done">Done</option>
      </select>
    </div>
    <div class="emp-scroll" data-task-list aria-live="polite"><div class="loading-state">Loading tasks…</div></div>
    <div class="pagination" data-task-pager></div>
  </section>

  <section class="emp-panel" data-tab-panel="department" aria-label="Department projects" hidden>
    <div class="emp-panel-head">
      <div>
        <h2>Projects in your departments</h2>
        <p class="emp-muted">As department head you can start projects and manage all of them.</p>
      </div>
    </div>
    <section class="emp-department-settings" data-department-settings hidden>
      <div>
        <h3>Department details</h3>
        <p class="emp-muted">Update the name, work hours, working days, and timezone for a department you head.</p>
      </div>
      <label class="emp-department-picker">Your department
        <select class="control" data-headed-department aria-label="Choose a department you head"></select>
      </label>
      <button type="button" class="button button-secondary" data-edit-department>Edit department</button>
    </section>
    <div class="emp-filter">
      <label for="dept-filter">Show</label>
      <select class="control" id="dept-filter" data-dept-filter>
        <option value="">All projects</option>
        <option value="not_started">Not started</option>
        <option value="in_progress">In progress</option>
        <option value="on_hold">On hold</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    <div data-dept-projects aria-live="polite"><div class="loading-state">Loading projects…</div></div>
    <div class="pagination" data-dept-pager></div>
  </section>

  <section class="workspace-page" data-view-dialog aria-labelledby="view-title" hidden>
    <div class="emp-manage">
      <div class="emp-dialog-head">
        <div>
          <h2 id="view-title" data-view-title>Project</h2>
        </div>
        <button type="button" class="button button-secondary" data-view-close aria-label="Close project">Close</button>
      </div>
      <div class="emp-manage-body" data-view-body></div>
    </div>
  </section>

  <section class="workspace-page" data-manage-dialog aria-labelledby="manage-title" hidden>
    <div class="emp-manage">
      <div class="emp-dialog-head">
        <div>
          <h2 id="manage-title" data-manage-title>Manage project</h2>
          <p>Change the status, give out tasks, and choose who is on the team.</p>
        </div>
        <button type="button" class="button button-secondary" data-manage-close aria-label="Close project">Close</button>
      </div>
      <div class="emp-manage-body" data-manage-body></div>
    </div>
  </section>

  <section class="workspace-page" data-project-dialog aria-labelledby="project-dialog-title" hidden>
    <form data-project-form>
      <div class="emp-dialog-head">
        <div>
          <h2 id="project-dialog-title">New project</h2>
          <p>Pick the departments first, then choose the lead and the members.</p>
        </div>
        <button type="button" class="button button-secondary" data-project-close aria-label="Close new project">Close</button>
      </div>
      <div class="project-form-heading"><span>01</span><div><h3>Project details</h3><p>Name and describe the work.</p></div></div>
      <label>Project name
        <input class="control" type="text" name="name" maxlength="255" required>
      </label>
      <label>Description <span class="emp-optional">Optional</span>
        <textarea class="control" name="description" rows="3"></textarea>
      </label>
      <div class="project-form-heading"><span>02</span><div><h3>Team and schedule</h3><p>Choose the departments, lead, dates, and members.</p></div></div>
      <fieldset class="emp-fieldset" data-dept-field>
        <legend>Departments</legend>
        <div class="emp-check-list" data-dept-list></div>
      </fieldset>
      <label>Project lead
        <select class="control" name="lead_id" data-lead-select required>
          <option value="">Pick a department first</option>
        </select>
      </label>
      <div class="emp-grid-2">
        <label>Start date
          <input class="control" type="date" name="start_date" required>
        </label>
        <label>Due date
          <input class="control" type="date" name="due_date" required>
        </label>
      </div>
      <fieldset class="emp-fieldset">
        <legend>Members <span class="emp-optional">Optional. The lead is added automatically.</span></legend>
        <div class="emp-check-list" data-member-list></div>
      </fieldset>
      <section class="attachment-section emp-upload-section" aria-labelledby="new-project-files-title">
        <div class="attachment-section-heading">
          <div>
            <h3 id="new-project-files-title">Project files</h3>
            <p>Optional. Files upload after the project is created.</p>
          </div>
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
      <div class="emp-form-error" data-project-error role="alert" tabindex="-1" hidden></div>
      <div class="emp-dialog-actions">
        <button type="button" class="button button-secondary" data-project-close>Cancel</button>
        <button type="submit" class="button button-primary" data-project-submit>Create project</button>
      </div>
    </form>
  </section>

  <dialog class="emp-dialog" data-department-dialog aria-labelledby="department-dialog-title">
    <form data-department-form>
      <div class="emp-dialog-head">
        <div>
          <h2 id="department-dialog-title">Edit department details</h2>
          <p>Department head assignment and archive status stay managed by HR.</p>
        </div>
        <button type="button" class="button button-secondary" data-department-close aria-label="Close department editor">Close</button>
      </div>
      <label>Department name
        <input class="control" type="text" name="name" maxlength="255" required>
      </label>
      <div class="emp-grid-2">
        <label>Workday starts
          <input class="control" type="time" name="work_start_time" required>
        </label>
        <label>Grace period in minutes
          <input class="control" type="number" name="grace_period_minutes" min="0" step="1" required>
        </label>
      </div>
      <label>Timezone
        <input class="control" type="text" name="timezone" placeholder="Asia/Amman" required>
      </label>
      <fieldset class="emp-fieldset">
        <legend>Working days</legend>
        <div class="emp-check-list">
          <label class="emp-check"><input type="checkbox" name="working_days" value="mon"> Mon</label>
          <label class="emp-check"><input type="checkbox" name="working_days" value="tue"> Tue</label>
          <label class="emp-check"><input type="checkbox" name="working_days" value="wed"> Wed</label>
          <label class="emp-check"><input type="checkbox" name="working_days" value="thu"> Thu</label>
          <label class="emp-check"><input type="checkbox" name="working_days" value="fri"> Fri</label>
          <label class="emp-check"><input type="checkbox" name="working_days" value="sat"> Sat</label>
          <label class="emp-check"><input type="checkbox" name="working_days" value="sun"> Sun</label>
        </div>
      </fieldset>
      <div class="emp-form-error" data-department-error role="alert" tabindex="-1" hidden></div>
      <div class="emp-dialog-actions">
        <button type="button" class="button button-secondary" data-department-close>Cancel</button>
        <button type="submit" class="button button-primary" data-department-save>Save department</button>
      </div>
    </form>
  </dialog>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/employee/common.js') }}" defer></script>
<script src="{{ asset('js/employee/manage.js') }}?v=3" defer></script>
<script src="{{ asset('js/employee/projects.js') }}" defer></script>
<script src="{{ asset('js/employee/department-settings.js') }}" defer></script>
@endpush