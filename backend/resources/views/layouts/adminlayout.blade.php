<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">

  <title>@yield('title', config('app.name', 'TERVIQ').' Admin')</title>

  <link rel="stylesheet" href="{{ asset('css/index.css') }}">
  <link rel="stylesheet" href="{{ asset('css/shared.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/index.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/page-insights.css') }}">

  @stack('styles')
</head>

<body
  data-login-url="{{ route('terviq.login') }}"
  data-first-login-url="{{ route('terviq.password.reset') }}"
  data-home-url="{{ route('terviq.home') }}"
  data-admin-dashboard-url="{{ route('terviq.admin.dashboard') }}"
  data-hr-dashboard-url="{{ route('terviq.hr.dashboard') }}"
  data-employee-dashboard-url="{{ route('terviq.employee.dashboard') }}"
>

<div class="admin-shell">

  <aside class="admin-sidebar" data-admin-sidebar aria-label="Workspace navigation">

    <a class="admin-brand" href="{{ route('terviq.admin.dashboard') }}" data-workspace-home>
      <svg class="brand-mark" viewBox="0 0 40 40" role="img" aria-label="TERVIQ">
        <path
          d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z"
          fill="none"
          stroke="currentColor"
          stroke-width="3"
          stroke-linejoin="round"
        />
        <path
          d="m14 21 5 5 10-12"
          fill="none"
          stroke="currentColor"
          stroke-width="3"
          stroke-linecap="round"
          stroke-linejoin="round"
        />
      </svg>

      <span>{{ config('app.name', 'TERVIQ') }}</span>
    </a>

    <nav class="admin-nav" aria-label="Workspace">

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

      <a href="{{ route('terviq.admin.projects.index') }}" data-admin-nav data-project-nav>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
          <path d="M3 10h18"/>
        </svg>
        <span>Projects</span>
      </a>

    </nav>
<svg class="sidebar-wave-art"
     viewBox="0 0 222 260"
     preserveAspectRatio="none"
     aria-hidden="true">
  <defs>
    <!-- light teal ribbon: invisible on the left, brighter on the right -->
    <linearGradient id="gradTeal" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0%"   stop-color="#137a82" stop-opacity="0"/>
      <stop offset="55%"  stop-color="#16878e" stop-opacity="0.35"/>
      <stop offset="100%" stop-color="#1fa3a6" stop-opacity="0.70"/>
    </linearGradient>

    <!-- dark blue ribbon: lies over the teal one -->
    <linearGradient id="gradDark" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0%"   stop-color="#0a2f3b" stop-opacity="0"/>
      <stop offset="55%"  stop-color="#0c3a48" stop-opacity="0.45"/>
      <stop offset="100%" stop-color="#0e4656" stop-opacity="0.85"/>
    </linearGradient>

    <filter id="silk" x="-5%" y="-5%" width="110%" height="110%">
      <feGaussianBlur stdDeviation="1.4"/>
    </filter>
  </defs>

  <g filter="url(#silk)">
    <!-- teal ribbon (behind) -->
    <path d="M0,150 C60,175 130,120 222,40
             L222,125 C140,195 60,230 0,215 Z"
          fill="url(#gradTeal)"/>

    <!-- dark ribbon (in front, overlaps the lower half of the teal one) -->
    <path d="M0,195 C70,215 140,160 222,95
             L222,185 C150,235 70,255 0,245 Z"
          fill="url(#gradDark)"/>
  </g>
</svg>



    <div class="admin-sidebar-bottom">

      <button type="button" class="button button-quiet sidebar-logout" data-logout>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M10 17l5-5-5-5"/>
          <path d="M15 12H3"/>
          <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
        </svg>
        <span data-button-label>Log out</span>
      </button>

      <div class="admin-user-mini">
        <span class="admin-avatar" data-user-initials aria-hidden="true">…</span>
        <span>
          <strong data-user-name>Loading account…</strong>
          <small data-user-role>Checking access</small>
        </span>
      </div>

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

        <strong>@yield('page-title', 'TERVIQ Admin')</strong>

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
<script src="{{ asset('js/admin/layout.js') }}" defer></script>
<script src="{{ asset('js/admin/page-insights.js') }}" defer></script>

@stack('scripts')

</body>
</html>