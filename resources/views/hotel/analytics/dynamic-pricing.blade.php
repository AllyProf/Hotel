@extends('layouts.app')

@section('title', ($ui['parent_label'] ?? 'Analytics').' - '.($ui['title'] ?? 'Dynamic Pricing'))

@push('styles')
  <style>
    :root {
      --dp-brand: #940000;
      --dp-brand-dark: #7a0000;
    }

    .dp-page-title {
      display: flex;
      flex-wrap: wrap;
      align-items: baseline;
      gap: 10px;
      padding: 18px 20px 0;
    }

    .dp-page-title h3 {
      margin: 0;
      font-size: 22px;
      font-weight: 400;
      color: #333;
    }

    .dp-page-title span {
      font-size: 18px;
      color: #888;
      font-weight: 400;
    }

    .dp-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 12px;
      padding: 14px 20px 16px;
      border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }

    .dp-field label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      color: #333;
      margin-bottom: 4px;
    }

    .dp-field .form-control {
      min-height: 36px;
      font-size: 13px;
      min-width: 150px;
    }

    .dp-actions {
      margin-left: auto;
      display: flex;
      gap: 10px;
    }

    .btn-dp {
      background: var(--dp-brand) !important;
      border-color: var(--dp-brand) !important;
      color: #fff !important;
      font-size: 13px;
      font-weight: 600;
      padding: 7px 16px;
      min-height: 36px;
    }

    .btn-dp:hover {
      background: var(--dp-brand-dark) !important;
      border-color: var(--dp-brand-dark) !important;
      color: #fff !important;
    }

    .dp-empty {
      margin: 16px 20px;
      padding: 14px 16px;
      background: #fff8f0;
      border: 1px solid #f0d9b5;
      color: #7a4b00;
      border-radius: 4px;
      font-size: 13px;
    }

    .dp-panel {
      border: 1px solid rgba(26, 18, 16, 0.08);
      background: #fff;
      margin-bottom: 20px;
      cursor: zoom-in;
      transition: box-shadow 0.18s ease;
    }

    .dp-panel:hover {
      box-shadow: 0 6px 18px rgba(26, 18, 16, 0.1);
    }

    .dp-panel-head {
      padding: 14px 16px 10px;
      border-bottom: 1px solid #eee;
      font-size: 16px;
      font-weight: 600;
      color: #333;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .dp-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 700;
      color: #666;
      background: #f3efeb;
      border-radius: 3px;
      padding: 2px 8px;
    }

    .dp-chart-zoom-hint {
      margin-left: auto;
      font-size: 11px;
      font-weight: 600;
      color: #888;
      white-space: nowrap;
    }

    .dp-panel:hover .dp-chart-zoom-hint {
      color: var(--dp-brand);
    }

    .dp-note {
      padding: 0 16px 8px;
      font-size: 12px;
      color: #dc3545;
      font-style: italic;
    }

    .dp-legend {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
      padding: 8px 16px 0;
      font-size: 12px;
      font-weight: 600;
    }

    .dp-legend-item {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .dp-legend-box {
      width: 28px;
      height: 14px;
      border-radius: 2px;
      display: inline-block;
    }

    .dp-legend-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      display: inline-block;
    }

    .dp-chart-wrap {
      position: relative;
      height: 320px;
      padding: 10px 16px 16px;
    }

    .dp-chart-wrap.dp-wide {
      height: 360px;
    }

    .dp-chart-wrap canvas {
      width: 100% !important;
      height: 100% !important;
    }

    .dp-tip {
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

    .dp-tip.is-visible {
      display: block;
    }

    .dp-tip strong {
      display: block;
      margin-bottom: 4px;
    }

    .dp-override-panel {
      margin-top: 4px;
    }

    .dp-chart-zoom {
      position: fixed;
      inset: 0;
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 24px;
      background: rgba(26, 18, 16, 0.55);
    }

    .dp-chart-zoom.is-open {
      display: flex;
    }

    .dp-chart-zoom__panel {
      width: min(960px, 96vw);
      max-height: 92vh;
      overflow: auto;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 18px 48px rgba(0, 0, 0, 0.28);
      padding: 18px 20px 22px;
    }

    .dp-chart-zoom__head {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
    }

    .dp-chart-zoom__title {
      margin: 0;
      font-size: 18px;
      font-weight: 700;
      color: #333;
      flex: 1;
    }

    .dp-chart-zoom__close {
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

    .dp-chart-zoom__close:hover,
    .dp-chart-zoom__close:focus {
      background: var(--dp-brand);
      color: #fff;
    }

    .dp-chart-zoom__legend {
      margin-bottom: 10px;
    }

    .dp-chart-zoom__canvas {
      position: relative;
      height: min(64vh, 560px);
      width: 100%;
      background: #fff;
      border: 1px solid rgba(26, 18, 16, 0.08);
      border-radius: 6px;
      padding: 8px 6px 4px;
    }

    body.dp-chart-zoom-open {
      overflow: hidden;
    }
  </style>
@endpush

@section('content')
  <div class="app-title">
    <div>
      <h1><i class="fa fa-area-chart"></i> {{ $ui['parent_label'] ?? 'Analytics' }}</h1>
      <p>{{ $ui['title'] ?? 'Dynamic Pricing' }} rate trends and overrides</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item">{{ $ui['parent_label'] ?? 'Analytics' }}</li>
      <li class="breadcrumb-item">{{ $ui['title'] ?? 'Dynamic Pricing' }}</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="dp-page-title">
          <h3>{{ $ui['parent_label'] ?? 'Analytics' }}</h3>
          <span>{{ $ui['title'] ?? 'Dynamic Pricing' }}</span>
        </div>

        <form method="GET" action="{{ route('hotel.analytics.dynamic-pricing') }}" id="dpFilterForm">
          <div class="dp-toolbar">
            <div class="dp-field">
              <label for="past_date">{{ __('Past end date') }}</label>
              <input type="date" class="form-control" id="past_date" name="past_date" value="{{ $filters['past_date'] }}">
            </div>
            <div class="dp-field">
              <label for="future_from">{{ __('Future from') }}</label>
              <input type="date" class="form-control" id="future_from" name="future_from" value="{{ $filters['future_from'] }}">
            </div>
            <div class="dp-field">
              <label for="future_to">{{ __('Future to') }}</label>
              <input type="date" class="form-control" id="future_to" name="future_to" value="{{ $filters['future_to'] }}">
            </div>
            <div class="dp-actions">
              <button type="submit" class="btn btn-dp">{{ __('Apply') }}</button>
            </div>
          </div>
        </form>

        <div class="tile-body">
          @unless($report['has_rate_plan'] ?? false)
            <div class="dp-empty">
              {{ __('No rate plan found for this hotel. Add a BAR / master rate plan to populate these charts.') }}
            </div>
          @else
            @if(!empty($report['rate_plan_name']))
              <div class="dp-empty" style="background:#f7faf7;border-color:#cfe3cf;color:#2f5d2f;">
                {{ __('Using rate plan:') }} {{ $report['rate_plan_name'] }}
                · {{ $report['currency'] ?? 'USD' }}
              </div>
            @endif
          @endunless

          <div class="row">
            <div class="col-lg-6">
              <div class="dp-panel js-dp-zoom">
                <div class="dp-panel-head">
                  {{ __('Dynamic Pricing Graph (Past)') }}
                  <span class="dp-badge">
                    {{ __('Avg') }}
                    {{ $report['currency'] ?? 'USD' }}
                    {{ number_format((float) ($report['past']['avg_rate'] ?? 0), 2) }}
                  </span>
                  <span class="dp-badge">
                    {{ (int) ($report['past']['override_count'] ?? 0) }} {{ __('overrides') }}
                  </span>
                </div>
                <p class="dp-note">{{ __('* Red dots are indicating manual overriding of rate') }}</p>
                <div class="dp-legend">
                  <span class="dp-legend-item">
                    <span class="dp-legend-box" style="background:#28a745;"></span>
                    {{ $report['bar_label'] ?? 'BAR' }}
                  </span>
                  <span class="dp-legend-item">
                    <span class="dp-legend-box" style="background:#940000;"></span>
                    {{ $report['rolling_label'] ?? __('7-day avg') }}
                  </span>
                  <span class="dp-legend-item">
                    <span class="dp-legend-dot" style="background:#dc3545;"></span>
                    {{ __('Manual override') }}
                  </span>
                </div>
                <div class="dp-chart-wrap">
                  <canvas id="dpPastChart"></canvas>
                  <div class="dp-tip" id="dpPastTip" aria-hidden="true"></div>
                </div>
              </div>
            </div>

            <div class="col-lg-6">
              <div class="dp-panel js-dp-zoom">
                <div class="dp-panel-head">
                  {{ __('Dynamic Pricing Graph (Future)') }}
                  <span class="dp-badge">
                    {{ __('Avg') }}
                    {{ $report['currency'] ?? 'USD' }}
                    {{ number_format((float) ($report['future']['avg_rate'] ?? 0), 2) }}
                  </span>
                  <span class="dp-badge">
                    {{ (int) ($report['future']['override_count'] ?? 0) }} {{ __('overrides') }}
                  </span>
                </div>
                <div class="dp-legend">
                  <span class="dp-legend-item">
                    <span class="dp-legend-box" style="background:#28a745;"></span>
                    {{ __('Rate') }}
                  </span>
                  <span class="dp-legend-item">
                    <span class="dp-legend-box" style="background:#940000;"></span>
                    {{ $report['rolling_label'] ?? __('7-day avg') }}
                  </span>
                  <span class="dp-legend-item">
                    <span class="dp-legend-dot" style="background:#dc3545;"></span>
                    {{ __('Manual override') }}
                  </span>
                  <span class="dp-legend-item">
                    <span class="dp-legend-dot" style="background:#28a745;"></span>
                    {{ __('System rate') }}
                  </span>
                </div>
                <div class="dp-chart-wrap">
                  <canvas id="dpFutureChart"></canvas>
                  <div class="dp-tip" id="dpFutureTip" aria-hidden="true"></div>
                </div>
              </div>
            </div>
          </div>

          <div class="dp-panel dp-override-panel js-dp-zoom">
            <div class="dp-panel-head">{{ __('Rate Override Graph') }}</div>
            <div class="dp-legend">
              <span class="dp-legend-item">
                <span class="dp-legend-dot" style="background:#b39ddb;"></span>
                {{ __('Override %') }}
              </span>
            </div>
            <div class="dp-chart-wrap dp-wide">
              <canvas id="dpOverrideChart"></canvas>
              <div class="dp-tip" id="dpOverrideTip" aria-hidden="true"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="dp-chart-zoom" id="dpChartZoom" hidden aria-hidden="true">
    <div class="dp-chart-zoom__panel" role="dialog" aria-modal="true" aria-labelledby="dpChartZoomTitle">
      <div class="dp-chart-zoom__head">
        <h3 class="dp-chart-zoom__title" id="dpChartZoomTitle">{{ __('Chart') }}</h3>
        <button type="button" class="dp-chart-zoom__close" id="dpChartZoomClose" aria-label="{{ __('Close') }}">&times;</button>
      </div>
      <div class="dp-chart-zoom__legend dp-legend" id="dpChartZoomLegend"></div>
      <div class="dp-chart-zoom__canvas">
        <canvas id="dpChartZoomCanvas"></canvas>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('panel-assets/js/plugins/chart.js') }}"></script>
  <script type="application/json" id="dp-report-data">@json($report)</script>
  <script>
    (function () {
      var report = {};
      try {
        report = JSON.parse(document.getElementById('dp-report-data').textContent || '{}');
      } catch (e) {
        report = {};
      }

      var chartSpecs = {};
      var zoomChartInstance = null;
      var rollingLabel = report.rolling_label || '7-day avg';
      var currency = report.currency || 'USD';

      function cloneChartPayload(payload) {
        return JSON.parse(JSON.stringify(payload || {}));
      }

      function overrideMarkerData(values, overrides) {
        return (values || []).map(function (value, index) {
          return (overrides || [])[index] ? value : null;
        });
      }

      function scaleOptions(yMin, yMax, enhanced) {
        var span = Math.max(0.1, yMax - yMin);
        return {
          responsive: true,
          maintainAspectRatio: false,
          animation: true,
          animationSteps: enhanced ? 45 : 30,
          scaleOverride: true,
          scaleSteps: 10,
          scaleStepWidth: span / 10,
          scaleStartValue: yMin,
          scaleFontSize: enhanced ? 13 : 11,
          scaleFontColor: '#555',
          datasetFill: false,
          bezierCurveTension: 0.2,
          pointDotRadius: enhanced ? 4 : 3
        };
      }

      function bindTip(canvas, chart, tipId, builder, mode) {
        var tip = document.getElementById(tipId);
        if (!canvas || !chart || !tip) return;

        function hide() {
          tip.classList.remove('is-visible');
          tip.setAttribute('aria-hidden', 'true');
        }

        canvas.addEventListener('mousemove', function (event) {
          var index = -1;

          if (mode === 'bar' && typeof chart.getBarsAtEvent === 'function') {
            var bars = chart.getBarsAtEvent(event);
            if (bars && bars.length && chart.datasets && chart.datasets[0] && chart.datasets[0].bars) {
              index = chart.datasets[0].bars.indexOf(bars[0]);
            }
          } else if (typeof chart.getPointsAtEvent === 'function') {
            var points = chart.getPointsAtEvent(event);
            if (points && points.length && chart.datasets && chart.datasets[0] && chart.datasets[0].points) {
              index = chart.datasets[0].points.indexOf(points[0]);
              if (index < 0) {
                var x = points[0].x;
                for (var i = 0; i < chart.datasets[0].points.length; i++) {
                  if (Math.abs(chart.datasets[0].points[i].x - x) < 0.5) {
                    index = i;
                    break;
                  }
                }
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

      function renderRateLine(canvasId, tipId, block) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined' || !block) return;

        var values = block.values || [];
        var overrides = block.overrides || [];
        var yMin = block.y_min !== undefined ? block.y_min : 0;
        var yMax = block.y_max !== undefined ? block.y_max : 100;
        if (yMax <= yMin) yMax = yMin + 10;

        var data = {
          labels: block.labels || [],
          datasets: [
            {
              label: report.bar_label || 'BAR',
              fillColor: 'rgba(40,167,69,0.05)',
              strokeColor: '#28a745',
              pointColor: '#28a745',
              pointStrokeColor: '#fff',
              pointHighlightFill: '#fff',
              pointHighlightStroke: '#28a745',
              data: values
            },
            {
              label: rollingLabel,
              fillColor: 'rgba(0,0,0,0)',
              strokeColor: '#940000',
              pointColor: '#940000',
              pointStrokeColor: '#fff',
              pointHighlightFill: '#fff',
              pointHighlightStroke: '#940000',
              data: block.rolling || []
            },
            {
              label: 'Manual override',
              fillColor: 'rgba(0,0,0,0)',
              strokeColor: 'rgba(0,0,0,0)',
              pointColor: '#dc3545',
              pointStrokeColor: '#fff',
              pointHighlightFill: '#fff',
              pointHighlightStroke: '#dc3545',
              pointDotRadius: 6,
              data: overrideMarkerData(values, overrides)
            }
          ]
        };

        var options = scaleOptions(yMin, yMax, false);
        options.showTooltips = false;
        chartSpecs[canvasId] = {
          type: 'Line',
          data: data,
          yMin: yMin,
          yMax: yMax,
          meta: {
            full_labels: block.full_labels || block.labels || [],
            values: values,
            rolling: block.rolling || [],
            overrides: overrides
          }
        };

        var chart = new Chart(canvas.getContext('2d')).Line(cloneChartPayload(data), options);
        bindTip(canvas, chart, tipId, function (index) {
          var rate = values[index];
          var roll = (block.rolling || [])[index];
          var isOverride = !!(overrides || [])[index];
          return '<strong>' + ((block.full_labels || block.labels || [])[index] || '') + '</strong>'
            + 'Rate: ' + currency + ' ' + (rate == null ? '—' : rate) + '<br>'
            + rollingLabel + ': ' + currency + ' ' + (roll == null ? '—' : roll) + '<br>'
            + (isOverride ? 'Manual override' : 'System rate');
        });
      }

      function renderOverrideBar(block) {
        var canvas = document.getElementById('dpOverrideChart');
        if (!canvas || typeof Chart === 'undefined' || !block) return;

        var data = {
          labels: block.labels || [],
          datasets: [{
            label: 'Override %',
            fillColor: '#b39ddb',
            strokeColor: '#b39ddb',
            highlightFill: '#9575cd',
            highlightStroke: '#9575cd',
            data: block.values || []
          }]
        };

        var options = scaleOptions(0, 100, false);
        options.showTooltips = false;
        chartSpecs.dpOverrideChart = {
          type: 'Bar',
          data: data,
          yMin: 0,
          yMax: 100,
          meta: {
            full_labels: block.full_labels || block.labels || [],
            values: block.values || [],
            totals: block.totals || [],
            override_days: block.override_days || []
          }
        };

        var chart = new Chart(canvas.getContext('2d')).Bar(cloneChartPayload(data), options);
        bindTip(canvas, chart, 'dpOverrideTip', function (index) {
          var pct = (block.values || [])[index];
          var days = (block.override_days || [])[index] || 0;
          var total = (block.totals || [])[index] || 0;
          return '<strong>' + ((block.full_labels || block.labels || [])[index] || '') + '</strong>'
            + 'Override: ' + (pct == null ? '—' : pct) + '%<br>'
            + days + ' of ' + total + ' days overridden';
        }, 'bar');
      }

      renderRateLine('dpPastChart', 'dpPastTip', report.past || {});
      renderRateLine('dpFutureChart', 'dpFutureTip', report.future || {});
      renderOverrideBar(report.override || {});

      var zoomRoot = document.getElementById('dpChartZoom');
      var zoomTitle = document.getElementById('dpChartZoomTitle');
      var zoomLegend = document.getElementById('dpChartZoomLegend');
      var zoomClose = document.getElementById('dpChartZoomClose');
      var zoomHintText = @json(__('Click to enlarge'));

      function resetZoomCanvas() {
        if (zoomChartInstance && typeof zoomChartInstance.destroy === 'function') {
          try { zoomChartInstance.destroy(); } catch (e) {}
          zoomChartInstance = null;
        }
        var wrap = document.querySelector('.dp-chart-zoom__canvas');
        if (!wrap) return null;
        wrap.innerHTML = '<canvas id="dpChartZoomCanvas"></canvas>';
        return document.getElementById('dpChartZoomCanvas');
      }

      function closeChartZoom() {
        if (!zoomRoot) return;
        zoomRoot.classList.remove('is-open');
        zoomRoot.hidden = true;
        zoomRoot.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('dp-chart-zoom-open');
        resetZoomCanvas();
      }

      function openChartZoom(panel) {
        if (!zoomRoot || !panel || typeof Chart === 'undefined') return;
        var sourceCanvas = panel.querySelector('.dp-chart-wrap canvas');
        if (!sourceCanvas || !sourceCanvas.id) return;
        var spec = chartSpecs[sourceCanvas.id];
        if (!spec) return;

        var titleEl = panel.querySelector('.dp-panel-head');
        var titleText = '';
        if (titleEl) {
          var clone = titleEl.cloneNode(true);
          clone.querySelectorAll('.dp-badge, .dp-chart-zoom-hint').forEach(function (node) { node.remove(); });
          titleText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
        }
        if (zoomTitle) zoomTitle.textContent = titleText || @json(__('Chart'));

        if (zoomLegend) {
          var legend = panel.querySelector('.dp-legend');
          zoomLegend.innerHTML = legend ? legend.innerHTML : '';
          zoomLegend.style.display = legend ? '' : 'none';
        }

        zoomRoot.hidden = false;
        zoomRoot.classList.add('is-open');
        zoomRoot.setAttribute('aria-hidden', 'false');
        document.body.classList.add('dp-chart-zoom-open');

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
          var options = scaleOptions(spec.yMin || 0, spec.yMax || 100, true);
          var chart = new Chart(canvas.getContext('2d'));
          zoomChartInstance = spec.type === 'Bar'
            ? chart.Bar(data, options)
            : chart.Line(data, options);
          if (zoomClose) zoomClose.focus();
        });
      }

      document.querySelectorAll('.js-dp-zoom').forEach(function (panel) {
        panel.setAttribute('role', 'button');
        panel.setAttribute('tabindex', '0');
        panel.setAttribute('aria-label', zoomHintText);

        var head = panel.querySelector('.dp-panel-head');
        if (head && !head.querySelector('.dp-chart-zoom-hint')) {
          var hint = document.createElement('span');
          hint.className = 'dp-chart-zoom-hint';
          hint.textContent = zoomHintText;
          head.appendChild(hint);
        }

        panel.addEventListener('click', function () { openChartZoom(panel); });
        panel.addEventListener('keydown', function (event) {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openChartZoom(panel);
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
