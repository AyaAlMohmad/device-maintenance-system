@extends('layouts.app')

@section('title', __('ui.users.edit'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.users.edit') }}: {{ $user->name }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('users.update', $user) }}">
      @csrf
      @method('PUT')
      @include('users._form')
    </form>
  </article>
@endsection
