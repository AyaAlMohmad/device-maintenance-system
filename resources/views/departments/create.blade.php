@extends('layouts.app')

@section('title', __('ui.departments.create'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.departments.create') }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('departments.store') }}">
      @csrf
      @include('departments._form')
    </form>
  </article>
@endsection
