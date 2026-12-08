@if (session('ok'))    <div class="alert alert-success" role="status">{{ session('ok') }}</div> @endif
@if (session('error')) <div class="alert alert-danger" role="alert">{{ session('error') }}</div> @endif
@if ($errors->any())
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
  </div>
@endif
