@extends('layouts.app')

@section('title', ($ui['parent_label'] ?? 'Analytics').' - '.($ui['title'] ?? 'Pick Up Report'))

@push('styles')
  <style>
    :root {
      --pu-brand: #940000;
      --pu-brand-dark: #7a0000;
    }

    .pu-page-title {
      display: flex;
      flex-wrap: wrap;
      align-items: baseline;
      gap: 10px;
      padding: 18px 20px 0;
    }

    .pu-page-title h3 {
      margin: 0;
      font-size: 22px;
      font-weight: 400;
      color: #333;
    }

    .pu-page-title span {
      font-size: 18px;
      color: #888;
      font-weight: 400;
    }

    .pu-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 12px;
      padding: 14px 20px 16px;
      border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }

    .pu-modes {
      display: flex;
      flex-direction: column;
      gap: 8px;
      min-width: 180px;
    }

    .pu-modes label {
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 0;
      font-size: 13px;
      font-weight: 600;
      color: #333;
      cursor: pointer;
    }

    .pu-modes input {
      width: 16px;
      height: 16px;
      margin: 0;
    }

    .pu-field label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      color: #333;
      margin-bottom: 4px;
    }

    .pu-field .form-control {
      min-height: 36px;
      font-size: 13px;
      min-width: 150px;
    }

    .pu-actions {
      margin-left: auto;
      display: flex;
      gap: 10px;
    }

    .btn-pu {
      background: var(--pu-brand) !important;
      border-color: var(--pu-brand) !important;
      color: #fff !important;
      font-size: 13px;
      font-weight: 600;
      padding: 7px 16px;
      min-height: 36px;
    }

    .btn-pu:hover {
      background: var(--pu-brand-dark) !important;
      border-color: var(--pu-brand-dark) !important;
      color: #fff !important;
    }

    .pu-summary {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      padding: 14px 20px 0;
    }

    .pu-summary-card {
      background: #f7f4f1;
      border: 1px solid rgba(26, 18, 16, 0.08);
      border-radius: 4px;
      padding: 10px 14px;
      min-width: 160px;
    }

    .pu-summary-card span {
      display: block;
      font-size: 11px;
      font-weight: 700;
      color: #777;
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .pu-summary-card strong {
      font-size: 18px;
      font-weight: 700;
      color: #333;
    }

    .pu-charts {
      padding: 16px 20px 0;
    }

    .pu-chart-tile {
      margin-bottom: 20px;
      min-height: 340px;
      cursor: zoom-in;
      transition: box-shadow 0.18s ease;
    }

    .pu-chart-tile:hover {
      box-shadow: 0 6px 18px rgba(26, 18, 16, 0.1);
    }

    .pu-chart-title {
      font-size: 15px;
      font-weight: 600;
      margin-bottom: 10px;
      color: #333;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .pu-chart-zoom-hint {
      margin-left: auto;
      font-size: 11px;
      font-weight: 600;
      color: #888;
    }

    .pu-chart-tile:hover .pu-chart-zoom-hint {
      color: var(--pu-brand);
    }

    .pu-legend {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
      margin-bottom: 10px;
      font-size: 12px;
      font-weight: 600;
    }

    .pu-legend-item {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .pu-legend-swatch {
      width: 28px;
      height: 14px;
      border-radius: 2px;
      display: inline-block;
    }

    .pu-chart-canvas {
      position: relative;
      height: 280px;
    }

    .pu-chart-canvas canvas {
      width: 100% !important;
      height: 100% !important;
    }

    .pu-tip {
      position: absolute;
      z-index: 20;
      pointer-events: none;
      min-width: 160px;
      max-width: 280px;
      padding: 8px 10px;
      border-radius: 4px;
      background: rgba(26, 18, 16, 0.92);
      color: #fff;
      font-size: 12px;
      line-height: 1.35;
      transform: translate(-50%, calc(-100% - 12px));
      display: none;
    }

    .pu-tip.is-visible {
      display: block;
    }

    .pu-tip strong {
      display: block;
      margin-bottom: 4px;
    }

    .pu-table-wrap {
      overflow-x: auto;
      padding: 8px 20px 20px;
    }

    .pu-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 980px;
    }

    .pu-table thead th {
      background: #343a40;
      color: #fff;
      font-size: 12px;
      font-weight: 600;
      padding: 10px 12px;
      border: 1px solid #2d3238;
      white-space: nowrap;
      cursor: pointer;
      user-select: none;
    }

    .pu-table thead th .fa {
      margin-left: 4px;
      opacity: 0.7;
      font-size: 11px;
    }

    .pu-table tbody td {
      border: 1px solid #dee2e6;
      padding: 10px 12px;
      font-size: 13px;
      color: #333;
      background: #fff;
    }

    .pu-table tbody tr:nth-child(even) td {
      background: #f8f9fa;
    }

    .pu-hidden {
      display: none !important;
    }

    .pu-chart-zoom {
      position: fixed;
      inset: 0;
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 24px;
      background: rgba(26, 18, 16, 0.55);
    }

    .pu-chart-zoom.is-open {
      display: flex;
    }

    .pu-chart-zoom__panel {
      width: min(960px, 96vw);
      max-height: 92vh;
      overflow: auto;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 18px 48px rgba(0, 0, 0, 0.28);
      padding: 18px 20px 22px;
    }

    .pu-chart-zoom__head {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
    }

    .pu-chart-zoom__title {
      margin: 0;
      font-size: 18px;
      font-weight: 700;
      color: #333;
      flex: 1;
    }

    .pu-chart-zoom__close {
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

    .pu-chart-zoom__close:hover,
    .pu-chart-zoom__close:focus {
      background: var(--pu-brand);
      color: #fff;
    }

    .pu-chart-zoom__legend {
      margin-bottom: 10px;
    }

    .pu-chart-zoom__canvas {
      position: relative;
      height: min(64vh, 560px);
      width: 100%;
      background: #fff;
      border: 1px solid rgba(26, 18, 16, 0.08);
      border-radius: 6px;
      padding: 8px 6px 4px;
    }

    body.pu-chart-zoom-open {
      overflow: hidden;
    }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-chevron-circle-up"></i> {{ $ui['parent_label'] ?? 'Analytics' }}</h1>
      <p>{{ $ui['title'] ?? 'Pick Up Report' }} booking pickup and occupancy forecast</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item">{{ $ui['parent_label'] ?? 'Analytics' }}</li>
      <li class="breadcrumb-item">{{ $ui['title'] ?? 'Pick Up Report' }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="pu-page-title">
          <h3>{{ $ui['parent_label'] ?? 'Analytics' }}</h3>
          <span>{{ $ui['title'] ?? 'Pick Up Report' }}</span>
        </div>

        <form method="GET" action="{{ route('hotel.analytics.pickup-report') }}" id="puFilterForm">
          <div class="pu-toolbar">
            <div class="pu-modes">
              @foreach($ui['modes'] ?? [] as $modeKey => $modeLabel)
                <label>
                  <input type="radio" name="mode" value="{{ $modeKey }}" class="js-pu-mode" {{ ($filters['mode'] ?? 'by_date') === $modeKey ? 'checked' : '' }}>
                  {{ $modeLabel }}
                </label>
              @endforeach
            </div>

            <div class="pu-field js-pu-date-single {{ ($filters['mode'] ?? 'by_date') === 'by_range' ? 'pu-hidden' : '' }}">
              <label for="pickup_date">{{ __('Pickup date') }}</label>
              <input type="date" class="form-control" id="pickup_date" name="pickup_date" value="{{ $filters['pickup_date'] }}">
            </div>

            <div class="pu-field js-pu-date-from {{ ($filters['mode'] ?? 'by_date') === 'by_date' ? 'pu-hidden' : '' }}">
              <label for="pickup_from">{{ __('From') }}</label>
              <input type="date" class="form-control" id="pickup_from" name="pickup_from" value="{{ $filters['pickup_from'] }}">
            </div>

            <div class="pu-field js-pu-date-to {{ ($filters['mode'] ?? 'by_date') === 'by_date' ? 'pu-hidden' : '' }}">
              <label for="pickup_to">{{ __('To') }}</label>
              <input type="date" class="form-control" id="pickup_to" name="pickup_to" value="{{ $filters['pickup_to'] }}">
            </div>

            <div class="pu-field">
              <label for="report_type">{{ __('Report type') }}</label>
              <select class="form-control" id="report_type" name="report_type">
                @foreach($ui['report_types'] ?? [] as $typeKey => $typeLabel)
                  <option value="{{ $typeKey }}" {{ ($filters['report_type'] ?? 'date_wise') === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                @endforeach
              </select>
            </div>

            <div class="pu-actions">
              <button type="submit" class="btn btn-pu">{{ __('Apply') }}</button>
            </div>
          </div>
        </form>

        <div class="pu-summary">
          <div class="pu-summary-card">
            <span>{{ __('Room nights pickup') }}</span>
            <strong>{{ $report['summary']['room_nights_pickup'] ?? 0 }}</strong>
          </div>
          <div class="pu-summary-card">
            <span>{{ __('Total revenue') }}</span>
            <strong>{{ $report['currency'] ?? 'USD' }} {{ $report['summary']['total_revenue'] ?? '0' }}</strong>
          </div>
          <div class="pu-summary-card">
            <span>{{ __('ARR') }}</span>
            <strong>{{ $report['currency'] ?? 'USD' }} {{ $report['summary']['arr'] ?? '0' }}</strong>
          </div>
          <div class="pu-summary-card">
            <span>{{ __('Avg occupancy') }}</span>
            <strong>{{ $report['summary']['avg_occupancy'] ?? 0 }}%</strong>
          </div>
        </div>

        <div class="pu-charts">
          <div class="row">
            <div class="col-lg-6">
              <div class="tile pu-chart-tile">
                <div class="pu-chart-title">{{ __('Pickup room nights') }}</div>
                <div class="pu-legend">
                  <span class="pu-legend-item">
                    <span class="pu-legend-swatch" style="background:#28a745;"></span>
                    {{ __('Pickup') }}
                  </span>
                  <span class="pu-legend-item">
                    <span class="pu-legend-swatch" style="background:#940000;"></span>
                    {{ $report['rolling_label'] ?? __('Rolling avg') }}
                  </span>
                </div>
                <div class="pu-chart-canvas">
                  <canvas id="puPickupChart"></canvas>
                  <div class="pu-tip" id="puPickupTip" aria-hidden="true"></div>
                </div>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="tile pu-chart-tile">
                <div class="pu-chart-title">{{ __('Occupancy forecast') }}</div>
                <div class="pu-legend">
                  <span class="pu-legend-item">
                    <span class="pu-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    {{ __('Occupancy %') }}
                  </span>
                </div>
                <div class="pu-chart-canvas">
                  <canvas id="puOccupancyChart"></canvas>
                  <div class="pu-tip" id="puOccupancyTip" aria-hidden="true"></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="pu-table-wrap">
          <table class="pu-table" id="puReportTable">
            <thead>
              <tr>
                <th data-sort="text">{{ __('Stay Date') }} <i class="fa fa-sort"></i></th>
                <th data-sort="number">{{ __('Total Rooms') }} <i class="fa fa-sort"></i></th>
                <th data-sort="number">{{ __('Rooms Occupied') }} <i class="fa fa-sort"></i></th>
                <th data-sort="percent">{{ __('Occupancy Forecast') }} <i class="fa fa-sort"></i></th>
                <th data-sort="number">{{ __('PickUp') }} <i class="fa fa-sort"></i></th>
                <th data-sort="number">{{ __('Revenue') }} <i class="fa fa-sort"></i></th>
                <th data-sort="number">{{ __('Avg. Revenue') }} <i class="fa fa-sort"></i></th>
                <th data-sort="number">{{ __('Current Base Rate') }} <i class="fa fa-sort"></i></th>
              </tr>
            </thead>
            <tbody>
              @forelse($report['rows'] ?? [] as $row)
                <tr>
                  <td>{{ $row['stay_date_label'] }}</td>
                  <td>{{ $row['total_rooms'] }}</td>
                  <td>{{ $row['rooms_occupied'] }}</td>
                  <td>{{ $row['occupancy_forecast'] }}</td>
                  <td>{{ $row['pickup'] }}</td>
                  <td>{{ $row['revenue'] }}</td>
                  <td>{{ $row['avg_revenue'] }}</td>
                  <td>{{ $row['base_rate'] }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" style="text-align:center;padding:24px;color:#666;">{{ __('No pickup data for the selected filters.') }}</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="pu-chart-zoom" id="puChartZoom" hidden aria-hidden="true">
    <div class="pu-chart-zoom__panel" role="dialog" aria-modal="true" aria-labelledby="puChartZoomTitle">
      <div class="pu-chart-zoom__head">
        <h3 class="pu-chart-zoom__title" id="puChartZoomTitle">{{ __('Chart') }}</h3>
        <button type="button" class="pu-chart-zoom__close" id="puChartZoomClose" aria-label="{{ __('Close') }}">&times;</button>
      </div>
      <div class="pu-chart-zoom__legend pu-legend" id="puChartZoomLegend"></div>
      <div class="pu-chart-zoom__canvas">
        <canvas id="puChartZoomCanvas"></canvas>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('panel-assets/js/plugins/chart.js') }}"></script>
  <script type="application/json" id="pu-report-data">@json($report)</script>
  <script>
    (function () {
      var report = {};
      try {
        report = JSON.parse(document.getElementById('pu-report-data').textContent || '{}');
      } catch (e) {
        report = {};
      }

      var chart = report.chart || {};
      var labels = chart.labels || [];
      var fullLabels = chart.full_labels || labels;
      var rollingLabel = report.rolling_label || 'Rolling avg';
      var currency = report.currency || 'USD';
      var chartSpecs = {};
      var zoomChartInstance = null;

      var form = document.getElementById('puFilterForm');
      var singleBlock = document.querySelector('.js-pu-date-single');
      var fromBlock = document.querySelector('.js-pu-date-from');
      var toBlock = document.querySelector('.js-pu-date-to');

      function toggleMode(mode) {
        var isRange = mode === 'by_range';
        if (singleBlock) singleBlock.classList.toggle('pu-hidden', isRange);
        if (fromBlock) fromBlock.classList.toggle('pu-hidden', !isRange);
        if (toBlock) toBlock.classList.toggle('pu-hidden', !isRange);
      }

      document.querySelectorAll('.js-pu-mode').forEach(function (radio) {
        radio.addEventListener('change', function () {
          toggleMode(radio.value);
        });
      });

      function cloneChartPayload(payload) {
        return JSON.parse(JSON.stringify(payload || {}));
      }

      function maxValue(list, floor) {
        var max = Math.max.apply(null, (list || []).concat([floor || 0]));
        return max <= 0 ? (floor || 1) : max;
      }

      function scaleOptions(yMax, enhanced) {
        return {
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
          datasetFill: false,
          pointDotRadius: enhanced ? 4 : 3
        };
      }

      function lineDataset(label, data, stroke) {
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

      function bindTip(canvas, chartInstance, tipId, builder) {
        var tip = document.getElementById(tipId);
        if (!canvas || !chartInstance || !tip) return;

        function hide() {
          tip.classList.remove('is-visible');
          tip.setAttribute('aria-hidden', 'true');
        }

        canvas.addEventListener('mousemove', function (event) {
          var points = chartInstance.getPointsAtEvent(event);
          if (!points || !points.length || !chartInstance.datasets || !chartInstance.datasets[0]) {
            hide();
            return;
          }
          var index = chartInstance.datasets[0].points.indexOf(points[0]);
          if (index < 0) {
            var x = points[0].x;
            for (var i = 0; i < chartInstance.datasets[0].points.length; i++) {
              if (Math.abs(chartInstance.datasets[0].points[i].x - x) < 0.5) {
                index = i;
                break;
              }
            }
          }
          if (index < 0) {
            hide();
            return;
          }
          tip.innerHTML = builder(index);
          var wrap = canvas.parentElement;
          if (!wrap) return;
          var rect = wrap.getBoundingClientRect();
          tip.style.left = Math.max(70, Math.min(rect.width - 70, event.clientX - rect.left)) + 'px';
          tip.style.top = Math.max(24, event.clientY - rect.top) + 'px';
          tip.classList.add('is-visible');
          tip.setAttribute('aria-hidden', 'false');
        });

        canvas.addEventListener('mouseleave', hide);
      }

      function renderLine(canvasId, tipId, datasets, yMax, tipBuilder) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return;
        var data = { labels: labels, datasets: datasets };
        var options = scaleOptions(yMax, false);
        options.showTooltips = false;
        chartSpecs[canvasId] = { type: 'Line', data: data, yMax: yMax, meta: { full_labels: fullLabels } };
        var instance = new Chart(canvas.getContext('2d')).Line(cloneChartPayload(data), options);
        bindTip(canvas, instance, tipId, tipBuilder);
      }

      renderLine(
        'puPickupChart',
        'puPickupTip',
        [
          lineDataset('Pickup', chart.pickup || [], '#28a745'),
          lineDataset(rollingLabel, chart.pickup_rolling || [], '#940000')
        ],
        maxValue((chart.pickup || []).concat(chart.pickup_rolling || []), 1),
        function (index) {
          return '<strong>' + (fullLabels[index] || labels[index] || '') + '</strong>'
            + 'Pickup: ' + ((chart.pickup || [])[index] || 0) + ' room nights<br>'
            + rollingLabel + ': ' + ((chart.pickup_rolling || [])[index] || 0) + '<br>'
            + 'Revenue: ' + currency + ' ' + ((chart.revenue || [])[index] || 0);
        }
      );

      renderLine(
        'puOccupancyChart',
        'puOccupancyTip',
        [lineDataset('Occupancy %', chart.occupancy || [], 'rgba(151,187,205,1)')],
        Math.max(100, maxValue(chart.occupancy || [], 100)),
        function (index) {
          return '<strong>' + (fullLabels[index] || labels[index] || '') + '</strong>'
            + 'Occupancy: ' + ((chart.occupancy || [])[index] || 0) + '%';
        }
      );

      var zoomRoot = document.getElementById('puChartZoom');
      var zoomTitle = document.getElementById('puChartZoomTitle');
      var zoomLegend = document.getElementById('puChartZoomLegend');
      var zoomClose = document.getElementById('puChartZoomClose');
      var zoomHintText = @json(__('Click to enlarge'));

      function resetZoomCanvas() {
        if (zoomChartInstance && typeof zoomChartInstance.destroy === 'function') {
          try { zoomChartInstance.destroy(); } catch (e) {}
          zoomChartInstance = null;
        }
        var wrap = document.querySelector('.pu-chart-zoom__canvas');
        if (!wrap) return null;
        wrap.innerHTML = '<canvas id="puChartZoomCanvas"></canvas>';
        return document.getElementById('puChartZoomCanvas');
      }

      function closeChartZoom() {
        if (!zoomRoot) return;
        zoomRoot.classList.remove('is-open');
        zoomRoot.hidden = true;
        zoomRoot.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pu-chart-zoom-open');
        resetZoomCanvas();
      }

      function openChartZoom(tile) {
        if (!zoomRoot || !tile || typeof Chart === 'undefined') return;
        var sourceCanvas = tile.querySelector('.pu-chart-canvas canvas');
        if (!sourceCanvas || !sourceCanvas.id) return;
        var spec = chartSpecs[sourceCanvas.id];
        if (!spec) return;

        var titleEl = tile.querySelector('.pu-chart-title');
        var titleText = '';
        if (titleEl) {
          var clone = titleEl.cloneNode(true);
          clone.querySelectorAll('.pu-chart-zoom-hint').forEach(function (node) { node.remove(); });
          titleText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
        }
        if (zoomTitle) zoomTitle.textContent = titleText || @json(__('Chart'));
        if (zoomLegend) {
          var legend = tile.querySelector('.pu-legend');
          zoomLegend.innerHTML = legend ? legend.innerHTML : '';
          zoomLegend.style.display = legend ? '' : 'none';
        }

        zoomRoot.hidden = false;
        zoomRoot.classList.add('is-open');
        zoomRoot.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pu-chart-zoom-open');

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
          if (spec.meta && spec.meta.full_labels && spec.meta.full_labels.length) {
            data.labels = spec.meta.full_labels.slice();
          }
          zoomChartInstance = new Chart(canvas.getContext('2d')).Line(data, scaleOptions(spec.yMax || 1, true));
          if (zoomClose) zoomClose.focus();
        });
      }

      document.querySelectorAll('.pu-chart-tile').forEach(function (tile) {
        tile.setAttribute('role', 'button');
        tile.setAttribute('tabindex', '0');
        tile.setAttribute('aria-label', zoomHintText);
        var title = tile.querySelector('.pu-chart-title');
        if (title && !title.querySelector('.pu-chart-zoom-hint')) {
          var hint = document.createElement('span');
          hint.className = 'pu-chart-zoom-hint';
          hint.textContent = zoomHintText;
          title.appendChild(hint);
        }
        tile.addEventListener('click', function () { openChartZoom(tile); });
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
        if (event.key === 'Escape') closeChartZoom();
      });

      var table = document.getElementById('puReportTable');
      if (!table) return;

      function cellValue(row, index, type) {
        var text = row.cells[index].textContent.trim();
        if (type === 'number') return parseFloat(text.replace(/,/g, '')) || 0;
        if (type === 'percent') return parseFloat(text.replace('%', '')) || 0;
        return text.toLowerCase();
      }

      table.querySelectorAll('thead th[data-sort]').forEach(function (th, index) {
        th.addEventListener('click', function () {
          var type = th.getAttribute('data-sort') || 'text';
          var tbody = table.querySelector('tbody');
          var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (row) {
            return row.cells.length > 1;
          });
          var asc = th.getAttribute('data-order') !== 'asc';
          rows.sort(function (a, b) {
            var av = cellValue(a, index, type);
            var bv = cellValue(b, index, type);
            if (av < bv) return asc ? -1 : 1;
            if (av > bv) return asc ? 1 : -1;
            return 0;
          });
          table.querySelectorAll('thead th[data-sort]').forEach(function (header) {
            header.removeAttribute('data-order');
          });
          th.setAttribute('data-order', asc ? 'asc' : 'desc');
          rows.forEach(function (row) { tbody.appendChild(row); });
        });
      });
    })();
  </script>
@endpush
