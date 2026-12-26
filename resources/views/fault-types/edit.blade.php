@extends('layouts.app')

@section('title', __('ui.fault_types.edit'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.fault_types.edit') }}: {{ $faultType->name }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('fault-types.update', $faultType) }}">
      @csrf
      @method('PUT')
      @include('fault-types._form')
    </form>
  </article>
@endsection
