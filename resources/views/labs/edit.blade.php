@extends('layouts.app')

@section('title', __('ui.labs.edit'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.labs.edit') }}: {{ $lab->name }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('labs.update', $lab) }}">
      @csrf
      @method('PUT')
      @include('labs._form')
    </form>
  </article>
@endsection
