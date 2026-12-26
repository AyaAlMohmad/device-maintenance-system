@extends('layouts.app')

@section('title', __('ui.maintenances.edit'))

@section('content')
  <div class="page-heading">
    <h1>{{ __('ui.maintenances.edit') }}: {{ $maintenance->title }}</h1>
  </div>
  <article class="panel settings-panel">
    <form method="POST" action="{{ route('maintenances.update', $maintenance) }}">
      @csrf
      @method('PUT')
      @include('maintenances._form')
    </form>
  </article>
@endsection
