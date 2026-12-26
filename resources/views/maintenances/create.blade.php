@extends('layouts.app')

@section('title', __('ui.maintenances.create'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.maintenances.create') }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('maintenances.store') }}">
      @csrf
      @include('maintenances._form')
    </form>
  </article>
@endsection
