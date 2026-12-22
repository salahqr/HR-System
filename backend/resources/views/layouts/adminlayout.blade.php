<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">

  <title>@yield('title', config('app.name', 'PresenceHR').' Admin')</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}?v=2">

  <link rel="stylesheet" href="{{ asset('css/index.css') }}?v=3">
  <link rel="stylesheet" href="{{ asset('css/shared.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/index.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/page-insights.css') }}">

  @stack('styles')

  <link rel="stylesheet" href="{{ asset('css/attachments.css') }}">
  <link rel="stylesheet" href="{{ asset('css/workspace-page.css') }}?v=4">
</head>

<body
  data-login-url="{{ route('terviq.login', [], false) }}"
  data-first-login-url="{{ route('terviq.password.reset', [], false) }}"
  data-home-url="{{ route('terviq.home', [], false) }}"
  data-admin-dashboard-url="{{ route('terviq.admin.dashboard', [], false) }}"
  data-hr-dashboard-url="{{ route('terviq.hr.dashboard', [], false) }}"
  data-employee-dashboard-url="{{ route('terviq.employee.dashboard', [], false) }}"
>

<div class="admin-shell">

  <aside class="admin-sidebar" data-admin-sidebar aria-label="PresenceHR navigation">

    <a class="admin-brand" href="{{ route('terviq.admin.dashboard') }}" data-workspace-home>
      <svg class="brand-mark" viewBox="0 0 40 40" role="img" aria-label="PresenceHR">
        <path
          class="brand-mark-primary"
          d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z"
          fill="none"
          stroke="currentColor"
          stroke-width="3"
          stroke-linejoin="round"
        />
        <path
          class="brand-mark-accent"
          d="m14 21 5 5 10-12"
          fill="none"
          stroke="currentColor"
          stroke-width="3"
          stroke-linecap="round"
          stroke-linejoin="round"
        />
      </svg>

      <span>PresenceHR</span>
    </a>

    <nav class="admin-nav" aria-label="Main menu">
      <section class="admin-nav-group" aria-label="Workspace">
        <span class="admin-nav-label">Workspace</span>
      <a href="{{ route('terviq.admin.dashboard') }}" data-admin-nav data-dashboard-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <rect x="3" y="3" width="8" height="8" rx="1"/>
          <rect x="13" y="3" width="8" height="5" rx="1"/>
          <rect x="13" y="10" width="8" height="11" rx="1"/>
          <rect x="3" y="13" width="8" height="8" rx="1"/>
        </svg>
        <span data-nav-dashboard-label>Dashboard</span>
      </a>

      <a href="{{ route('terviq.admin.users.index') }}" data-admin-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <circle cx="9" cy="8" r="4"/>
          <path d="M2 21v-2a7 7 0 0 1 14 0v2M16 4a4 4 0 1 1 0 8m2 3a5 5 0 0 1 4 5v1"/>
        </svg>
        Employees
      </a>

      <a href="{{ route('terviq.admin.departments.index') }}" data-admin-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <rect x="3" y="4" width="18" height="17" rx="2"/>
          <path d="M8 2v4m8-4v4M3 10h18M8 14h3m2 0h3"/>
        </svg>
        Departments
      </a>
      </section>

      <section class="admin-nav-group" aria-label="Attendance and records">
        <span class="admin-nav-label">Attendance &amp; records</span>
      <a href="{{ route('terviq.admin.holidays.index') }}" data-admin-nav data-admin-only-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <rect x="3" y="4" width="18" height="17" rx="2"/>
          <path d="M8 2v4m8-4v4M3 10h18M8 14h3m2 0h3m-8 3h3"/>
        </svg>
        Holidays
      </a>

      <a href="{{ route('terviq.admin.attendance.index') }}" data-admin-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <circle cx="12" cy="12" r="9"/>
          <path d="M12 7v5l3 2"/>
        </svg>
        Attendance
      </a>

      <a href="{{ route('terviq.admin.leave-requests.index') }}" data-admin-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <rect x="3" y="4" width="18" height="17" rx="2"/>
          <path d="M8 2v4m8-4v4M3 10h18M8 14h5"/>
        </svg>
        Leave requests
      </a>

      <a href="{{ route('terviq.admin.discipline.index') }}" data-admin-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <path d="m12 3 9 17H3z"/>
          <path d="M12 9v5m0 3h.01"/>
        </svg>
        Warnings &amp; strikes
      </a>
      </section>

      <section class="admin-nav-group" aria-label="People management">
        <span class="admin-nav-label">People management</span>
      <a href="{{ route('terviq.admin.appraisals.index') }}" data-admin-nav data-appraisals-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <path d="M5 3h14v18H5zM8 7h8M8 11h8M8 15h4"/>
          <path d="m15 17 1.5 1.5L20 15"/>
        </svg>
        Appraisals
      </a>

      <a href="{{ route('terviq.admin.salaries.index') }}" data-admin-nav data-salaries-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <rect x="2.5" y="5" width="19" height="14" rx="2"/><circle cx="12" cy="12" r="3"/>
          <path d="M6 9h.01M18 15h.01"/>
        </svg>
        Salaries
      </a>
      </section>
      <a href="{{ route('terviq.admin.projects.index', [], false) }}" data-admin-nav data-project-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
          <path d="M3 10h18"/>
        </svg>
        <span>Projects</span>
      </a>


    </nav>

    <!-- Silk wave (lines are drawn by js/admin/sidebar-wave.js) -->
    <svg class="sidebar-wave" id="sideWave" viewBox="0 0 248 400"
         preserveAspectRatio="xMidYMax slice" aria-hidden="true">
      <defs>
        <linearGradient id="sF" gradientUnits="userSpaceOnUse" x1="0" y1="400" x2="248" y2="110">
          <stop offset="0"  stop-color="#1B3E48" stop-opacity="0"/>
          <stop offset=".5" stop-color="#1B3E48" stop-opacity=".9"/>
          <stop offset="1"  stop-color="#267C80" stop-opacity=".75"/>
        </linearGradient>
        <linearGradient id="sLn" gradientUnits="userSpaceOnUse" x1="0" y1="400" x2="248" y2="110">
          <stop offset="0"   stop-color="#5CC9C3" stop-opacity="0"/>
          <stop offset=".45" stop-color="#5CC9C3" stop-opacity=".9"/>
          <stop offset="1"   stop-color="#8FE9E2" stop-opacity="1"/>
        </linearGradient>
        <filter id="sB" x="-30%" y="-30%" width="160%" height="160%">
          <feGaussianBlur stdDeviation="10"/>
        </filter>
      </defs>
    </svg>

    <div class="admin-sidebar-bottom">
      <details class="sidebar-account">
        <summary class="sidebar-account-trigger">
          <span class="admin-avatar" data-user-initials aria-hidden="true">…</span>
          <span class="sidebar-account-name"><strong data-user-name>Loading account…</strong><small data-user-role>Checking access</small></span>
          <svg class="sidebar-account-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg>
        </summary>
        <div class="sidebar-account-menu">
      <label class="admin-mode-picker" data-admin-mode-picker hidden>
        <span>Switch view</span>
        <select class="control" data-admin-mode-select aria-label="Switch to another PresenceHR view">
          <option value="/hr/dashboard">HR dashboard</option>
          <option value="/employee/dashboard?mode=personal">Personal employee view</option>
        </select>
      </label>
          <button type="button" class="button button-quiet sidebar-logout" data-logout>Log out</button>
        </div>
      </details>
    </div>
  </aside>

  <div class="admin-main">

    <header class="admin-topbar">

      <div class="admin-topbar-title">

        <button
          type="button"
          class="icon-button admin-mobile-menu"
          data-sidebar-toggle
          aria-label="Open navigation"
          aria-expanded="false"
        >
          <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M4 7h16M4 12h16M4 17h16"/>
          </svg>
        </button>

        <strong>@yield('page-title', 'PresenceHR Admin')</strong>

      </div>

      <div class="admin-topbar-right">

        <div
          class="admin-person-search"
          data-person-search
          data-profile-route-template="{{ route('terviq.admin.users.show', ['id' => '__TERVIQ_USER_ID__']) }}"
        >
          <label class="sr-only" for="admin-person-search-input">
            Search active employees
          </label>

          <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10.8" cy="10.8" r="6.8"/>
            <path d="m16 16 4.5 4.5"/>
          </svg>

          <input
            id="admin-person-search-input"
            type="search"
            role="combobox"
            placeholder="Find an employee…"
            autocomplete="off"
            aria-autocomplete="list"
            aria-haspopup="listbox"
            aria-controls="admin-person-search-results"
            aria-expanded="false"
          >

          <span class="search-shortcut" aria-hidden="true">/</span>

          <div
            id="admin-person-search-results"
            class="person-search-results"
            role="listbox"
            aria-label="Employee search results"
            hidden
          ></div>

          <span class="sr-only" data-person-search-status aria-live="polite"></span>
        </div>

      </div>

    </header>

    <div
      class="notice notice-warning identity-warning"
      data-identity-warning
      role="status"
      hidden
    ></div>

    <main class="admin-content">
      @yield('content')
    </main>

  </div>

</div>

<script src="{{ asset('js/api.js') }}" defer></script>
<script src="{{ asset('js/shared.js') }}" defer></script>
<script src="{{ asset('js/admin/sidebar-wave.js') }}" defer></script>
<script src="{{ asset('js/admin/layout.js') }}" defer></script>

<script src="{{ asset('js/admin/page-insights.js') }}" defer></script>

<script src="{{ asset('js/attachment-ui.js') }}" defer></script>
  <script src="{{ asset('js/workspace-page.js') }}?v=1" defer></script>
  @stack('scripts')

</body>
</html>
