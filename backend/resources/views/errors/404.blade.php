@extends('layouts.site')
@section('title', 'Page not found | PresenceHR')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/errors/404.css') }}">
@endpush
@section('content')
<main class="not-found-page">
  <div class="not-found-art" aria-hidden="true">
    <span class="not-found-ring ring-one"></span>
    <span class="not-found-ring ring-two"></span>
    <span class="not-found-number">404</span>
    <span class="not-found-spark spark-one"></span>
    <span class="not-found-spark spark-two"></span>
  </div>
  <div class="not-found-copy">
    <span class="launch-kicker"><span></span> PAGE NOT FOUND</span>
    <h1>This page took a<br><em>different route.</em></h1>
    <p>The address may be out of date, or the page may have moved. Choose a working destination and continue.</p>
    <div class="not-found-actions">
      <a class="button" href="{{ route('terviq.home') }}">Go to home</a>
      <a class="button button-secondary" href="{{ route('terviq.login') }}">Sign in</a>
    </div>
    <a class="not-found-back" href="{{ route('terviq.landing.original') }}">View the previous landing page</a>
  </div>
</main>
@endsection
