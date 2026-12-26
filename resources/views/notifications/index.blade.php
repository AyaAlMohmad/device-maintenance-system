@extends('layouts.app')

@section('title', __('ui.nav.notifications'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.notifications.title') }}</h1>
      <p class="subheading">{{ __('ui.notifications.subtitle') }}</p>
    </div>
    @if (auth()->user()->unreadNotifications()->exists())
      <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        @method('PATCH')
        <button type="submit" class="primary-btn">{{ __('ui.notifications.mark_all_read') }}</button>
      </form>
    @endif
  </div>

  <article class="panel">
    <div class="alert-list">
      @forelse ($notifications as $notification)
        <div class="alert-item">
          <span class="alert-symbol blue-bg">♧</span>
          <div>
            <b>{{ App\Notifications\NotificationMessage::render($notification->data) }}</b>
            <small>{{ $notification->created_at->diffForHumans() }}</small>
          </div>
          @if ($notification->unread())
            <span class="badge info">{{ __('ui.notifications.new') }}</span>
          @endif
          @if ($link = App\Notifications\NotificationMessage::link($notification->data, auth()->user()))
            <a class="secondary-btn" href="{{ $link }}">{{ __('ui.notifications.open') }}</a>
          @else
            <span class="note">{{ __('ui.notifications.unavailable') }}</span>
          @endif
          @if ($notification->unread())
            <form method="POST" action="{{ route('notifications.update', $notification->id) }}">
              @csrf
              @method('PATCH')
              <button type="submit" class="secondary-btn">{{ __('ui.notifications.mark_read') }}</button>
            </form>
          @endif
        </div>
      @empty
        <p class="note">{{ __('ui.notifications.empty') }}</p>
      @endforelse
    </div>
    {{ $notifications->links('partials.pagination') }}
  </article>
@endsection
