@props(['action'])
<form method="POST" action="{{ $action }}" class="inline-form" data-confirm="{{ __('ui.common.confirm_delete') }}">
  @csrf
  @method('DELETE')
  <button type="submit" class="secondary-btn danger">{{ __('ui.actions.delete') }}</button>
</form>
