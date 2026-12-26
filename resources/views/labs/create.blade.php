@extends('layouts.app')

@section('title', __('ui.labs.create'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.labs.create') }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('labs.store') }}">
      @csrf
      @include('labs._form')
    </form>
  </article>
@endsection
