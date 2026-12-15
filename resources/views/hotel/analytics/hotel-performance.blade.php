@extends('layouts.app')

@section('title', ($ui['parent_label'] ?? 'Analytics').' - '.($ui['title'] ?? 'Hotel Performance'))

@push('styles')
  <style>
    :root {
      --an-brand: #940000;
      --an-brand-dark: #7a0000;
    }

    .an-page-title {
      display: flex;
      flex-wrap: wrap;
      align-items: baseline;
      gap: 10px;
      padding: 18px 20px 0;
    }

    .an-page-title h3 {
      margin: 0;
      font-size: 22px;
      font-weight: 400;
      color: #333;
    }

    .an-page-title span {
      font-size: 18px;
      color: #888;
      font-weight: 400;
    }

    .an-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 12px;
      padding: 14px 20px 16px;
      border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }

    .an-view-toggle .btn {
      font-size: 13px;
      font-weight: 600;
      padding: 7px 14px;
    }

    .an-view-toggle .btn.is-active {
      background: var(--an-brand) !important;
      border-color: var(--an-brand) !important;
      color: #fff !important;
    }

    .an-view-toggle .btn:not(.is-active) {
      background: #5b9bd5 !important;
      border-color: #5b9bd5 !important;
      color: #fff !important;
    }

    .an-field label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      color: #333;
      margin-bottom: 4px;
    }

    .an-field .form-control {
      min-height: 36px;
      font-size: 13px;
    }

    .an-actions {
      margin-left: auto;
      display: flex;
      gap: 10px;
    }

    .btn-an {
      background: var(--an-brand) !important;
      border-color: var(--an-brand) !important;
      color: #fff !important;
      font-size: 13px;
      font-weight: 600;
      padding: 7px 16px;
      min-height: 36px;
    }

    .btn-an:hover {
      background: var(--an-brand-dark) !important;
      border-color: var(--an-brand-dark) !important;
      color: #fff !important;
    }

    .an-section-title {
      font-size: 18px;
      font-weight: 400;
      color: #666;
      margin: 18px 0 12px;
      padding: 0 4px;
    }

    .an-chart-tile {
      margin-bottom: 20px;
      min-height: 320px;
      cursor: zoom-in;
      transition: box-shadow 0.18s ease, transform 0.18s ease;
    }

    .an-chart-tile:hover {
      box-shadow: 0 6px 18px rgba(26, 18, 16, 0.1);
    }

    .an-chart-tile.an-wide {
      min-height: 420px;
    }

    .an-chart-tile.an-wide .an-chart-canvas {
      height: 320px;
    }

    .an-chart-title {
      font-size: 15px;
      font-weight: 600;
      margin-bottom: 10px;
      color: #333;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .an-chart-zoom-hint {
      margin-left: auto;
      font-size: 11px;
      font-weight: 600;
      color: #888;
      white-space: nowrap;
    }

    .an-chart-tile:hover .an-chart-zoom-hint {
      color: var(--an-brand, #940000);
    }

    .an-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 700;
      color: #666;
      background: #f3efeb;
      border-radius: 3px;
      padding: 2px 8px;
    }

    .an-chart-tile .tile-title {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 12px;
      color: #333;
    }

    .an-chart-canvas {
      position: relative;
      height: 280px;
    }

    .an-chart-canvas canvas {
      width: 100% !important;
      height: 100% !important;
    }

    .an-legend {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
      margin-bottom: 10px;
      font-size: 12px;
      font-weight: 600;
    }

    .an-legend-item {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .an-legend-swatch {
      width: 28px;
      height: 14px;
      border-radius: 2px;
      display: inline-block;
    }

    .an-tip {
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
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
      transform: translate(-50%, calc(-100% - 12px));
      display: none;
    }

    .an-tip.is-visible {
      display: block;
    }

    .an-tip strong {
      display: block;
      margin-bottom: 4px;
      font-size: 12px;
    }

    .an-table-wrap {
      overflow-x: auto;
      margin-top: 12px;
    }

    .an-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 720px;
    }

    .an-table thead th {
      background: #343a40;
      color: #fff;
      font-size: 12px;
      font-weight: 600;
      padding: 10px 12px;
      border: 1px solid #2d3238;
      white-space: nowrap;
    }

    .an-table tbody td {
      border: 1px solid #dee2e6;
      padding: 10px 12px;
      font-size: 13px;
      background: #fff;
    }

    .an-table tbody tr:last-child td {
      font-weight: 700;
      background: #f8f9fa;
    }

    .an-chart-zoom {
      position: fixed;
      inset: 0;
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 24px;
      background: rgba(26, 18, 16, 0.55);
    }

    .an-chart-zoom.is-open {
      display: flex;
    }

    .an-chart-zoom__panel {
      width: min(960px, 96vw);
      max-height: 92vh;
      overflow: auto;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 18px 48px rgba(0, 0, 0, 0.28);
      padding: 18px 20px 22px;
    }

    .an-chart-zoom__head {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
    }

    .an-chart-zoom__title {
      margin: 0;
      font-size: 18px;
      font-weight: 700;
      color: #333;
      flex: 1;
    }

    .an-chart-zoom__close {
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

    .an-chart-zoom__close:hover,
    .an-chart-zoom__close:focus {
      background: var(--an-brand, #940000);
      color: #fff;
    }

    .an-chart-zoom__legend {
      margin-bottom: 10px;
    }

    .an-chart-zoom__canvas {
      position: relative;
      height: min(64vh, 560px);
      width: 100%;
      background: #fff;
      border: 1px solid rgba(26, 18, 16, 0.08);
      border-radius: 6px;
      padding: 8px 6px 4px;
    }

    body.an-chart-zoom-open {
      overflow: hidden;
    }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-line-chart"></i> {{ $ui['parent_label'] ?? 'Analytics' }}</h1>
      <p>{{ $ui['title'] ?? 'Hotel Performance' }} charts and segment breakdown</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item">{{ $ui['parent_label'] ?? 'Analytics' }}</li>
      <li class="breadcrumb-item">{{ $ui['title'] ?? 'Hotel Performance' }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="an-page-title">
          <h3>{{ $ui['parent_label'] ?? 'Analytics' }}</h3>
          <span>{{ $ui['title'] ?? 'Hotel Performance' }}</span>
        </div>

        <form method="GET" action="{{ route('hotel.analytics.hotel-performance') }}" id="anFilterForm">
          <input type="hidden" name="view" id="anViewInput" value="{{ $filters['view'] }}">

          <div class="an-toolbar">
            <div class="an-view-toggle btn-group" role="group">
              @foreach($ui['views'] ?? [] as $viewKey => $viewLabel)
                <button type="button"
                  class="btn btn-sm js-an-view {{ $filters['view'] === $viewKey ? 'is-active' : '' }}"
                  data-view="{{ $viewKey }}">{{ $viewLabel }}</button>
              @endforeach
            </div>

            <div class="an-field">
              <label for="from_date">{{ __('From:') }}</label>
              <input type="date" class="form-control" id="from_date" name="from_date" value="{{ $filters['from_date'] }}">
            </div>

            <div class="an-field">
              <label for="to_date">{{ __('To:') }}</label>
              <input type="date" class="form-control" id="to_date" name="to_date" value="{{ $filters['to_date'] }}">
            </div>

            <div class="an-field">
              <label for="filter_by">{{ __('Filter:') }}</label>
              <select class="form-control" id="filter_by" name="filter_by">
                @foreach($ui['filter_options'] ?? [] as $key => $label)
                  <option value="{{ $key }}" {{ $filters['filter_by'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div class="an-actions">
              <button type="submit" class="btn btn-an">{{ __('Apply') }}</button>
            </div>
          </div>
        </form>

        <div class="tile-body">
          <div class="row">
            <div class="col-lg-12">
              <div class="tile an-chart-tile an-wide">
                <div class="an-chart-title">
                  {{ __('Closing occupancy') }}
                  <span class="an-badge">{{ __('Avg') }} {{ $report['summary_occupancy'] ?? 0 }}%</span>
                </div>
                <div class="an-legend">
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:#940000;"></span>
                    {{ __('Occupancy %') }}
                  </span>
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    {{ $report['rolling_label'] ?? __('Rolling avg') }}
                  </span>
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:rgba(253,180,92,0.95);"></span>
                    {{ __('Room-night volume') }}
                  </span>
                </div>
                <div class="an-chart-canvas">
                  <canvas id="anOccupancyChart"></canvas>
                  <div class="an-tip" id="anOccupancyTip" aria-hidden="true"></div>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-6">
              <div class="tile an-chart-tile">
                <div class="an-chart-title">{{ __('ARR & RevPAR') }}</div>
                <div class="an-legend">
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:rgba(151,187,205,1);"></span>
                    ARR
                  </span>
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:#FDB45C;"></span>
                    RevPAR
                  </span>
                </div>
                <div class="an-chart-canvas">
                  <canvas id="anArrRevparChart"></canvas>
                </div>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="tile an-chart-tile">
                <div class="an-chart-title">
                  {{ __('Total Sales') }}
                  <span class="an-badge">{{ $report['currency'] ?? 'USD' }} {{ number_format((float) ($report['summary_sales'] ?? 0), 2) }}</span>
                </div>
                <div class="an-legend">
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:#949FB1;"></span>
                    {{ __('Total Sales') }}
                  </span>
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:#940000;"></span>
                    {{ $report['rolling_label'] ?? __('Rolling avg') }}
                  </span>
                </div>
                <div class="an-chart-canvas">
                  <canvas id="anAllSalesChart"></canvas>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-12">
              <div class="tile an-chart-tile an-wide">
                <div class="an-chart-title">
                  {{ __('Total room nights') }}
                  <span class="an-badge">{{ number_format((int) ($report['summary_nights'] ?? 0)) }}</span>
                </div>
                <div class="an-legend">
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:#FDB45C;"></span>
                    {{ __('Room nights') }}
                  </span>
                  <span class="an-legend-item">
                    <span class="an-legend-swatch" style="background:#940000;"></span>
                    {{ $report['rolling_label'] ?? __('Rolling avg') }}
                  </span>
                </div>
                <div class="an-chart-canvas">
                  <canvas id="anAllNightsChart"></canvas>
                </div>
              </div>
            </div>
          </div>

          <h4 class="an-section-title">{{ __('Per Channel') }}</h4>
          <div class="row">
            <div class="col-lg-6">
              <div class="tile an-chart-tile">
                <div class="an-chart-title">{{ __('Total Sales') }}</div>
                <div class="an-chart-canvas">
                  <canvas id="anChannelSalesChart"></canvas>
                </div>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="tile an-chart-tile">
                <div class="an-chart-title">{{ __('Room Nights') }}</div>
                <div class="an-chart-canvas">
                  <canvas id="anChannelNightsChart"></canvas>
                </div>
              </div>
            </div>
          </div>

          <h4 class="an-section-title">{{ __('Per Segment') }}</h4>
          <div class="row">
            <div class="col-lg-6">
              <div class="tile an-chart-tile">
                <div class="an-chart-title">{{ __('Total Sales (By Segment)') }}</div>
                <div class="an-chart-canvas">
                  <canvas id="anSegmentSalesChart"></canvas>
                </div>
                <div class="an-table-wrap">
                  <table class="an-table">
                    <thead>
                      <tr>
                        <th>{{ __('Sales') }}</th>
                        @foreach($report['periods'] ?? [] as $period)
                          <th>{{ $period['label'] }}</th>
                        @endforeach
                        <th>{{ __('Total') }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($report['segment_sales_table'] ?? [] as $row)
                        <tr>
                          <td>{{ $row['label'] }}</td>
                          @foreach($report['periods'] ?? [] as $period)
                            <td>{{ $row[$period['key']] ?? '0.00' }}</td>
                          @endforeach
                          <td>{{ $row['total'] ?? '0.00' }}</td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="tile an-chart-tile">
                <div class="an-chart-title">{{ __('Total Room Nights (By Segment)') }}</div>
                <div class="an-chart-canvas">
                  <canvas id="anSegmentNightsChart"></canvas>
                </div>
                <div class="an-table-wrap">
                  <table class="an-table">
                    <thead>
                      <tr>
                        <th>{{ __('Room Nights') }}</th>
                        @foreach($report['periods'] ?? [] as $period)
                          <th>{{ $period['label'] }}</th>
                        @endforeach
                        <th>{{ __('Total') }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($report['segment_nights_table'] ?? [] as $row)
                        <tr>
                          <td>{{ $row['label'] }}</td>
                          @foreach($report['periods'] ?? [] as $period)
                            <td>{{ $row[$period['key']] ?? '0' }}</td>
                          @endforeach
                          <td>{{ $row['total'] ?? '0' }}</td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="an-chart-zoom" id="anChartZoom" hidden aria-hidden="true">
    <div class="an-chart-zoom__panel" role="dialog" aria-modal="true" aria-labelledby="anChartZoomTitle">
      <div class="an-chart-zoom__head">
        <h3 class="an-chart-zoom__title" id="anChartZoomTitle">{{ __('Chart') }}</h3>
        <button type="button" class="an-chart-zoom__close" id="anChartZoomClose" aria-label="{{ __('Close') }}">&times;</button>
      </div>
      <div class="an-chart-zoom__legend an-legend" id="anChartZoomLegend"></div>
      <div class="an-chart-zoom__canvas">
        <canvas id="anChartZoomCanvas"></canvas>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('panel-assets/js/plugins/chart.js') }}"></script>
  <script type="application/json" id="an-report-data">@json($report)</script>
  <script>
    (function () {
      var report = {};
      try {
        report = JSON.parse(document.getElementById('an-report-data').textContent || '{}');
      } catch (e) {
        report = {};
      }

      var labels = report.chart_labels || [];
      var fullLabels = report.full_labels || labels;
      var rollingLabel = report.rolling_label || 'Rolling avg';
      var palette = [
        { fill: 'rgba(148,0,0,0.15)', stroke: '#940000', point: '#940000' },
        { fill: 'rgba(151,187,205,0.2)', stroke: 'rgba(151,187,205,1)', point: 'rgba(151,187,205,1)' },
        { fill: 'rgba(253,180,92,0.2)', stroke: '#FDB45C', point: '#FDB45C' },
        { fill: 'rgba(148,163,184,0.2)', stroke: '#949FB1', point: '#949FB1' },
        { fill: 'rgba(70,191,189,0.2)', stroke: '#46BFBD', point: '#46BFBD' },
        { fill: 'rgba(247,70,74,0.15)', stroke: '#F7464A', point: '#F7464A' }
      ];

      var chartSpecs = {};
      var zoomChartInstance = null;

      function lineDataset(label, data, colorIndex) {
        var c = palette[colorIndex % palette.length];
        return {
          label: label,
          fillColor: 'rgba(0,0,0,0)',
          strokeColor: c.stroke,
          pointColor: c.stroke,
          pointStrokeColor: '#fff',
          pointHighlightFill: '#fff',
          pointHighlightStroke: c.stroke,
          data: data || []
        };
      }

      function barDataset(label, data, colorIndex) {
        var c = palette[colorIndex % palette.length];
        return {
          label: label,
          fillColor: c.stroke,
          strokeColor: c.stroke,
          highlightFill: c.stroke,
          highlightStroke: c.stroke,
          data: data || []
        };
      }

      function maxValue(list, floor) {
        var max = Math.max.apply(null, (list || []).concat([floor || 0]));
        return max <= 0 ? (floor || 1) : max;
      }

      function cloneChartPayload(payload) {
        return JSON.parse(JSON.stringify(payload || {}));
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
          pointDotRadius: (report.view === 'daily' && labels.length > 40) ? 2 : 3
        };
      }

      function renderLine(canvasId, datasets, yMax, axisLabels) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return null;
        var data = {
          labels: axisLabels || labels,
          datasets: datasets || []
        };
        var options = scaleOptions(yMax, false);
        chartSpecs[canvasId] = { type: 'Line', data: data, yMax: yMax };
        return new Chart(canvas.getContext('2d')).Line(cloneChartPayload(data), options);
      }

      function renderBar(canvasId, datasets, yMax, axisLabels) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return null;
        var data = {
          labels: axisLabels || labels,
          datasets: datasets || []
        };
        var options = scaleOptions(yMax, false);
        chartSpecs[canvasId] = { type: 'Bar', data: data, yMax: yMax };
        return new Chart(canvas.getContext('2d')).Bar(cloneChartPayload(data), options);
      }

      function bucketDatasets(buckets, field, type) {
        return (buckets || []).slice(0, 5).map(function (bucket, index) {
          return type === 'bar'
            ? barDataset(bucket.name, bucket[field] || [], index + 1)
            : lineDataset(bucket.name, bucket[field] || [], index + 1);
        });
      }

      function bindSeriesTip(canvasId, chart, tipId, builder) {
        var canvas = document.getElementById(canvasId);
        var tip = document.getElementById(tipId);
        if (!canvas || !chart || !tip) return;

        function hide() {
          tip.classList.remove('is-visible');
          tip.setAttribute('aria-hidden', 'true');
        }

        canvas.addEventListener('mousemove', function (event) {
          var points = chart.getPointsAtEvent(event);
          if (!points || !points.length || !chart.datasets || !chart.datasets[0]) {
            hide();
            return;
          }
          var index = chart.datasets[0].points.indexOf(points[0]);
          if (index < 0) {
            var x = points[0].x;
            for (var i = 0; i < chart.datasets[0].points.length; i++) {
              if (Math.abs(chart.datasets[0].points[i].x - x) < 0.5) {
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

      var occupancyMax = Math.max(100, maxValue(report.closing_occupancy || [], 100));
      var occupancyChart = renderLine('anOccupancyChart', [
        lineDataset('Occupancy %', report.closing_occupancy || [], 0),
        lineDataset(rollingLabel, report.occupancy_rolling || [], 1),
        lineDataset('Room-night volume', report.nights_volume || [], 2)
      ], occupancyMax);

      if (occupancyChart) {
        chartSpecs.anOccupancyChart.meta = {
          full_labels: fullLabels,
          occupancy: report.closing_occupancy || [],
          rolling: report.occupancy_rolling || [],
          nights: report.total_room_nights || [],
          volume: report.nights_volume || []
        };
        bindSeriesTip('anOccupancyChart', occupancyChart, 'anOccupancyTip', function (index) {
          var occ = (report.closing_occupancy || [])[index];
          var roll = (report.occupancy_rolling || [])[index];
          var nights = (report.total_room_nights || [])[index] || 0;
          var vol = (report.nights_volume || [])[index];
          return '<strong>' + (fullLabels[index] || labels[index] || '') + '</strong>'
            + 'Occupancy: ' + (occ == null ? '—' : occ) + '%<br>'
            + rollingLabel + ': ' + (roll == null ? '—' : roll) + '%<br>'
            + 'Room nights: ' + nights + '<br>'
            + 'Volume: ' + (vol == null ? '—' : vol) + '% of peak';
        });
      }

      renderLine('anArrRevparChart', [
        lineDataset('ARR', report.arr || [], 1),
        lineDataset('RevPAR', report.revpar || [], 2)
      ], maxValue((report.arr || []).concat(report.revpar || []), 1));

      renderLine('anAllSalesChart', [
        lineDataset('Total Sales', report.total_sales || [], 3),
        lineDataset(rollingLabel, report.sales_rolling || [], 0)
      ], maxValue((report.total_sales || []).concat(report.sales_rolling || []), 1));

      renderLine('anAllNightsChart', [
        lineDataset('Room nights', report.total_room_nights || [], 2),
        lineDataset(rollingLabel, report.nights_rolling || [], 0)
      ], maxValue((report.total_room_nights || []).concat(report.nights_rolling || []), 1));

      var channelSets = bucketDatasets(report.channels || [], 'sales', 'line');
      renderLine('anChannelSalesChart', channelSets.length ? channelSets : [
        lineDataset('Total Sales', report.total_sales || [], 3)
      ], maxValue(report.total_sales || [], 1));

      var channelNightSets = bucketDatasets(report.channels || [], 'roomNights', 'line');
      renderLine('anChannelNightsChart', channelNightSets.length ? channelNightSets : [
        lineDataset('Room Nights', report.total_room_nights || [], 2)
      ], maxValue(report.total_room_nights || [], 1));

      var segmentSalesSets = bucketDatasets(report.segments || [], 'sales', 'bar');
      renderBar('anSegmentSalesChart', segmentSalesSets.length ? segmentSalesSets : [
        barDataset('Total Sales', report.total_sales || [], 3)
      ], maxValue(report.total_sales || [], 1));

      var segmentNightSets = bucketDatasets(report.segments || [], 'roomNights', 'bar');
      renderBar('anSegmentNightsChart', segmentNightSets.length ? segmentNightSets : [
        barDataset('Room Nights', report.total_room_nights || [], 2)
      ], maxValue(report.total_room_nights || [], 1));

      var form = document.getElementById('anFilterForm');
      var viewInput = document.getElementById('anViewInput');

      document.querySelectorAll('.js-an-view').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!viewInput || !form) return;
          viewInput.value = btn.getAttribute('data-view') || 'monthly';
          form.submit();
        });
      });

      var zoomRoot = document.getElementById('anChartZoom');
      var zoomTitle = document.getElementById('anChartZoomTitle');
      var zoomLegend = document.getElementById('anChartZoomLegend');
      var zoomClose = document.getElementById('anChartZoomClose');
      var zoomHintText = @json(__('Click to enlarge'));

      function resetZoomCanvas() {
        if (zoomChartInstance && typeof zoomChartInstance.destroy === 'function') {
          try { zoomChartInstance.destroy(); } catch (e) {}
          zoomChartInstance = null;
        }
        var wrap = document.querySelector('.an-chart-zoom__canvas');
        if (!wrap) return null;
        wrap.innerHTML = '<canvas id="anChartZoomCanvas"></canvas>';
        return document.getElementById('anChartZoomCanvas');
      }

      function closeChartZoom() {
        if (!zoomRoot) return;
        zoomRoot.classList.remove('is-open');
        zoomRoot.hidden = true;
        zoomRoot.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('an-chart-zoom-open');
        resetZoomCanvas();
      }

      function openChartZoom(tile) {
        if (!zoomRoot || !tile || typeof Chart === 'undefined') return;
        var sourceCanvas = tile.querySelector('.an-chart-canvas canvas');
        if (!sourceCanvas || !sourceCanvas.id) return;
        var spec = chartSpecs[sourceCanvas.id];
        if (!spec) return;

        var titleEl = tile.querySelector('.an-chart-title, .tile-title');
        var titleText = '';
        if (titleEl) {
          var clone = titleEl.cloneNode(true);
          clone.querySelectorAll('.an-chart-zoom-hint, .an-badge').forEach(function (node) { node.remove(); });
          titleText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
        }
        if (zoomTitle) zoomTitle.textContent = titleText || @json(__('Chart'));

        if (zoomLegend) {
          var legend = tile.querySelector('.an-legend');
          zoomLegend.innerHTML = legend ? legend.innerHTML : '';
          zoomLegend.style.display = legend ? '' : 'none';
        }

        zoomRoot.hidden = false;
        zoomRoot.classList.add('is-open');
        zoomRoot.setAttribute('aria-hidden', 'false');
        document.body.classList.add('an-chart-zoom-open');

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
          var options = scaleOptions(spec.yMax || 1, true);
          var chart = new Chart(canvas.getContext('2d'));
          zoomChartInstance = spec.type === 'Line'
            ? chart.Line(data, options)
            : chart.Bar(data, options);

          if (zoomClose) zoomClose.focus();
        });
      }

      document.querySelectorAll('.an-chart-tile').forEach(function (tile) {
        tile.setAttribute('role', 'button');
        tile.setAttribute('tabindex', '0');
        tile.setAttribute('aria-label', zoomHintText);

        var title = tile.querySelector('.an-chart-title, .tile-title');
        if (title && !title.querySelector('.an-chart-zoom-hint')) {
          var hint = document.createElement('span');
          hint.className = 'an-chart-zoom-hint';
          hint.textContent = zoomHintText;
          title.appendChild(hint);
        }

        tile.addEventListener('click', function (event) {
          if (event.target.closest('.an-table-wrap')) return;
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
        if (event.key === 'Escape') closeChartZoom();
      });
    })();
  </script>
@endpush
