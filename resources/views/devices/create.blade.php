@extends('layouts.app')

@section('title', __('ui.devices.create'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.devices.create') }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('devices.store') }}">
      @csrf
      @include('devices._form')
    </form>
  </article>
@endsection
