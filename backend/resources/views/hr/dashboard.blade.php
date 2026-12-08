@extends('layouts.adminlayout')
@section('title', 'HR dashboard | PresenceHR')
@section('page-title', 'HR dashboard')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/role/hr-dashboard.css') }}">
@endpush

@section('content')
<section class="role-dashboard" data-hr-dashboard
         data-project-route-template="{{ route('terviq.admin.projects.show', ['id' => '__TERVIQ_ID__']) }}"
         data-user-route-template="{{ route('terviq.admin.users.show', ['id' => '__TERVIQ_ID__']) }}">

  <header class="hr-hero">
    <div>
      <h1 data-greeting>HR dashboard</h1>
      <p><span data-today></span> · <span data-profile-meta>Checking account details…</span></p>
    </div>
    <div class="hr-hero-actions">
      <a class="button button-primary" target="_blank" rel="noopener noreferrer"
         href="{{ route('terviq.admin.users.index', ['create' => 1], false) }}">+ Employee</a>
      <a class="button button-secondary" target="_blank" rel="noopener noreferrer"
         href="{{ route('terviq.admin.departments.index', ['create' => 1], false) }}">+ Department</a>
      <a class="button button-secondary" target="_blank" rel="noopener noreferrer"
         href="{{ route('terviq.admin.projects.index', ['create' => 1], false) }}">+ Project</a>
      <button type="button" class="button button-secondary" data-refresh>Refresh</button>
      <button type="button" class="button button-secondary" data-export disabled>Export CSV</button>
    </div>
  </header>

  <div data-kpis aria-live="polite"></div>

  <section class="hr-today" data-section="reports" aria-label="Today and attendance trend">
    <div data-body aria-live="polite"></div>
  </section>

  <section class="panel hr-panel" aria-label="HR records">
    <div class="hr-tablist" role="tablist" aria-label="HR records">
      <button type="button" role="tab" class="is-active" aria-selected="true" data-tab="attendance">Attendance</button>
      <button type="button" role="tab" aria-selected="false" tabindex="-1" data-tab="employees">Employees</button>
      <button type="button" role="tab" aria-selected="false" tabindex="-1" data-tab="discipline">Warnings</button>
      <button type="button" role="tab" aria-selected="false" tabindex="-1" data-tab="departments">Departments</button>
      <button type="button" role="tab" aria-selected="false" tabindex="-1" data-tab="projects">Projects</button>
    </div>

    <div class="hr-pane" role="tabpanel" data-tabpanel="attendance" data-section="attendance">
      <div class="hr-scroll hr-scroll-flush" data-body></div>
      <div class="pagination" data-pager></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.attendance.index') }}">Filter and correct attendance</a>
    </div>

    <div class="hr-pane" role="tabpanel" data-tabpanel="employees" data-section="employees" hidden>
      <div class="hr-search">
        <input class="control" type="search" placeholder="Search by name" aria-label="Search employees by name" data-employee-search>
      </div>
      <div class="hr-scroll" data-body></div>
      <div class="pagination" data-pager></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.users.index') }}">Open employee directory</a>
    </div>

    <div class="hr-pane" role="tabpanel" data-tabpanel="discipline" data-section="discipline" hidden>
      <div class="hr-scroll" data-body></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.discipline.index') }}">Issue or review records</a>
    </div>

    <div class="hr-pane" role="tabpanel" data-tabpanel="departments" data-section="departments" hidden>
      <div class="hr-scroll" data-body></div>
      <div class="pagination" data-pager></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.departments.index') }}">Manage departments</a>
    </div>

    <div class="hr-pane" role="tabpanel" data-tabpanel="projects" data-section="projects" hidden>
      <div class="hr-scroll" data-body></div>
      <a class="hr-panel-link" href="{{ route('terviq.admin.projects.index') }}">Open project directory</a>
    </div>
  </section>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/role/hr-dashboard.js') }}" defer></script>
@endpush