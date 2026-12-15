<form method="POST" action="{{ route('admin.settings.update') }}" class="mb-4">
  @csrf
  @method('PUT')
  <input type="hidden" name="tab" value="backup">

  <h4 class="settings-section-title">{{ __('Backup & retention') }}</h4>
  <div class="form-group">
    <label class="d-block"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $backup['enabled'] ?? true))> {{ __('Enable scheduled backups') }}</label>
  </div>
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Keep last (days / copies)') }}</label>
        <input type="number" name="keep_days" class="form-control" min="1" max="365" value="{{ old('keep_days', $backup['keep_days'] ?? 14) }}" required>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="control-label">{{ __('Daily run time') }}</label>
        <input type="time" name="schedule_time" class="form-control" value="{{ old('schedule_time', $backup['schedule_time'] ?? '02:15') }}" required>
      </div>
    </div>
  </div>
  @if(!empty($backup['last_run_at']))
    <p class="text-muted mb-3">
      {{ __('Last run') }}: {{ $backup['last_run_at'] }}
      · {{ __('Status') }}: {{ $backup['last_run_status'] ?? '—' }}
    </p>
  @endif
  <div class="settings-save-bar">
    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save settings') }}</button>
  </div>
</form>

<div class="d-flex flex-wrap align-items-center mb-3" style="gap:8px;">
  <form method="POST" action="{{ route('admin.settings.backup.run') }}">
    @csrf
    <button type="submit" class="btn btn-outline-secondary"><i class="fa fa-database"></i> {{ __('Run backup now') }}</button>
  </form>
</div>

<h4 class="settings-section-title">{{ __('Stored backups') }}</h4>
<div class="table-responsive">
  <table class="table table-bordered table-hover">
    <thead>
      <tr>
        <th>{{ __('File') }}</th>
        <th>{{ __('Size') }}</th>
        <th>{{ __('Modified') }}</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      @forelse($backups as $file)
        <tr>
          <td>{{ $file['name'] }}</td>
          <td>{{ number_format(($file['size'] ?? 0) / 1024, 1) }} KB</td>
          <td>{{ date('Y-m-d H:i', $file['modified'] ?? 0) }}</td>
          <td>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.settings.backup.download', $file['name']) }}">
              <i class="fa fa-download"></i> {{ __('Download') }}
            </a>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="text-center text-muted">{{ __('No backups yet.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
