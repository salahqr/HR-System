<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}?v=2">
  <title>@yield('title', config('app.name', 'PresenceHR'))</title>
  <link rel="stylesheet" href="{{ asset('css/index.css') }}?v=3">
  <link rel="stylesheet" href="{{ asset('css/shared.css') }}">
  <link rel="stylesheet" href="{{ asset('css/role/layout.css') }}">
  @stack('styles')

  <link rel="stylesheet" href="{{ asset('css/attachments.css') }}">
  <link rel="stylesheet" href="{{ asset('css/workspace-page.css') }}?v=4">
</head>
<body class="{{ request()->routeIs('terviq.hr.*') ? 'hr-workspace' : '' }}" data-login-url="{{ route('terviq.login', [], false) }}" data-first-login-url="{{ route('terviq.password.reset', [], false) }}" data-home-url="{{ route('terviq.home', [], false) }}" data-admin-dashboard-url="{{ route('terviq.admin.dashboard', [], false) }}" data-hr-dashboard-url="{{ route('terviq.hr.dashboard', [], false) }}" data-employee-dashboard-url="{{ route('terviq.employee.dashboard', [], false) }}" data-expected-role="@yield('role-key')" data-admin-preview="{{ request()->query('mode') === 'admin-preview' ? 'true' : 'false' }}" data-personal-view="{{ request()->query('mode') === 'personal' ? 'true' : 'false' }}">
  <header class="role-header">
    <a class="brand-lockup" href="{{ route('terviq.employee.dashboard', [], false) }}" data-role-home>
      <svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true"><path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/><path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span>PresenceHR</span>
    </a>
    @unless(request()->routeIs('terviq.hr.*'))
    <div class="role-header-actions" @if(request()->routeIs('terviq.hr.*')) hidden @endif>
      @unless(request()->routeIs('terviq.hr.*')) <span class="role-identity" data-role-user-name></span> @endunless
      <span class="role-chip">@yield('role-label')</span>

      {{-- Admin: open HR / employee portal preview --}}
      <label class="role-mode-picker role-mode-picker-personal" data-admin-portals hidden>
        <span class="role-mode-label">Open portal</span>
        <select class="control" data-portal-switch aria-label="Open portal">
          <option value="/admin/dashboard">Admin portal</option>
          <option value="/hr/dashboard?mode=admin-preview">HR portal preview</option>
          <option value="/employee/dashboard?mode=admin-preview">Employee portal preview</option>
        </select>
      </label>

      {{-- HR: switch between personal employee view and HR dashboard --}}
      <label class="role-mode-picker role-mode-picker-personal" data-workspace-switches="personal" hidden>
        <span class="role-mode-label">Switch view</span>
        <select class="control" data-workspace-switch aria-label="Switch view">
          <option value="/hr/dashboard">HR dashboard</option>
          <option value="/employee/dashboard?mode=personal">Personal employee view</option>
        </select>
      </label>

      <button class="button button-secondary" type="button" data-logout>Log out</button>
    </div>
    @endunless
  </header>
  @if (request()->routeIs('terviq.hr.*'))
    <nav class="role-nav" data-role-nav aria-label="HR dashboard navigation">
      <div class="role-nav-group">
        <a href="{{ route('terviq.hr.dashboard', [], false) }}" data-hr-nav>Dashboard</a>
        <a href="{{ route('terviq.admin.attendance.index', [], false) }}" data-hr-nav>Attendance</a>
        <a href="{{ route('terviq.admin.leave-requests.index', [], false) }}" data-hr-nav>Leave</a>
        <a href="{{ route('terviq.admin.users.index', [], false) }}" data-hr-nav>Employees</a>
        <a href="{{ route('terviq.admin.departments.index', [], false) }}" data-hr-nav>Departments</a>
        <a href="{{ route('terviq.admin.projects.index', [], false) }}" data-hr-nav>Projects</a>
        <a href="{{ route('terviq.admin.discipline.index', [], false) }}" data-hr-nav>Warnings &amp; strikes</a>
        <a href="{{ route('terviq.admin.appraisals.index', [], false) }}" data-hr-nav>Appraisals</a>
        <a href="{{ route('terviq.admin.holidays.index', [], false) }}" data-hr-nav data-hr-supervisor-nav>Holidays</a>
        <a href="{{ route('terviq.admin.salaries.index', [], false) }}" data-hr-nav data-hr-supervisor-nav>Salaries</a>

      </div>
      <div class="hr-sidebar-account">
        <details class="sidebar-account">
          <summary class="sidebar-account-trigger">
            <span class="sidebar-account-name"><strong data-role-user-name>Account</strong><small>HR workspace</small></span>
            <svg class="sidebar-account-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg>
          </summary>
          <div class="sidebar-account-menu">
            <a href="{{ route('terviq.employee.dashboard', ['mode' => 'personal'], false) }}">Switch to personal view</a>
            <button type="button" class="button button-secondary" data-logout>Log out</button>
          </div>
        </details>
      </div>
    </nav>
  @endif
  <main class="role-main">
    @yield('content')
  </main>
  <footer class="role-footer"><a href="{{ route('terviq.home') }}">PresenceHR</a><span>Your role controls what the API allows.</span></footer>
  <script src="{{ asset('js/api.js') }}" defer></script>
  <script src="{{ asset('js/shared.js') }}" defer></script>
  <script src="{{ asset('js/role/layout.js') }}" defer></script>
  <script src="{{ asset('js/attachment-ui.js') }}" defer></script>
  <script src="{{ asset('js/workspace-page.js') }}?v=1" defer></script>
  @stack('scripts')
</body>
</html>