@extends('layouts.app')

@section('title', __('ui.devices.edit'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.devices.edit') }}: {{ $device->name }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('devices.update', $device) }}">
      @csrf
      @method('PUT')
      @include('devices._form')
    </form>
  </article>
@endsection
