<?php

/**
 * One-off: wrap visible English in hotel/pms Blade views with __().
 * Skips stay-view, room-view, and *-styles* partials.
 */

$root = dirname(__DIR__);
$viewsDir = $root.'/resources/views/hotel/pms';

$skipFiles = [
    'stay-view.blade.php',
    'room-view.blade.php',
];

$modified = [];
$keys = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($viewsDir, FilesystemIterator::SKIP_DOTS)
);

/** @var SplFileInfo $file */
foreach ($iterator as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }

    $basename = $file->getFilename();
    if (in_array($basename, $skipFiles, true)) {
        continue;
    }
    if (preg_match('/_-styles\.blade\.php$/', $basename)) {
        continue;
    }

    $path = $file->getPathname();
    $rel = str_replace('\\', '/', substr($path, strlen($root) + 1));
    $original = file_get_contents($path);
    $content = transformBladeFile($original, $keys);

    if ($content !== $original) {
        file_put_contents($path, $content);
        $modified[] = $rel;
    }
}

sort($modified);
sort($keys);

echo 'Modified '.count($modified)." files\n";
foreach ($modified as $m) {
    echo "  $m\n";
}

$keysPath = $root.'/storage/app/i18n-keys-pms-collected.json';
file_put_contents($keysPath, json_encode(array_fill_keys($keys, ''), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo "\nCollected ".count($keys)." keys to $keysPath\n";

function transformBladeFile(string $content, array &$keys): string
{
  // Remove entire style/script push blocks and inline <style> blocks from translation pass copy
    $work = $content;

  // Temporarily replace skipped regions with placeholders
    $placeholders = [];
    $i = 0;

    $work = preg_replace_callback(
        '/@push\([\'"]styles[\'"]\).*?@endpush/is',
        function ($m) use (&$placeholders, &$i) {
            $key = "___SKIP_BLOCK_{$i}___";
            $placeholders[$key] = $m[0];
            $i++;

            return $key;
        },
        $work
    );

    $work = preg_replace_callback(
        '/@push\([\'"]scripts[\'"]\).*?@endpush/is',
        function ($m) use (&$placeholders, &$i) {
            $key = "___SKIP_BLOCK_{$i}___";
            $placeholders[$key] = $m[0];
            $i++;

            return $key;
        },
        $work
    );

    $work = transformSegment($work, $keys);

    foreach ($placeholders as $key => $block) {
        $work = str_replace($key, $block, $work);
    }

    return $work;
}

function transformSegment(string $segment, array &$keys): string
{
    if (trim($segment) === '') {
        return $segment;
    }

  // Skip if already wrapped
    if (preg_match("/__\('[^']+'\)/", $segment) && ! preg_match('/<[a-z]+[^>]*>[^<{]+</i', $segment)) {
      // still may need more
    }

    $segment = preg_replace_callback(
        "/@section\(\s*'title'\s*,\s*'([^']+)'\s*\)/",
        function ($m) use (&$keys) {
            if (str_contains($m[0], '__(')) {
                return $m[0];
            }
            addKey($keys, $m[1]);

            return "@section('title', __('".$m[1]."'))";
        },
        $segment
    );

    $segment = preg_replace_callback(
        "/(\\\$ui\['title'\]\s*\?\?\s*)'([^']+)'/",
        function ($m) use (&$keys) {
            addKey($keys, $m[2]);

            return $m[1]."__('".$m[2]."')";
        },
        $segment
    );

    $segment = preg_replace_callback(
        "/(\\\$tabTitle\s*=\s*match[^;]+default\s*=>\s*)'([^']+)'/",
        function ($m) use (&$keys) {
            addKey($keys, $m[2]);

            return $m[1]."__(".$m[2].")";
        },
        $segment
    );

    // fix: default => __('Departures') needs quotes
    $segment = preg_replace_callback(
        "/(default\s*=>\s*)'([^']+)'(\s*;)/",
        function ($m) use (&$keys) {
            if (str_contains($m[0], '__(')) {
                return $m[0];
            }
            addKey($keys, $m[2]);

            return $m[1]."__('".$m[2]."')".$m[3];
        },
        $segment
    );

    foreach (['title', 'aria-label', 'placeholder', 'data-loader-text'] as $attr) {
        $segment = preg_replace_callback(
            '/'.$attr.'="([^"]+)"/',
            function ($m) use (&$keys, $attr) {
                if (str_contains($m[0], '__(')) {
                    return $m[0];
                }
                $val = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
                if (shouldSkipAttrValue($val)) {
                    return $m[0];
                }
                addKey($keys, $val);

                return $attr.'="{{ __(\''.str_replace("'", "\\'", $val).'\') }}"';
            },
            $segment
        );
    }

    foreach (['th', 'label', 'h1', 'h2', 'h3', 'h5', 'option', 'button', 'small', 'strong'] as $tag) {
        $segment = preg_replace_callback(
            '/<'.$tag.'([^>]*)>([^<{@]+)<\/'.$tag.'>/',
            function ($m) use (&$keys, $tag) {
                if (str_contains($m[2], '__(') || str_contains($m[2], '{{')) {
                    return $m[0];
                }
                $text = trim(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
                if ($text === '' || shouldSkipText($text)) {
                    return $m[0];
                }
                addKey($keys, $text);

                return '<'.$tag.$m[1].'>{{ __(\''.str_replace("'", "\\'", $text).'\') }}</'.$tag.'>';
            },
            $segment
        );
    }

    // Breadcrumb plain text li
    $segment = preg_replace_callback(
        '/<li class="breadcrumb-item">([^<{@]+)<\/li>/',
        function ($m) use (&$keys) {
            $text = trim($m[1]);
            if ($text === '' || shouldSkipText($text) || str_contains($text, '__(')) {
                return $m[0];
            }
            addKey($keys, $text);

            return '<li class="breadcrumb-item">{{ __(\''.str_replace("'", "\\'", $text).'\') }}</li>';
        },
        $segment
    );

    // h1 with blade inside: {{ $ui['title'] ?? 'Guests' }}
    $segment = preg_replace_callback(
        "/(\\\{\\\{\s*\\\$ui\['title'\]\s*\?\?\s*)'([^']+)'(\s*\\\}\})/",
        function ($m) use (&$keys) {
            addKey($keys, $m[2]);

            return $m[1]."__('".$m[2]."')".$m[3];
        },
        $segment
    );

    // Str::plural('arrival'...)
    $segment = preg_replace_callback(
        "/Str::plural\(\s*'([^']+)'/",
        function ($m) use (&$keys) {
            addKey($keys, $m[1]);

            return "Str::plural(__('".$m[1]."')";
        },
        $segment
    );

    // Plain <p> without blade
    $segment = preg_replace_callback(
        '/<p([^>]*)>([^<{@][^<]{4,200})<\/p>/',
        function ($m) use (&$keys) {
            if (str_contains($m[2], '{{') || str_contains($m[2], '__(')) {
                return $m[0];
            }
            $text = trim($m[2]);
            if (shouldSkipText($text)) {
                return $m[0];
            }
            addKey($keys, $text);

            return '<p'.$m[1].'>{{ __(\''.str_replace("'", "\\'", $text).'\') }}</p>';
        },
        $segment
    );

    // <a href="route...">Text</a>
    $segment = preg_replace_callback(
        '/<a([^>]+)>([A-Za-z][^<{]{1,80})<\/a>/',
        function ($m) use (&$keys) {
            if (str_contains($m[2], '{{') || str_contains($m[2], '__(')) {
                return $m[0];
            }
            $text = trim($m[2]);
            if (shouldSkipText($text)) {
                return $m[0];
            }
            addKey($keys, $text);

            return '<a'.$m[1].'>{{ __(\''.str_replace("'", "\\'", $text).'\') }}</a>';
        },
        $segment
    );

    // <span class="...">Not assigned</span>
    $segment = preg_replace_callback(
        '/<span([^>]*class="[^"]*")>([^<{@][^<]{1,80})<\/span>/',
        function ($m) use (&$keys) {
            if (str_contains($m[2], '{{') || str_contains($m[2], '__(')) {
                return $m[0];
            }
            $text = trim($m[2]);
            if (shouldSkipText($text)) {
                return $m[0];
            }
            addKey($keys, $text);

            return '<span'.$m[1].'>{{ __(\''.str_replace("'", "\\'", $text).'\') }}</span>';
        },
        $segment
    );

    return $segment;
}

function addKey(array &$keys, string $key): void
{
    $key = trim($key);
    if ($key === '' || shouldSkipText($key)) {
        return;
    }
    if (! in_array($key, $keys, true)) {
        $keys[] = $key;
    }
}

function shouldSkipText(string $text): bool
{
    if (preg_match('/^\s*$/', $text)) {
        return true;
    }
    if (preg_match('/^[\d\s\.\,\/\:\-\·\×\&\#;]+$/u', $text)) {
        return true;
    }
    if (str_contains($text, '{{') || str_contains($text, '@') || str_contains($text, '<?')) {
        return true;
    }
    if (in_array($text, ['—', '&times;', '·', 'PMS'], true)) {
        return false; // PMS should translate
    }

    return false;
}

function shouldSkipAttrValue(string $val): bool
{
    if (str_contains($val, '{{') || str_contains($val, '$')) {
        return true;
    }

    return shouldSkipText($val);
}