@extends('layouts.app')

@section('title', __('ui.faults.edit'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.faults.edit') }}</h1>
      <p class="subheading">{{ $fault->device->name }} · {{ $fault->device->lab->name }}</p>
    </div>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('faults.update', $fault) }}">
      @csrf
      @method('PUT')
      @include('faults._form')
    </form>
  </article>
@endsection
