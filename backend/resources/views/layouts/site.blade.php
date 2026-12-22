<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', config('app.name', 'PresenceHR'))</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}?v=2">

  <link rel="stylesheet" href="{{ asset('css/index.css') }}?v=3">
  <link rel="stylesheet" href="{{ asset('css/shared.css') }}">
  @include('partials.cookie-banner')
  @stack('styles')

</head>
<body data-login-url="{{ route('terviq.login') }}" data-login-role="{{ $loginRole ?? '' }}" data-first-login-url="{{ route('terviq.password.reset') }}" data-admin-dashboard-url="{{ route('terviq.admin.dashboard') }}" data-hr-dashboard-url="{{ route('terviq.hr.dashboard') }}" data-employee-dashboard-url="{{ route('terviq.employee.dashboard') }}">
  @yield('content')
  <script src="{{ asset('js/api.js') }}" defer></script>
  <script src="{{ asset('js/shared.js') }}" defer></script>
  @stack('scripts')
</body>
</html>
