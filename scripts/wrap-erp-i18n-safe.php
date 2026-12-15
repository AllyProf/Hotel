<?php

declare(strict_types=1);

require_once __DIR__ . '/erp-i18n-swahili.php';

$root = dirname(__DIR__);
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp', FilesystemIterator::SKIP_DOTS)
);

$keys = [];
$modified = 0;

foreach ($iterator as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $path = $file->getPathname();
    $basename = $file->getFilename();
    if (preg_match('/-(styles?|scripts)\.blade\.php$/i', $basename) && ! preg_match('/respond-scripts/i', $basename)) {
        continue;
    }
    $original = (string) file_get_contents($path);
    $result = safeWrapBlade($original, $keys, $basename);
    if ($result !== $original) {
        file_put_contents($path, $result);
        $modified++;
    }
}

// Targeted label vars only
$labelVars = ['$tabLabel', '$label', '$columnLabel', '$heading', '$emptyText'];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp')) as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $c = (string) file_get_contents($file->getPathname());
    $o = $c;
    foreach ($labelVars as $var) {
        $pattern = '/\{\{\s*' . preg_quote($var, '/') . '\s*\}\}/';
        $c = preg_replace($pattern, '{{ __(' . $var . ') }}', $c) ?? $c;
    }
    $c = preg_replace(
        '/\{\{\s*\$ui\[\'title\'\]\s*\?\?\s*\'([^\']+)\'\s*\}\}/',
        "{{ __(\$ui['title'] ?? '$1') }}",
        $c
    ) ?? $c;
    if ($c !== $o) {
        file_put_contents($file->getPathname(), $c);
    }
}

// Fix nested __ in title fallbacks
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp')) as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $c = (string) file_get_contents($file->getPathname());
    $n = preg_replace("/__\(\\\$ui\['title'\] \?\? __\('([^']+)'\)\)/", "__(\$ui['title'] ?? '$1')", $c);
    if ($n !== $c) {
        file_put_contents($file->getPathname(), $n);
    }
}

// Icon button labels
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp')) as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $c = (string) file_get_contents($file->getPathname());
    $n = preg_replace_callback(
        '/(<i class="fa[^"]*"><\/i>)\s+([A-Za-z][^<{\n]+)/',
        function ($m) use (&$keys) {
            $text = trim($m[2]);
            if (str_contains($text, '{{') || preg_match('/^\(/', $text)) {
                return $m[0];
            }
            $keys[$text] = true;
            $esc = str_replace("'", "\\'", $text);
            return $m[1] . " {{ __('{$esc}') }}";
        },
        $c
    ) ?? $c;
    if ($n !== $c) {
        file_put_contents($file->getPathname(), $n);
    }
}

extractKeysToJson($root, $keys);
echo "Modified: {$modified}\n";
echo 'Keys: ' . count($keys) . "\n";

function extractKeysToJson(string $root, array &$keys): void
{
    $paths = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp')) as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
            $paths[] = $f->getPathname();
        }
    }
    foreach (['Bar/BarCatalogService.php', 'Bar/BarSaleService.php', 'Bar/BarPurchaseListService.php', 'Erp/HousekeepingMaintenanceService.php', 'AccountsDataService.php', 'Hr/HotelHrService.php'] as $rel) {
        $paths[] = $root . '/app/Services/' . $rel;
    }
    foreach ($paths as $path) {
        if (! is_file($path)) {
            continue;
        }
        $c = file_get_contents($path);
        if (preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'\\)/", $c, $m)) {
            foreach ($m[1] as $k) {
                $keys[stripcslashes($k)] = true;
            }
        }
    }
    ksort($keys);
    $sw = buildSwahiliMap(array_keys($keys));
    file_put_contents(
        $root . '/storage/app/i18n-keys-erp.json',
        json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n"
    );
}

function safeWrapBlade(string $content, array &$keys, string $basename): string
{
    $parts = preg_split('/(<style[\s\S]*?<\/style>|<script[\s\S]*?<\/script>)/i', $content, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$content];
    $out = '';
    foreach ($parts as $part) {
        if (preg_match('/^<style/i', $part)) {
            $out .= $part;
            continue;
        }
        if (preg_match('/^<script/i', $part)) {
            $out .= wrapScriptUiStrings($part, $keys);
            continue;
        }
        $out .= safeWrapSegment($part, $keys);
    }
    return $out;
}

