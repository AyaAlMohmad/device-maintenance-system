@if (session('success'))
  <div class="toast show" role="status" data-autohide>{{ session('success') }}</div>
@endif
@if (session('error'))
  <div class="alert danger" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
  <div class="alert danger" role="alert">
    @foreach ($errors->all() as $message)
      <div>{{ $message }}</div>
    @endforeach
  </div>
@endif
