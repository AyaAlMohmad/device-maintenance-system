@extends('layouts.app')

@section('title', __('ui.users.create'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.users.create') }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('users.store') }}">
      @csrf
      @include('users._form')
    </form>
  </article>
@endsection