function wrapScriptUiStrings(string $script, array &$keys): string
{
    return preg_replace_callback(
        "/\\.text\\(\\s*'([^']{2,})'\\s*\\)/",
        function ($m) use (&$keys) {
            if (! preg_match('/[A-Za-z]{2,}/', $m[1]) || str_contains($m[1], '{{')) {
                return $m[0];
            }
            $keys[$m[1]] = true;
            $esc = str_replace("'", "\\'", $m[1]);
            return ".text(@json(__('{$esc}')))";
        },
        $script
    ) ?? $script;
}

function safeWrapSegment(string $segment, array &$keys): string
{
    if (str_contains($segment, '__(')) {
        // still process unwrapped parts
    }

    $segment = preg_replace_callback(
        "/@section\\(\\s*'title'\\s*,\\s*'([^']+)'\\s*\\)/",
        function ($m) use (&$keys) {
            $keys[$m[1]] = true;
            $e = str_replace("'", "\\'", $m[1]);
            return "@section('title', __('{$e}'))";
        },
        $segment
    ) ?? $segment;

    $segment = preg_replace_callback(
        "/@section\\(\\s*'title'\\s*,\\s*([^)]+)\\)/",
        function ($m) {
            $inner = trim($m[1]);
            if (str_starts_with($inner, '__(')) {
                return $m[0];
            }
            if (preg_match("/^'[^']+'$/", $inner)) {
                return $m[0];
            }
            return "@section('title', __({$inner}))";
        },
        $segment
    ) ?? $segment;

    $segment = preg_replace_callback(
        '/(?<!\$)(placeholder|aria-label|alt)=(["\'])([A-Za-z][^"\']{1,})\2/',
        function ($m) use (&$keys) {
            if (str_contains($m[0], '{{')) {
                return $m[0];
            }
            $keys[$m[3]] = true;
            $e = str_replace("'", "\\'", $m[3]);
            $q = $m[2];
            return $m[1] . '=' . $q . "{{ __('{$e}') }}" . $q;
        },
        $segment
    ) ?? $segment;

    $segment = preg_replace_callback(
        '/\btitle=(["\'])([A-Za-z][A-Za-z0-9 ,.&\/\-]{2,})\1/',
        function ($m) use (&$keys) {
            if (str_contains($m[0], '{{') || str_contains($m[0], '$')) {
                return $m[0];
            }
            $keys[$m[2]] = true;
            $e = str_replace("'", "\\'", $m[2]);
            $q = $m[1];
            return 'title=' . $q . "{{ __('{$e}') }}" . $q;
        },
        $segment
    ) ?? $segment;

    $segment = preg_replace_callback(
        "/(\\$ui\\[[^\\]]+\\]\\s*\\?\\?\\s*)'([A-Za-z][^']{2,})'/",
        function ($m) use (&$keys) {
            $keys[$m[2]] = true;
            $e = str_replace("'", "\\'", $m[2]);
            return $m[1] . "__('{$e}')";
        },
        $segment
    ) ?? $segment;

    $segment = preg_replace_callback(
        '/\{\{\s*\'([A-Za-z][^\']+)\'\s*\}\}/',
        function ($m) use (&$keys) {
            $keys[$m[1]] = true;
            $e = str_replace("'", "\\'", $m[1]);
            return "{{ __('{$e}') }}";
        },
        $segment
    ) ?? $segment;

    $segment = preg_replace_callback(
        '/>([^<]+)</',
        function ($m) use (&$keys) {
            $text = trim($m[1]);
            if ($text === '' || str_contains($text, '{{') || str_contains($text, '__(')) {
                return $m[0];
            }
            if (preg_match('/[\$@]|->|route\(|config\(|session\(|old\(|__\(/', $text)) {
                return $m[0];
            }
            if (! preg_match('/^[A-Za-z][A-Za-z0-9 ,.&\'"\/\-\(\):;]{1,}$/', $text)) {
                return $m[0];
            }
            if (! preg_match('/[A-Za-z]{2,}/', $text)) {
                return $m[0];
            }
            $keys[$text] = true;
            $e = str_replace("'", "\\'", $text);
            return ">{{ __('{$e}') }}<";
        },
        $segment
    ) ?? $segment;

    return $segment;
}