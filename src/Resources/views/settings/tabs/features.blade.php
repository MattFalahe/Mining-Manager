<form method="POST" action="{{ route('mining-manager.settings.update-features') }}">
    @csrf
    
    <h4>
        <i class="fas fa-toggle-on"></i>
        {{ trans('mining-manager::settings.feature_settings') }}
    </h4>
    <hr>

    <div class="info-banner">
        <i class="fas fa-info-circle"></i>
        <strong>{{ trans('mining-manager::settings.info') }}:</strong>
        {{ trans('mining-manager::settings.features_info') }}
    </div>

    {{-- Core Features --}}
    <div class="card bg-dark mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-cubes"></i>
                {{ trans('mining-manager::settings.core_features') }}
            </h5>
        </div>
        <div class="card-body">
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="enable_tax_tracking" 
                       name="enable_tax_tracking" 
                       value="1"
                       {{ old('enable_tax_tracking', $settings->enable_tax_tracking ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enable_tax_tracking">
                    <i class="fas fa-coins"></i>
                    <strong>{{ trans('mining-manager::settings.enable_tax_tracking') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.enable_tax_tracking_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="enable_ledger_tracking" 
                       name="enable_ledger_tracking" 
                       value="1"
                       {{ old('enable_ledger_tracking', $settings->enable_ledger_tracking ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enable_ledger_tracking">
                    <i class="fas fa-book"></i>
                    <strong>{{ trans('mining-manager::settings.enable_ledger_tracking') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.enable_ledger_tracking_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="enable_analytics" 
                       name="enable_analytics" 
                       value="1"
                       {{ old('enable_analytics', $settings->enable_analytics ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enable_analytics">
                    <i class="fas fa-chart-bar"></i>
                    <strong>{{ trans('mining-manager::settings.enable_analytics') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.enable_analytics_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="enable_reports" 
                       name="enable_reports" 
                       value="1"
                       {{ old('enable_reports', $settings->enable_reports ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enable_reports">
                    <i class="fas fa-file-alt"></i>
                    <strong>{{ trans('mining-manager::settings.enable_reports') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.enable_reports_help') }}
                </small>
            </div>
        </div>
    </div>

    {{-- Mining Events --}}
    <div class="card bg-dark mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-calendar-star"></i>
                {{ trans('mining-manager::settings.mining_events') }}
            </h5>
        </div>
        <div class="card-body">
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="enable_events" 
                       name="enable_events" 
                       value="1"
                       {{ old('enable_events', $settings->enable_events ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enable_events">
                    <i class="fas fa-calendar-check"></i>
                    <strong>{{ trans('mining-manager::settings.enable_events') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.enable_events_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="allow_event_creation" 
                       name="allow_event_creation" 
                       value="1"
                       {{ old('allow_event_creation', $settings->allow_event_creation ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="allow_event_creation">
                    <i class="fas fa-plus-circle"></i>
                    <strong>{{ trans('mining-manager::settings.allow_event_creation') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.allow_event_creation_help') }}
                </small>
            </div>


        </div>
    </div>

    {{-- Moon Mining --}}
    <div class="card bg-dark mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-moon"></i>
                {{ trans('mining-manager::settings.moon_mining') }}
            </h5>
        </div>
        <div class="card-body">
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox"
                       class="custom-control-input"
                       id="enable_moon_tracking"
                       name="enable_moon_tracking"
                       value="1"
                       {{ old('enable_moon_tracking', $settings->enable_moon_tracking ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="enable_moon_tracking">
                    <i class="fas fa-satellite-dish"></i>
                    <strong>{{ trans('mining-manager::settings.enable_moon_tracking') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.enable_moon_tracking_help') }}
                </small>
            </div>

            <div class="form-group mb-0">
                <label for="theft_overdue_days">
                    <i class="fas fa-user-secret"></i>
                    <strong>Days Overdue Before Theft</strong>
                    <span class="badge badge-info ml-1">{{ trans('mining-manager::settings.applies_to_all_corporations') }}</span>
                </label>
                <div class="input-group" style="max-width: 220px;">
                    <input type="number"
                           class="form-control @error('theft_overdue_days') is-invalid @enderror"
                           id="theft_overdue_days"
                           name="theft_overdue_days"
                           value="{{ old('theft_overdue_days', $settings->theft_overdue_days ?? 15) }}"
                           min="0"
                           max="365"
                           required>
                    <div class="input-group-append">
                        <span class="input-group-text">Days</span>
                    </div>
                </div>
                <small class="form-text text-muted">
                    A non-member mining at your refineries counts as theft once a bill on their account is
                    more than this many days past its due date and still unpaid, or at once while the Global
                    profile's moon rates are 100%. Members are never flagged; their overdue bills are for the
                    reminders and the outstanding digest. Default: 15 days.
                </small>
                @error('theft_overdue_days')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    {{-- Moon value by timezone --}}
    @php
        $tzEnabled = (bool) old('enable_moon_timezones', $settings->enable_moon_timezones ?? true);
        $tzRows = old('moon_timezones', $settings->moon_timezones ?? \MiningManager\Services\Moon\TimezoneWindows::DEFAULTS);
        $tzRows = is_array($tzRows) ? array_values($tzRows) : \MiningManager\Services\Moon\TimezoneWindows::DEFAULTS;
    @endphp
    <div class="card bg-dark mb-3" id="moon-timezones-card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-globe-europe"></i>
                Moon value by timezone
                <span class="badge badge-info ml-1">{{ trans('mining-manager::settings.applies_to_all_corporations') }}</span>
            </h5>
        </div>
        <div class="card-body">
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox"
                       class="custom-control-input"
                       id="enable_moon_timezones"
                       name="enable_moon_timezones"
                       value="1"
                       {{ $tzEnabled ? 'checked' : '' }}>
                <label class="custom-control-label" for="enable_moon_timezones">
                    <i class="fas fa-clock"></i>
                    <strong>Split moon value by timezone</strong>
                </label>
                <small class="form-text text-muted">
                    The Moon Planner, Blueprints and Moon Analytics show what each timezone's chunks are worth, per day and per week.
                    A pull belongs to the timezone its chunk arrives in, because that's when someone has to be online to fire the laser.
                    Switched off, those pages still show m³, value and resources, all in one column.
                </small>
            </div>

            @if($errors->has('moon_timezones'))
                <div class="alert alert-danger py-2 small">
                    @foreach($errors->get('moon_timezones') as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <div class="mm-timezone-body" @if (!$tzEnabled) style="opacity: 0.55;" @endif>
                <p class="small text-muted mb-2">
                    Times are <strong>EVE (UTC)</strong>; your local time is shown under each. A timezone can run past midnight,
                    but two can't overlap. Any hour no timezone covers counts as <em>{{ \MiningManager\Services\Moon\TimezoneWindows::OUTSIDE_NAME }}</em>.
                    Defaults: EUTZ 14:00 to 22:00, USTZ 22:00 to 06:00, AUTZ 06:00 to 14:00.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm table-dark mb-2" id="moon-timezones-table">
                        <thead>
                            <tr>
                                <th style="width: 34%;">Name</th>
                                <th>From (EVE)</th>
                                <th>To (EVE)</th>
                                <th style="width: 1%;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tzRows as $i => $row)
                                <tr class="mm-tz-row">
                                    <td>
                                        <input type="text" class="form-control form-control-sm" maxlength="{{ \MiningManager\Services\Moon\TimezoneWindows::MAX_NAME_LENGTH }}"
                                               name="moon_timezones[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="EUTZ">
                                    </td>
                                    <td>
                                        <input type="time" class="form-control form-control-sm mm-tz-time"
                                               name="moon_timezones[{{ $i }}][from]" value="{{ $row['from'] ?? '' }}">
                                        <small class="text-muted mm-tz-local"></small>
                                    </td>
                                    <td>
                                        <input type="time" class="form-control form-control-sm mm-tz-time"
                                               name="moon_timezones[{{ $i }}][to]" value="{{ $row['to'] ?? '' }}">
                                        <small class="text-muted mm-tz-local"></small>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-outline-danger mm-tz-remove" title="Remove this timezone">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap align-items-center">
                    <button type="button" class="btn btn-xs btn-outline-primary mr-2 mb-1" id="mm-tz-add">
                        <i class="fas fa-plus"></i> Add a timezone
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-secondary mr-3 mb-1" id="mm-tz-defaults">
                        <i class="fas fa-undo"></i> Put the defaults back
                    </button>
                    <small class="text-muted mb-1" id="mm-tz-coverage"></small>
                </div>
            </div>
        </div>
    </div>

    {{-- Permissions & Access --}}
    <div class="card bg-dark mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-user-shield"></i>
                {{ trans('mining-manager::settings.permissions_access') }}
            </h5>
        </div>
        <div class="card-body">
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="allow_member_leaderboard" 
                       name="allow_member_leaderboard" 
                       value="1"
                       {{ old('allow_member_leaderboard', $settings->allow_member_leaderboard ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="allow_member_leaderboard">
                    <i class="fas fa-trophy"></i>
                    <strong>{{ trans('mining-manager::settings.allow_member_leaderboard') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.allow_member_leaderboard_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="show_character_names" 
                       name="show_character_names" 
                       value="1"
                       {{ old('show_character_names', $settings->show_character_names ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="show_character_names">
                    <i class="fas fa-id-card"></i>
                    <strong>{{ trans('mining-manager::settings.show_character_names') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.show_character_names_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="allow_export_data" 
                       name="allow_export_data" 
                       value="1"
                       {{ old('allow_export_data', $settings->allow_export_data ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="allow_export_data">
                    <i class="fas fa-download"></i>
                    <strong>{{ trans('mining-manager::settings.allow_export_data') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.allow_export_data_help') }}
                </small>
            </div>
        </div>
    </div>

    {{-- Automation & Processing --}}
    <div class="card bg-dark mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-robot"></i>
                {{ trans('mining-manager::settings.automation_processing') }}
            </h5>
        </div>
        <div class="card-body">
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="auto_process_ledger" 
                       name="auto_process_ledger" 
                       value="1"
                       {{ old('auto_process_ledger', $settings->auto_process_ledger ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="auto_process_ledger">
                    <i class="fas fa-sync"></i>
                    <strong>{{ trans('mining-manager::settings.auto_process_ledger') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.auto_process_ledger_help') }}
                </small>
            </div>

            <div class="info-banner">
                <i class="fas fa-info-circle"></i>
                <strong>{{ trans('mining-manager::settings.ledger_processing_interval') }}:</strong>
                Processing intervals are controlled by scheduled tasks (cron jobs). To change how often ledger data is processed, update the schedule directly in SeAT's Scheduler or your server's crontab.
                See <strong>Help &amp; Documentation &gt; CLI Commands</strong> for details.
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="auto_calculate_taxes" 
                       name="auto_calculate_taxes" 
                       value="1"
                       {{ old('auto_calculate_taxes', $settings->auto_calculate_taxes ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="auto_calculate_taxes">
                    <i class="fas fa-calculator"></i>
                    <strong>{{ trans('mining-manager::settings.auto_calculate_taxes') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.auto_calculate_taxes_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="auto_generate_invoices" 
                       name="auto_generate_invoices" 
                       value="1"
                       {{ old('auto_generate_invoices', $settings->auto_generate_invoices ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="auto_generate_invoices">
                    <i class="fas fa-file-invoice"></i>
                    <strong>{{ trans('mining-manager::settings.auto_generate_invoices') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.auto_generate_invoices_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="verify_wallet_transactions" 
                       name="verify_wallet_transactions" 
                       value="1"
                       {{ old('verify_wallet_transactions', $settings->verify_wallet_transactions ?? true) ? 'checked' : '' }}>
                <label class="custom-control-label" for="verify_wallet_transactions">
                    <i class="fas fa-check-double"></i>
                    <strong>{{ trans('mining-manager::settings.verify_wallet_transactions') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.verify_wallet_transactions_help') }}
                </small>
            </div>

        </div>
    </div>

    {{-- Data Retention --}}
    <div class="card bg-dark mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-database"></i>
                {{ trans('mining-manager::settings.data_retention') }}
            </h5>
        </div>
        <div class="card-body">
            <div class="warning-banner">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>{{ trans('mining-manager::settings.warning') }}:</strong>
                {{ trans('mining-manager::settings.data_retention_warning') }}
            </div>

            <div class="form-group">
                <label for="ledger_retention_days">
                    <i class="fas fa-book"></i>
                    {{ trans('mining-manager::settings.ledger_retention_days') }}
                </label>
                <div class="input-group">
                    <input type="number" 
                           class="form-control @error('ledger_retention_days') is-invalid @enderror" 
                           id="ledger_retention_days" 
                           name="ledger_retention_days" 
                           value="{{ old('ledger_retention_days', $settings->ledger_retention_days ?? 365) }}"
                           min="30" 
                           max="3650">
                    <div class="input-group-append">
                        <span class="input-group-text">{{ trans('mining-manager::settings.days') }}</span>
                    </div>
                    @error('ledger_retention_days')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.ledger_retention_days_help') }}
                </small>
            </div>

            <div class="custom-control custom-switch">
                <input type="checkbox" 
                       class="custom-control-input" 
                       id="auto_cleanup_old_data" 
                       name="auto_cleanup_old_data" 
                       value="1"
                       {{ old('auto_cleanup_old_data', $settings->auto_cleanup_old_data ?? false) ? 'checked' : '' }}>
                <label class="custom-control-label" for="auto_cleanup_old_data">
                    <i class="fas fa-trash-alt"></i>
                    <strong>{{ trans('mining-manager::settings.auto_cleanup_old_data') }}</strong>
                </label>
                <small class="form-text text-muted">
                    {{ trans('mining-manager::settings.auto_cleanup_old_data_help') }}
                </small>
            </div>
        </div>
    </div>

    {{-- Action Buttons --}}
    <div class="action-buttons">
        <div class="row">
            <div class="col-md-6">
                <button type="submit" class="btn btn-success btn-block">
                    <i class="fas fa-save"></i>
                    {{ trans('mining-manager::settings.save_changes') }}
                </button>
            </div>
            <div class="col-md-6">
                <a href="{{ route('mining-manager.settings.index') }}" 
                   class="btn btn-secondary btn-block">
                    <i class="fas fa-undo"></i>
                    {{ trans('mining-manager::settings.reset_form') }}
                </a>
            </div>
        </div>
    </div>

</form>

@push('javascript')
<script>
$(function () {
    const DEFAULTS = @json(\MiningManager\Services\Moon\TimezoneWindows::DEFAULTS);
    const $table = $('#moon-timezones-table tbody');
    // Row names only need to be unique, not in order, so a removed row never
    // has to renumber the others.
    let nextIndex = $table.find('tr').length;

    $('#enable_moon_timezones').on('change', function () {
        $('.mm-timezone-body').css('opacity', this.checked ? '' : '0.55');
    });

    function localHint(value) {
        if (!value) { return ''; }
        const [h, m] = value.split(':').map(Number);
        const d = new Date();
        d.setUTCHours(h, m, 0, 0);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' your time';
    }

    function minutes(value) {
        if (!/^\d{1,2}:\d{2}$/.test(value || '')) { return null; }
        const [h, m] = value.split(':').map(Number);
        return h * 60 + m;
    }

    function refresh() {
        $table.find('.mm-tz-time').each(function () {
            $(this).siblings('.mm-tz-local').text(localHint($(this).val()));
        });

        const covered = new Array(1440).fill(0);
        $table.find('tr').each(function () {
            const from = minutes($(this).find('input[name$="[from]"]').val());
            const to = minutes($(this).find('input[name$="[to]"]').val());
            if (from === null || to === null || from === to) { return; }
            for (let t = from; t !== to; t = (t + 1) % 1440) { covered[t]++; }
        });
        const free = covered.filter(c => c === 0).length;
        const twice = covered.filter(c => c > 1).length;
        $('#mm-tz-coverage')
            .toggleClass('text-muted', twice === 0)
            .toggleClass('text-warning', twice > 0)
            .text(twice > 0
                ? 'Some hours are in two timezones. Saving will say which.'
                : (free === 0
                    ? 'Every hour of the day belongs to a timezone.'
                    : (Math.round(free / 6) / 10) + ' hours a day are in no timezone and count as {{ \MiningManager\Services\Moon\TimezoneWindows::OUTSIDE_NAME }}.'));
    }

    function addRow(row) {
        const i = nextIndex++;
        const $row = $('<tr class="mm-tz-row">');
        $row.append($('<td>').append(
            $('<input type="text" class="form-control form-control-sm" placeholder="EUTZ">')
                .attr('maxlength', {{ \MiningManager\Services\Moon\TimezoneWindows::MAX_NAME_LENGTH }})
                .attr('name', 'moon_timezones[' + i + '][name]').val(row.name || '')
        ));
        ['from', 'to'].forEach(field => {
            $row.append($('<td>').append(
                $('<input type="time" class="form-control form-control-sm mm-tz-time">')
                    .attr('name', 'moon_timezones[' + i + '][' + field + ']').val(row[field] || ''),
                $('<small class="text-muted mm-tz-local">')
            ));
        });
        $row.append($('<td>').append(
            $('<button type="button" class="btn btn-xs btn-outline-danger mm-tz-remove" title="Remove this timezone">')
                .append('<i class="fas fa-times"></i>')
        ));
        $table.append($row);
    }

    $('#mm-tz-add').on('click', function () {
        if ($table.find('tr').length >= {{ \MiningManager\Services\Moon\TimezoneWindows::MAX_WINDOWS }}) { return; }
        addRow({});
        refresh();
    });

    $('#mm-tz-defaults').on('click', function () {
        $table.empty();
        DEFAULTS.forEach(addRow);
        refresh();
    });

    $table.on('click', '.mm-tz-remove', function () {
        $(this).closest('tr').remove();
        refresh();
    });

    $table.on('input change', 'input', refresh);
    refresh();
});
</script>
@endpush
