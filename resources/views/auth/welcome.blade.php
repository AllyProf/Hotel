<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{{ $brandColor }}">
  <title>{{ $displayName }}</title>
  <style>
    :root {
      --emca-font: "Century Gothic", CenturyGothic, AppleGothic, "Segoe UI", sans-serif;
      --welcome-brand: {{ $brandColor }};
    }
    * { box-sizing: border-box; }
    html, body {
      height: 100%;
      margin: 0;
      font-family: var(--emca-font, "Century Gothic", CenturyGothic, AppleGothic, "Segoe UI", sans-serif);
      background: #140e10;
      color: #fff;
      transition: background-color 0.35s ease, color 0.35s ease;
    }
    .welcome {
      min-height: 100%;
      min-height: 100dvh;
      display: grid;
      place-items: center;
      padding: 24px;
      transition: background 0.35s ease, color 0.35s ease;
      background:
        radial-gradient(ellipse at 50% 30%, color-mix(in srgb, var(--welcome-brand) 34%, transparent) 0%, transparent 55%),
        linear-gradient(165deg, #1a1214 0%, #0f0b0c 55%, #140e10 100%);
      color: #fff;
    }
    .welcome--light {
      background:
        radial-gradient(ellipse at 50% 28%, color-mix(in srgb, var(--welcome-brand) 16%, #ffffff) 0%, transparent 52%),
        linear-gradient(165deg, #f7f4f2 0%, #efe8e4 48%, #f8f6f4 100%);
      color: #1c1416;
    }
    .welcome--dark {
      background:
        radial-gradient(ellipse at 50% 30%, color-mix(in srgb, var(--welcome-brand) 34%, transparent) 0%, transparent 55%),
        linear-gradient(165deg, #1a1214 0%, #0f0b0c 55%, #140e10 100%);
      color: #fff;
    }
    .welcome__stage {
      text-align: center;
      opacity: 0;
      transform: translateY(10px) scale(0.96);
      animation: welcome-in 0.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .welcome__logo {
      display: grid;
      place-items: center;
      margin: 0 auto 22px;
      background: transparent;
      border: 0;
      box-shadow: none;
    }
    .welcome__logo img {
      display: block;
      max-width: min(280px, 72vw);
      max-height: 160px;
      width: auto;
      height: auto;
      object-fit: contain;
      border: 0;
      outline: 0;
      box-shadow: none;
      background: transparent;
    }
    .welcome__mark {
      display: grid;
      place-items: center;
      margin: 0 auto 22px;
      width: 128px;
      height: 128px;
      border-radius: 28px;
      background: rgba(255, 255, 255, 0.96);
      box-shadow: 0 18px 48px rgba(0, 0, 0, 0.35);
      color: var(--welcome-brand);
      font-size: 2.6rem;
      font-weight: 700;
      letter-spacing: -0.04em;
    }
    .welcome--light .welcome__mark {
      background: #fff;
      box-shadow: 0 14px 36px rgba(26, 18, 16, 0.12);
    }
    .welcome__name {
      margin: 0 0 8px;
      font-size: clamp(1.35rem, 3vw, 1.75rem);
      font-weight: 700;
      letter-spacing: -0.03em;
    }
    .welcome__hint {
      margin: 0;
      font-size: 0.95rem;
      color: rgba(255, 255, 255, 0.72);
    }
    .welcome--light .welcome__hint {
      color: rgba(28, 20, 22, 0.62);
    }
    .welcome__pulse {
      width: 36px;
      height: 3px;
      margin: 22px auto 0;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.18);
      overflow: hidden;
    }
    .welcome--light .welcome__pulse {
      background: rgba(28, 20, 22, 0.12);
    }
    .welcome__pulse span {
      display: block;
      height: 100%;
      width: 40%;
      border-radius: inherit;
      background: currentColor;
      animation: welcome-pulse 1.1s ease-in-out infinite;
    }
    @keyframes welcome-in {
      to { opacity: 1; transform: none; }
    }
    @keyframes welcome-pulse {
      0% { transform: translateX(-120%); }
      100% { transform: translateX(280%); }
    }
    @media (prefers-reduced-motion: reduce) {
      .welcome__stage {
        animation: none;
        opacity: 1;
        transform: none;
      }
      .welcome__pulse span { animation: none; width: 100%; }
      .welcome, html, body { transition: none; }
    }
  </style>
</head>
<body>
  <main class="welcome welcome--dark" id="welcome" aria-live="polite" data-has-logo="{{ $logoUrl ? '1' : '0' }}">
    <div class="welcome__stage">
      @if($logoUrl)
        <div class="welcome__logo">
          <img id="welcome-logo" src="{{ $logoUrl }}?v=8" alt="">
        </div>
      @else
        <div class="welcome__mark" aria-hidden="true">{{ $initial }}</div>
      @endif
      <h1 class="welcome__name">{{ $displayName }}</h1>
      <p class="welcome__hint">{{ $greeting }}</p>
      <div class="welcome__pulse" aria-hidden="true"><span></span></div>
    </div>
  </main>
  <script>
    (function () {
      var dest = @json($destination);
      var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      var delay = reduce ? 400 : 3000;
      var root = document.getElementById('welcome');
      var logo = document.getElementById('welcome-logo');

      function applyTheme(mode) {
        if (!root) return;
        root.classList.remove('welcome--dark', 'welcome--light');
        root.classList.add(mode === 'light' ? 'welcome--light' : 'welcome--dark');
        document.documentElement.style.background = mode === 'light' ? '#f7f4f2' : '#140e10';
        document.body.style.background = mode === 'light' ? '#f7f4f2' : '#140e10';
        document.body.style.color = mode === 'light' ? '#1c1416' : '#fff';
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', mode === 'light' ? '#f7f4f2' : '#140e10');
      }

      function luminanceOf(r, g, b) {
        return (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;
      }

      function themeFromLogo(img) {
        try {
          var w = Math.min(img.naturalWidth || 0, 160);
          var h = Math.min(img.naturalHeight || 0, 160);
          if (!w || !h) return 'dark';

          var canvas = document.createElement('canvas');
          canvas.width = w;
          canvas.height = h;
          var ctx = canvas.getContext('2d', { willReadFrequently: true });
          if (!ctx) return 'dark';
          ctx.drawImage(img, 0, 0, w, h);

          var data;
          try {
            data = ctx.getImageData(0, 0, w, h).data;
          } catch (e) {
            return 'dark';
          }

          var sum = 0;
          var count = 0;
          var light = 0;
          var dark = 0;
          for (var i = 0; i < data.length; i += 16) {
            var a = data[i + 3];
            if (a < 28) continue;
            var r = data[i];
            var g = data[i + 1];
            var b = data[i + 2];
            var lum = luminanceOf(r, g, b);
            sum += lum;
            count++;
            if (lum >= 0.62) light++;
            else if (lum <= 0.38) dark++;
          }

          if (!count) return 'dark';

          var avg = sum / count;
          // Light/pale logos need a dark stage; dark/ink logos need a light stage.
          if (avg >= 0.58 || light > dark * 1.25) return 'dark';
          if (avg <= 0.42 || dark > light * 1.15) return 'light';
          return 'dark';
        } catch (e) {
          return 'dark';
        }
      }

      if (logo) {
        var run = function () {
          applyTheme(themeFromLogo(logo));
        };
        if (logo.complete && logo.naturalWidth) run();
        else {
          logo.addEventListener('load', run, { once: true });
          logo.addEventListener('error', function () { applyTheme('dark'); }, { once: true });
        }
      } else {
        applyTheme('dark');
      }

      window.setTimeout(function () {
        window.location.replace(dest);
      }, delay);
    })();
  </script>
</body>
</html>
