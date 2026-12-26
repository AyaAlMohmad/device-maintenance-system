@extends('layouts.app')

@section('title', __('ui.faults.create'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.faults.create') }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('faults.store') }}">
      @csrf
      @include('faults._form')
    </form>
  </article>
@endsection
