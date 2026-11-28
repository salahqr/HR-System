<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', config('app.name', 'TERVIQ'))</title>
  <link rel="stylesheet" href="{{ asset('css/index.css') }}">
  <link rel="stylesheet" href="{{ asset('css/shared.css') }}">
  <link rel="stylesheet" href="{{ asset('css/role/layout.css') }}">
  @stack('styles')
</head>
<body data-login-url="{{ route('terviq.login') }}" data-first-login-url="{{ route('terviq.password.reset') }}" data-home-url="{{ route('terviq.home') }}" data-admin-dashboard-url="{{ route('terviq.admin.dashboard') }}" data-hr-dashboard-url="{{ route('terviq.hr.dashboard') }}" data-employee-dashboard-url="{{ route('terviq.employee.dashboard') }}" data-expected-role="@yield('role-key')">
  <header class="role-header">
    <a class="brand-lockup" href="{{ route('terviq.employee.dashboard') }}" data-role-home>
      <svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true"><path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/><path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span>{{ config('app.name', 'TERVIQ') }}</span>
    </a>
    <div class="role-header-actions">
      <span class="role-identity" data-role-user-name></span>
      <span class="role-chip">@yield('role-label')</span>
      <button class="button button-secondary" type="button" data-logout>Log out</button>
    </div>
  </header>
  <nav class="role-nav" aria-label="Workspace navigation" data-role-nav>
    <div class="role-nav-group" data-role-nav-for="hr" hidden>
      <a href="#hr-attendance">Attendance</a>
      <a href="#hr-leave">Leave</a>
      <a href="{{ route('terviq.admin.users.index') }}">Employees</a>
      <a href="{{ route('terviq.admin.departments.index') }}">Departments</a>
      <a href="{{ route('terviq.admin.discipline.index') }}">Warnings &amp; strikes</a>
      <a href="{{ route('terviq.admin.projects.index') }}">Projects</a>
    </div>
    <div class="role-nav-group" data-role-nav-for="employee" hidden>
      <a href="#employee-attendance">Attendance</a>
      <a href="#employee-department">Department</a>
      <a href="#employee-projects">Projects</a>
      <a href="#employee-tasks">Tasks</a>
      <a href="#employee-leave">Leave</a>
      <a href="#employee-discipline">My records</a>
    </div>
  </nav>
  <main class="role-main">
    @yield('content')
  </main>
  <footer class="role-footer"><a href="{{ route('terviq.home') }}">TERVIQ</a><span>Your role controls what the API allows.</span></footer>
  <script src="{{ asset('js/api.js') }}" defer></script>
  <script src="{{ asset('js/shared.js') }}" defer></script>
  <script src="{{ asset('js/role/layout.js') }}" defer></script>
  @stack('scripts')
</body>
</html>
