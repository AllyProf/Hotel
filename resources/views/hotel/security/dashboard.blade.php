@extends('layouts.app')

@section('title', __('Security Dashboard'))

@section('content')
  @php $d = $data; @endphp
  <div class="app-title">
    <div>
      <h1><i class="fa fa-shield"></i> {{ __('Security Dashboard') }}</h1>
      <p>{{ __('Live posture for guards, devices, visitors, and alerts.') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item">{{ __('Physical Security') }}</li>
    </ul>
  </div>

  @include('hotel.security.partials.flash')

  <div class="row">
  @foreach([
    ['label' => __('Active incidents'), 'value' => $d['activeIncidents'], 'icon' => 'fa-exclamation-triangle'],
    ['label' => __('Guards on duty'), 'value' => $d['guardsOnDuty'], 'icon' => 'fa-users'],
    ['label' => __('Cameras online'), 'value' => $d['cameraOnline'].' / '.$d['cameraTotal'], 'icon' => 'fa-video-camera'],
    ['label' => __('Visitors inside'), 'value' => $d['visitorsInside'], 'icon' => 'fa-id-card-o'],
    ['label' => __('Open alerts'), 'value' => $d['activeAlerts'], 'icon' => 'fa-bell'],
  ] as $card)
    <div class="col-md-4 col-lg-2 mb-3">
      <div class="tile">
        <div class="tile-body text-center p-2">
          <i class="fa {{ $card['icon'] }} fa-2x text-primary mb-2"></i>
          <div class="small text-muted">{{ $card['label'] }}</div>
          <strong style="font-size:1.25rem;">{{ $card['value'] }}</strong>
        </div>
      </div>
    </div>
  @endforeach
  </div>

  <div class="row">
    <div class="col-lg-6 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Recent alerts') }}</h3>
        <div class="tile-body" id="security-alert-feed">
          <ul class="list-group list-group-flush">
            @forelse($d['recentAlerts'] as $alert)
              <li class="list-group-item px-0">
                <span class="badge badge-{{ $alert->severity === 'critical' ? 'danger' : 'warning' }}">{{ $alert->severity }}</span>
                <strong>{{ $alert->title }}</strong>
                <small class="text-muted d-block">{{ optional($alert->occurred_at)->format('d M Y H:i') }}</small>
              </li>
            @empty
              <li class="list-group-item px-0 text-muted">{{ __('No alerts yet.') }}</li>
            @endforelse
          </ul>
        </div>
      </div>
    </div>
    <div class="col-lg-6 mb-4">
      <div class="tile">
        <h3 class="tile-title">{{ __('Active patrols') }}</h3>
        <div class="tile-body">
          <table class="table table-sm">
            <thead><tr><th>{{ __('Patrol') }}</th><th>{{ __('Checkpoints') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>
            @forelse($d['patrols'] as $patrol)
              <tr>
                <td>{{ $patrol->name }}</td>
                <td>{{ $patrol->visits_count ?? 0 }} / {{ $patrol->checkpoints_count ?? 0 }}</td>
                <td>{{ $patrol->status }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-muted">{{ __('No scheduled patrols.') }}</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tile">
    <h3 class="tile-title">{{ __('Connected modules') }}</h3>
    <div class="tile-body d-flex flex-wrap" style="gap:8px;">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('hotel.lost-found.index', ['from' => 'security']) }}"><i class="fa fa-search"></i> {{ __('Lost & Found register') }}</a>
      <a class="btn btn-sm btn-outline-primary" href="{{ route('hotel.security.personnel.index') }}"><i class="fa fa-users"></i> {{ __('Personnel') }}</a>
      <a class="btn btn-sm btn-outline-primary" href="{{ route('hotel.staff.index') }}"><i class="fa fa-id-badge"></i> {{ __('Staff directory') }}</a>
      <a class="btn btn-sm btn-outline-primary" href="{{ route('hotel.audit-logs.index', ['category' => 'security']) }}"><i class="fa fa-history"></i> {{ __('Security audit') }}</a>
      <a class="btn btn-sm btn-outline-secondary" href="{{ route('hotel.cashier-shifts.index') }}"><i class="fa fa-exchange"></i> {{ __('PMS cashier shifts') }}</a>
    </div>
  </div>

  @push('scripts')
  <script>
    (function () {
      var lastId = {{ $d['recentAlerts']->max('id') ?? 0 }};
      var feed = document.getElementById('security-alert-feed');
      if (!feed) return;
      setInterval(function () {
        fetch(@json(route('hotel.security.dashboard.alerts')) + '?after_id=' + lastId, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); }).then(function (data) {
          if (!data.alerts || !data.alerts.length) return;
          data.alerts.forEach(function (a) {
            lastId = Math.max(lastId, a.id);
            var li = document.createElement('li');
            li.className = 'list-group-item px-0';
            li.innerHTML = '<span class="badge badge-warning">' + a.severity + '</span> <strong>' + a.title + '</strong>';
            feed.querySelector('ul').prepend(li);
          });
        });
      }, 20000);
    })();
  </script>
  @endpush
@endsection