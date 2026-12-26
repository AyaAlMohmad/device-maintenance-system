<article class="panel">
  <div class="panel-heading">
    <h2>{{ __('ui.comments.title') }}</h2>
  </div>
  <div class="schedule-list">
    @forelse ($comments as $comment)
      <div class="schedule-row">
        <div class="schedule-info">
          <b>{{ $comment->user->name }}</b>
          <small><x-datetime :value="$comment->created_at" /></small>
          <p class="text-block">{{ $comment->body }}</p>
        </div>
        @can('delete', $comment)
          <x-delete-button :action="route('comments.destroy', $comment)" />
        @endcan
      </div>
    @empty
      <p class="note">{{ __('ui.common.empty') }}</p>
    @endforelse
  </div>
  @can('create', [App\Models\Comment::class, $commentable])
    <form method="POST" action="{{ $action }}">
      @csrf
      <div class="form-grid">
        <label class="full-field">{{ __('ui.fields.comment') }}
          <textarea name="body" rows="3" maxlength="2000" required>{{ old('body') }}</textarea>
          <x-field-error field="body" />
        </label>
      </div>
      <div class="modal-actions"><button type="submit" class="primary-btn">{{ __('ui.comments.add') }}</button></div>
    </form>
  @endcan
</article>
