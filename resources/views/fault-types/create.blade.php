@extends('layouts.app')

@section('title', __('ui.fault_types.create'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.fault_types.create') }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('fault-types.store') }}">
      @csrf
      @include('fault-types._form')
    </form>
  </article>
@endsection
