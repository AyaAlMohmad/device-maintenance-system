@props(['field', 'bag' => 'default'])
@error($field, $bag)
  <span class="field-error">{{ $message }}</span>
@enderror
