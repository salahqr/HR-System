@php
  $query = request()->query('mode') === 'personal' ? ['mode' => 'personal'] : [];
  $items = [
    'dashboard' => ['terviq.employee.dashboard', 'Dashboard', '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>'],
    'appraisals' => ['terviq.employee.appraisals', 'My appraisals', '<path d="M5 3h14v18H5zM8 7h8M8 11h8M8 15h4"/><path d="m15 17 1.5 1.5L20 15"/>'],
    'projects'  => ['terviq.employee.projects', 'My projects', '<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3 10h18"/>'],
    'leave'     => ['terviq.employee.profile', 'Leave requests', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 10h18m-12 5h6"/>'],
    'records'   => ['terviq.employee.profile', 'Warnings & strikes', '<path d="m12 3 9 17H3z"/><path d="M12 9v5m0 3h.01"/>'],
    'profile'   => ['terviq.employee.profile', 'Profile', '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>'],
  ];
@endphp
<nav class="emp-tabs" aria-label="Employee pages">
  @foreach ($items as $key => [$routeName, $text, $icon])
    <a class="emp-tab {{ $active === $key ? 'is-active' : '' }}"
       href="{{ route($routeName, $query, false) }}{{ in_array($key, ['leave', 'records'], true) ? '#'.$key : '' }}"
       @if (in_array($key, ['profile', 'leave', 'records'], true)) data-profile-section="{{ $key }}" @endif
       @if ($active === $key) aria-current="page" @endif>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
      <span>{{ $text }}</span>
    </a>
  @endforeach
</nav>
