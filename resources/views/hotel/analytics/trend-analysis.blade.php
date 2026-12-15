@extends('layouts.app')

@section('title', ($ui['parent_label'] ?? 'Analytics').' - '.($ui['title'] ?? 'Trend Analysis'))

@push('styles')
  <style>
    :root {
      --ta-brand: #940000;
      --ta-brand-dark: #7a0000;
    }

    .ta-page-title {
      display: flex;
      flex-wrap: wrap;
      align-items: baseline;
      gap: 10px;
      padding: 18px 20px 0;
    }

    .ta-page-title h3 {
      margin: 0;
      font-size: 22px;
      font-weight: 400;
      color: #333;
    }

    .ta-page-title span {
      font-size: 18px;
      color: #888;
      font-weight: 400;
    }

    .ta-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 12px;
      padding: 14px 20px 16px;
      border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }

    .ta-view-toggle .btn {
      font-size: 13px;
      font-weight: 600;
      padding: 7px 14px;
    }

    .ta-view-toggle .btn.is-active {
      background: var(--ta-brand) !important;
      border-color: var(--ta-brand) !important;
      color: #fff !important;
    }

    .ta-view-toggle .btn:not(.is-active) {
      background: #5b9bd5 !important;
      border-color: #5b9bd5 !important;
      color: #fff !important;
    }

    .ta-field label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      color: #333;
      margin-bottom: 4px;
    }

    .ta-field .form-control {
      min-height: 36px;
      font-size: 13px;
    }

    .ta-actions {
      margin-left: auto;
      display: flex;
      gap: 10px;
    }

    .btn-ta {
      background: var(--ta-brand) !important;
      border-color: var(--ta-brand) !important;
      color: #fff !important;
      font-size: 13px;
      font-weight: 600;
      padding: 7px 16px;
      min-height: 36px;
    }

    .btn-ta:hover {
      background: var(--ta-brand-dark) !important;
      border-color: var(--ta-brand-dark) !important;
      color: #fff !important;
    }

    .ta-chart-tile {
      margin-bottom: 20px;
      min-height: 340px;
      cursor: zoom-in;
      transition: box-shadow 0.18s ease, transform 0.18s ease;
    }

    .ta-chart-tile.ta-cancel-wide {
      min-height: 420px;
    }

    .ta-chart-tile.ta-cancel-wide .ta-chart-canvas {
      height: 320px;
    }

    .ta-cancel-tip {
      position: absolute;
      z-index: 20;
      pointer-events: none;
      min-width: 160px;
      max-width: 260px;
      padding: 8px 10px;
      border-radius: 4px;
      background: rgba(26, 18, 16, 0.92);
      color: #fff;
      font-size: 12px;
      line-height: 1.35;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
      transform: translate(-50%, calc(-100% - 12px));
      display: none;
    }

    .ta-cancel-tip.is-visible {
      display: block;
    }

    .ta-cancel-tip strong {
      display: block;
      margin-bottom: 4px;
      font-size: 12px;
    }

    .ta-chart-canvas.ta-cancel-canvas-wrap {
      position: relative;
    }

    .ta-chart-tile:hover {
      box-shadow: 0 6px 18px rgba(26, 18, 16, 0.1);
    }

    .ta-chart-title {
      font-size: 15px;
      font-weight: 600;
      margin-bottom: 10px;
      color: #333;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .ta-chart-zoom-hint {
      margin-left: auto;
      font-size: 11px;
      font-weight: 600;
      color: #888;
      white-space: nowrap;
    }

    .ta-chart-tile:hover .ta-chart-zoom-hint {
      color: var(--ta-brand, #940000);
    }

    .ta-chart-zoom {
      position: fixed;
      inset: 0;
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 24px;
      background: rgba(26, 18, 16, 0.55);
    }

    .ta-chart-zoom.is-open {
      display: flex;
    }

    .ta-chart-zoom__panel {
      width: min(960px, 96vw);
      max-height: 92vh;
      overflow: auto;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 18px 48px rgba(0, 0, 0, 0.28);
      padding: 18px 20px 22px;
    }

    .ta-chart-zoom__head {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
    }

    .ta-chart-zoom__title {
      margin: 0;
      font-size: 18px;
      font-weight: 700;
      color: #333;
      flex: 1;
    }

    .ta-chart-zoom__close {
      border: 0;
      background: #f3efeb;
      color: #333;
      width: 34px;
      height: 34px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 18px;
      line-height: 1;
    }

    .ta-chart-zoom__close:hover,
    .ta-chart-zoom__close:focus {
      background: var(--ta-brand, #940000);
      color: #fff;
    }

    .ta-chart-zoom__legend {
      margin-bottom: 10px;
    }

    .ta-chart-zoom__canvas {
      position: relative;
      height: min(64vh, 560px);
      width: 100%;
      background: #fff;
      border: 1px solid rgba(26, 18, 16, 0.08);
      border-radius: 6px;
      padding: 8px 6px 4px;
    }

    .ta-chart-zoom__canvas canvas {
      width: 100% !important;
      height: 100% !important;
      display: block;
    }

    body.ta-chart-zoom-open {
      overflow: hidden;
    }

    .ta-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 600;
      padding: 2px 8px;
      border-radius: 3px;
      background: #28a745;
      color: #fff;
    }

    .ta-legend {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin-bottom: 8px;
      font-size: 12px;
      font-weight: 600;
    }

    .ta-legend-item {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .ta-legend-swatch {
      width: 24px;
      height: 12px;
      border-radius: 2px;
      display: inline-block;
    }

    .ta-chart-canvas {
      position: relative;
      height: 250px;
    }

    .ta-chart-canvas canvas {
      width: 100% !important;
      height: 100% !important;
    }

    @media (max-width: 767.98px) {
      .ta-chart-zoom {
        padding: 12px;
      }

      .ta-chart-zoom__canvas {
        height: min(56vh, 420px);
      }

      .ta-chart-zoom-hint {
        display: none;
      }
    }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-bar-chart"></i> {{ $ui['parent_label'] ?? 'Analytics' }}</h1>
      <p>{{ $ui['title'] ?? 'Trend Analysis' }} booking patterns and trends</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item">{{ $ui['parent_label'] ?? 'Analytics' }}</li>
      <li class="breadcrumb-item">{{ $ui['title'] ?? 'Trend Analysis' }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="ta-page-title">
          <h3>{{ $ui['parent_label'] ?? 'Analytics' }}</h3>
          <span>{{ $ui['title'] ?? 'Trend Analysis' }}</span>
        </div>

        <form method="GET" action="{{ route('hotel.analytics.trend-analysis') }}" id="taFilterForm">
          <input type="hidden" name="view" id="taViewInput" value="{{ $filters['view'] }}">

          <div class="ta-toolbar">
            <div class="ta-view-toggle btn-group" role="group">
              @foreach($ui['views'] ?? [] as $viewKey => $viewLabel)
                <button type="button"
                  class="btn btn-sm js-ta-view {{ $filters['view'] === $viewKey ? 'is-active' : '' }}"
                  data-view="{{ $viewKey }}">{{ $viewLabel }}</button>
              @endforeach
            </div>

            <div class="ta-field">
              <label for="from_date">{{ __('From:') }}</label>
              <input type="date" class="form-control" id="from_date" name="from_date" value="{{ $filters['from_date'] }}">
            </div>

            <div class="ta-field">
              <label for="to_date">{{ __('To:') }}</label>
              <input type="date" class="form-control" id="to_date" name="to_date" value="{{ $filters['to_date'] }}">
            </div>

            <div class="ta-field">
              <label for="filter_by">{{ __('Filter:') }}</label>
              <select class="form-control" id="filter_by" name="filter_by">
                @foreach($ui['filter_options'] ?? [] as $key => $label)
                  <option value="{{ $key }}" {{ $filters['filter_by'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div class="ta-actions">
              <button type="submit" class="btn btn-ta">{{ __('Apply') }}</button>
            </div>
          </div>
        </form>

        <div class="tile-body">
          <div class="row">
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Lead time') }} <span class="ta-badge">{{ __('Short') }}</span></div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    %age of bookings
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taLeadTimeChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Length of Stay') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    %age of bookings
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taLengthOfStayChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Occupancy by day of week') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:#97BBCD;"></span>
                    Occupancy %
                  </span>
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,0.55);"></span>
                    Bookings
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taDowChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Last minute bookings') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    % of bookings within 24h (hours before check-in)
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taLastMinuteChart"></canvas></div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-4 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Bookings by guest count') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    %age of bookings
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taOccupancyGuestsChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-4 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Bookings by room type') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    %age of bookings
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taRoomTypeChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-4 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Rates') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    %age of bookings
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taRatesChart"></canvas></div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-12">
              <div class="tile ta-chart-tile ta-cancel-wide" id="taCancellationTile">
                <div class="ta-chart-title">
                  {{ __('Cancellation Percentages') }}
                  <span class="ta-badge" id="taCancelSummaryBadge"></span>
                </div>
                <div class="ta-legend" id="taCancelLegend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    {{ __('Cancel %') }}
                  </span>
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:#940000;"></span>
                    <span id="taCancelRollingLegend">{{ __('Rolling avg') }}</span>
                  </span>
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(253,180,92,0.85);"></span>
                    {{ __('Booking volume') }}
                  </span>
                </div>
                <div class="ta-chart-canvas ta-cancel-canvas-wrap">
                  <canvas id="taCancellationChart"></canvas>
                  <div class="ta-cancel-tip" id="taCancelTooltip" aria-hidden="true"></div>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Historical Trends') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:#940000;"></span>
                    closing occupancy %
                  </span>
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:#28a745;"></span>
                    inventory sold %
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taHistoricalChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Future Trends') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:#9b59b6;"></span>
                    future occupancy %
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taFutureChart"></canvas></div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Meal Plan (overall)') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    % of Meal Plan
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taMealPlanChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Meal Plan (OTA-wise)') }}</div>
                <div class="ta-chart-canvas"><canvas id="taMealPlanOtaChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Payment Mode (overall)') }}</div>
                <div class="ta-legend">
                  <span class="ta-legend-item">
                    <span class="ta-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    % of Payment
                  </span>
                </div>
                <div class="ta-chart-canvas"><canvas id="taPaymentChart"></canvas></div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="tile ta-chart-tile">
                <div class="ta-chart-title">{{ __('Payment Mode (OTA-wise)') }}</div>
                <div class="ta-chart-canvas"><canvas id="taPaymentOtaChart"></canvas></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="ta-chart-zoom" id="taChartZoom" hidden aria-hidden="true">
    <div class="ta-chart-zoom__panel" role="dialog" aria-modal="true" aria-labelledby="taChartZoomTitle">
      <div class="ta-chart-zoom__head">
        <h3 class="ta-chart-zoom__title" id="taChartZoomTitle">{{ __('Chart') }}</h3>
        <button type="button" class="ta-chart-zoom__close" id="taChartZoomClose" aria-label="{{ __('Close') }}">&times;</button>
      </div>
      <div class="ta-chart-zoom__legend" id="taChartZoomLegend"></div>
      <div class="ta-chart-zoom__canvas">
        <canvas id="taChartZoomCanvas"></canvas>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('panel-assets/js/plugins/chart.js') }}"></script>
  <script type="application/json" id="ta-report-data">@json($report)</script>
  <script>
    (function () {
      var report = {};
      try {
        report = JSON.parse(document.getElementById('ta-report-data').textContent || '{}');
      } catch (e) {
        report = {};
      }

      var palette = [
        'rgba(151,187,205,1)',
        '#97BBCD',
        '#940000',
        '#28a745',
        '#FDB45C',
        '#9b59b6',
        '#46BFBD',
        '#949FB1'
      ];

      function barDataset(label, data, color, index) {
        var fill = color || palette[index % palette.length];
        return {
          label: label,
          fillColor: fill,
          strokeColor: fill,
          highlightFill: fill,
          highlightStroke: fill,
          data: data || []
        };
      }

      function lineDataset(label, data, color, index) {
        var stroke = color || palette[index % palette.length];
        return {
          label: label,
          fillColor: 'rgba(0,0,0,0)',
          strokeColor: stroke,
          pointColor: stroke,
          pointStrokeColor: '#fff',
          pointHighlightFill: '#fff',
          pointHighlightStroke: stroke,
          data: data || []
        };
      }

      function maxValue(list, floor) {
        var max = Math.max.apply(null, (list || []).concat([floor || 0]));
        return max <= 0 ? (floor || 1) : max;
      }

      // Keep chart specs so enlarge can re-render crisply (not upscale a tiny bitmap)
      var chartSpecs = {};
      var zoomChartInstance = null;

      function scaleOptions(yMax, enhanced) {
        var options = {
          responsive: true,
          maintainAspectRatio: false,
          animation: true,
          animationSteps: enhanced ? 45 : 30,
          scaleOverride: true,
          scaleSteps: 10,
          scaleStepWidth: yMax / 10,
          scaleStartValue: 0,
          scaleFontSize: enhanced ? 13 : 11,
          scaleFontColor: '#555',
          scaleLineColor: 'rgba(26,18,16,0.12)',
          scaleGridLineColor: 'rgba(26,18,16,0.06)',
          tooltipFillColor: 'rgba(26,18,16,0.9)',
          tooltipFontSize: enhanced ? 13 : 12,
          tooltipTitleFontSize: enhanced ? 13 : 12,
          tooltipCornerRadius: 4,
          tooltipCaretSize: 6
        };

        if (enhanced) {
          options.bezierCurveTension = 0.25;
          options.pointDotRadius = 4;
          options.pointDotStrokeWidth = 2;
          options.datasetStrokeWidth = 3;
          options.barValueSpacing = 10;
          options.barDatasetSpacing = 4;
        }

        return options;
      }

      function cloneChartPayload(payload) {
        return JSON.parse(JSON.stringify(payload || {}));
      }

      function renderBar(canvasId, labels, datasets, yMax) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return;
        var data = {
          labels: labels || [],
          datasets: datasets || []
        };
        var options = scaleOptions(yMax, false);
        chartSpecs[canvasId] = { type: 'Bar', data: data, yMax: yMax };
        new Chart(canvas.getContext('2d')).Bar(cloneChartPayload(data), options);
      }

      function renderLine(canvasId, labels, datasets, yMax) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return;
        var data = {
          labels: labels || [],
          datasets: datasets || []
        };
        var options = scaleOptions(yMax, false);
        chartSpecs[canvasId] = { type: 'Line', data: data, yMax: yMax };
        new Chart(canvas.getContext('2d')).Line(cloneChartPayload(data), options);
      }

      function singlePercentBar(canvasId, block) {
        renderBar(canvasId, block.labels || [], [
          barDataset('%age of bookings', block.values || [], 'rgba(151,187,205,1)', 0)
        ], 100);
      }

      singlePercentBar('taLeadTimeChart', report.lead_time || {});
      singlePercentBar('taLengthOfStayChart', report.length_of_stay || {});
      singlePercentBar('taLastMinuteChart', report.last_minute || {});
      singlePercentBar('taOccupancyGuestsChart', report.occupancy_guests || {});
      singlePercentBar('taRoomTypeChart', report.room_types || {});
      singlePercentBar('taRatesChart', report.rates || {});
      singlePercentBar('taMealPlanChart', report.meal_plan || {});
      singlePercentBar('taPaymentChart', report.payment_mode || {});

      var dow = report.dow_occupancy || {};
      var dowMax = Math.max(100, maxValue(dow.bookings || [], 1));
      renderBar('taDowChart', dow.labels || [], [
        barDataset('Occupancy %', dow.occupancy || [], '#97BBCD', 0),
        barDataset('Bookings', dow.bookings || [], 'rgba(151,187,205,0.55)', 1)
      ], dowMax);

      (function renderCancellationChart() {
        var cancel = report.cancellations || {};
        var canvas = document.getElementById('taCancellationChart');
        var tip = document.getElementById('taCancelTooltip');
        var badge = document.getElementById('taCancelSummaryBadge');
        var rollingLegend = document.getElementById('taCancelRollingLegend');
        if (!canvas || typeof Chart === 'undefined') return;

        var rollingLabel = cancel.rolling_label || 'Rolling avg';
        if (rollingLegend) rollingLegend.textContent = rollingLabel;

        if (badge) {
          var summaryCancelled = cancel.summary_cancelled || 0;
          var summaryTotal = cancel.summary_total || 0;
          var summaryPct = summaryTotal > 0
            ? Math.round((summaryCancelled / summaryTotal) * 1000) / 10
            : 0;
          badge.textContent = summaryCancelled + ' / ' + summaryTotal + ' · ' + summaryPct + '%';
        }

        var labels = cancel.labels || [];
        var data = {
          labels: labels,
          datasets: [
            lineDataset('Cancel %', cancel.values || [], 'rgba(151,187,205,1)', 0),
            lineDataset(rollingLabel, cancel.rolling || [], '#940000', 1),
            lineDataset('Booking volume', cancel.volume || [], 'rgba(253,180,92,0.95)', 2)
          ]
        };

        var options = scaleOptions(100, false);
        options.showTooltips = false;
        options.datasetFill = false;
        options.pointDotRadius = (cancel.view === 'daily' && labels.length > 40) ? 2 : 3;

        chartSpecs.taCancellationChart = {
          type: 'Line',
          data: data,
          yMax: 100,
          cancelMeta: {
            full_labels: cancel.full_labels || [],
            values: cancel.values || [],
            rolling: cancel.rolling || [],
            rolling_label: rollingLabel,
            volume: cancel.volume || [],
            totals: cancel.totals || [],
            cancelled: cancel.cancelled || []
          }
        };

        var chart = new Chart(canvas.getContext('2d')).Line(cloneChartPayload(data), options);

        function hideCancelTip() {
          if (!tip) return;
          tip.classList.remove('is-visible');
          tip.setAttribute('aria-hidden', 'true');
        }

        function showCancelTip(index, clientX, clientY) {
          if (!tip || index < 0) return;
          var meta = chartSpecs.taCancellationChart.cancelMeta || {};
          var fullLabel = (meta.full_labels || [])[index] || (labels[index] || '');
          var pct = (meta.values || [])[index];
          var roll = (meta.rolling || [])[index];
          var tot = (meta.totals || [])[index] || 0;
          var can = (meta.cancelled || [])[index] || 0;
          var vol = (meta.volume || [])[index];
          var lowSample = tot > 0 && tot < 3;

          tip.innerHTML = '<strong>' + fullLabel + '</strong>'
            + 'Cancel %: ' + (pct == null ? '—' : pct) + '%'
            + (lowSample ? ' <em>(low sample)</em>' : '') + '<br>'
            + (can + ' of ' + tot + ' bookings cancelled') + '<br>'
            + (meta.rolling_label || 'Avg') + ': ' + (roll == null ? '—' : roll) + '%<br>'
            + 'Volume: ' + (vol == null ? '—' : vol) + '% of peak';

          var wrap = canvas.parentElement;
          if (!wrap) return;
          var rect = wrap.getBoundingClientRect();
          var left = clientX - rect.left;
          var top = clientY - rect.top;
          tip.style.left = Math.max(70, Math.min(rect.width - 70, left)) + 'px';
          tip.style.top = Math.max(24, top) + 'px';
          tip.classList.add('is-visible');
          tip.setAttribute('aria-hidden', 'false');
        }

        canvas.addEventListener('mousemove', function (event) {
          var points = chart.getPointsAtEvent(event);
          if (!points || !points.length || !chart.datasets || !chart.datasets[0]) {
            hideCancelTip();
            return;
          }
          var index = chart.datasets[0].points.indexOf(points[0]);
          if (index < 0) {
            // Point may belong to another dataset; match by x
            var x = points[0].x;
            index = -1;
            for (var i = 0; i < chart.datasets[0].points.length; i++) {
              if (Math.abs(chart.datasets[0].points[i].x - x) < 0.5) {
                index = i;
                break;
              }
            }
          }
          if (index < 0) {
            hideCancelTip();
            return;
          }
          showCancelTip(index, event.clientX, event.clientY);
        });

        canvas.addEventListener('mouseleave', hideCancelTip);
      })();

      function renderOtaBar(canvasId, block) {
        var datasets = (block.datasets || []).map(function (row, index) {
          return barDataset(row.name, row.data, palette[index + 1], index + 1);
        });

        if (!datasets.length) {
          datasets = [barDataset('—', (block.labels || []).map(function () { return 0; }), 'rgba(151,187,205,1)', 0)];
        }

        renderBar(canvasId, block.labels || ['—'], datasets, 100);
      }

      renderOtaBar('taMealPlanOtaChart', report.meal_plan_ota || {});
      renderOtaBar('taPaymentOtaChart', report.payment_mode_ota || {});

      var historical = report.historical || {};
      renderLine('taHistoricalChart', historical.labels || [], [
        lineDataset('closing occupancy %', historical.closing_occupancy || [], '#940000', 0),
        lineDataset('inventory sold %', historical.inventory_sold || [], '#28a745', 1)
      ], 100);

      var future = report.future || {};
      renderLine('taFutureChart', future.labels || [], [
        lineDataset('future occupancy %', future.future_occupancy || [], '#9b59b6', 0)
      ], 100);

      var form = document.getElementById('taFilterForm');
      var viewInput = document.getElementById('taViewInput');

      document.querySelectorAll('.js-ta-view').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!viewInput || !form) return;
          viewInput.value = btn.getAttribute('data-view') || 'monthly';
          form.submit();
        });
      });

      // Click a chart tile to enlarge it on this page
      var zoomRoot = document.getElementById('taChartZoom');
      var zoomTitle = document.getElementById('taChartZoomTitle');
      var zoomLegend = document.getElementById('taChartZoomLegend');
      var zoomCanvas = document.getElementById('taChartZoomCanvas');
      var zoomClose = document.getElementById('taChartZoomClose');
      var zoomHintText = @json(__('Click to enlarge'));

      function resetZoomCanvas() {
        if (zoomChartInstance && typeof zoomChartInstance.destroy === 'function') {
          try { zoomChartInstance.destroy(); } catch (e) {}
          zoomChartInstance = null;
        }
        var wrap = document.querySelector('.ta-chart-zoom__canvas');
        if (!wrap) return null;
        wrap.innerHTML = '<canvas id="taChartZoomCanvas"></canvas>';
        zoomCanvas = document.getElementById('taChartZoomCanvas');
        return zoomCanvas;
      }

      function closeChartZoom() {
        if (!zoomRoot) return;
        zoomRoot.classList.remove('is-open');
        zoomRoot.hidden = true;
        zoomRoot.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('ta-chart-zoom-open');
        resetZoomCanvas();
      }

      function openChartZoom(tile) {
        if (!zoomRoot || !tile || typeof Chart === 'undefined') return;
        var sourceCanvas = tile.querySelector('.ta-chart-canvas canvas');
        if (!sourceCanvas || !sourceCanvas.id) return;
        var spec = chartSpecs[sourceCanvas.id];
        if (!spec) return;

        var titleEl = tile.querySelector('.ta-chart-title');
        var titleText = '';
        if (titleEl) {
          var clone = titleEl.cloneNode(true);
          clone.querySelectorAll('.ta-chart-zoom-hint').forEach(function (node) { node.remove(); });
          titleText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
        }
        if (zoomTitle) zoomTitle.textContent = titleText || @json(__('Chart'));

        if (zoomLegend) {
          var legend = tile.querySelector('.ta-legend');
          zoomLegend.innerHTML = legend ? legend.innerHTML : '';
          zoomLegend.style.display = legend ? '' : 'none';
          if (legend) zoomLegend.className = 'ta-legend ta-chart-zoom__legend';
        }

        // Show first so Chart.js can measure a real large box, then re-render at retina quality
        zoomRoot.hidden = false;
        zoomRoot.classList.add('is-open');
        zoomRoot.setAttribute('aria-hidden', 'false');
        document.body.classList.add('ta-chart-zoom-open');

        window.requestAnimationFrame(function () {
          var canvas = resetZoomCanvas();
          if (!canvas) return;
          var wrap = canvas.parentElement;
          var width = Math.max(640, Math.floor((wrap && wrap.clientWidth) || 860));
          var height = Math.max(380, Math.floor((wrap && wrap.clientHeight) || 520));
          canvas.style.width = width + 'px';
          canvas.style.height = height + 'px';
          canvas.width = width;
          canvas.height = height;

          var data = cloneChartPayload(spec.data);
          if (spec.cancelMeta && spec.cancelMeta.full_labels && spec.cancelMeta.full_labels.length) {
            data.labels = spec.cancelMeta.full_labels.slice();
          }
          var options = scaleOptions(spec.yMax || 1, true);
          if (spec.cancelMeta) {
            options.multiTooltipTemplate = '<%= datasetLabel %>: <%= value %>';
          }
          var chart = new Chart(canvas.getContext('2d'));
          zoomChartInstance = spec.type === 'Line'
            ? chart.Line(data, options)
            : chart.Bar(data, options);

          if (zoomClose) zoomClose.focus();
        });
      }

      document.querySelectorAll('.ta-chart-tile').forEach(function (tile) {
        tile.classList.add('js-ta-zoom-chart');
        tile.setAttribute('role', 'button');
        tile.setAttribute('tabindex', '0');
        tile.setAttribute('aria-label', zoomHintText);

        var title = tile.querySelector('.ta-chart-title');
        if (title && !title.querySelector('.ta-chart-zoom-hint')) {
          var hint = document.createElement('span');
          hint.className = 'ta-chart-zoom-hint';
          hint.textContent = zoomHintText;
          title.appendChild(hint);
        }

        tile.addEventListener('click', function () {
          openChartZoom(tile);
        });

        tile.addEventListener('keydown', function (event) {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openChartZoom(tile);
          }
        });
      });

      if (zoomClose) {
        zoomClose.addEventListener('click', function (event) {
          event.stopPropagation();
          closeChartZoom();
        });
      }

      if (zoomRoot) {
        zoomRoot.addEventListener('click', function (event) {
          if (event.target === zoomRoot) closeChartZoom();
        });
      }

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && zoomRoot && zoomRoot.classList.contains('is-open')) {
          closeChartZoom();
        }
      });
    })();
  </script>
@endpush
