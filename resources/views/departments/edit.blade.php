@extends('layouts.app')

@section('title', __('ui.departments.edit'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.departments.edit') }}: {{ $department->name }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('departments.update', $department) }}">
      @csrf
      @method('PUT')
      @include('departments._form')
    </form>
  </article>
@endsection
