@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('warning'))
  <div class="alert alert-warning">{{ session('warning') }}</div>
@endif
@if(session('webhook_token'))
  <div class="alert alert-info">
    <strong>{{ __('Webhook token (copy now)') }}:</strong>
    <code class="user-select-all">{{ session('webhook_token') }}</code>
  </div>
@endif
@if($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
  </div>
@endif