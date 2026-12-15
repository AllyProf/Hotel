<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp', FilesystemIterator::SKIP_DOTS)
);

$keys = [];
$modified = 0;

foreach ($files as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $path = $file->getPathname();
    $c = file_get_contents($path);
    if ($c === false) {
        continue;
    }
    $orig = $c;

  // Fix nested __ in ?? fallbacks
    $c = preg_replace('/\?\? __\(\'([^\']+)\'\)/', "?? '$1'", $c) ?? $c;
    $c = preg_replace('/\?\? __\("([^"]+)"\)/', '?? "$1"', $c) ?? $c;

  // Fix h1/breadcrumb: {{ $ui['title'] ?? 'X' }} -> {{ __($ui['title'] ?? 'X') }}
    $c = preg_replace(
        '/\{\{\s*\$ui\[\x27title\x27\]\s*\?\?\s*\x27([^\x27]+)\x27\s*\}\}/',
        "{{ __(\$ui['title'] ?? '$1') }}",
        $c
    ) ?? $c;

  // Wrap text after </i> in buttons/links
    $c = preg_replace_callback(
        '/(<i class="fa[^"]*"><\/i>)\s+([A-Za-z][^<\n]+)/',
        function ($m) use (&$keys) {
            $text = trim($m[2]);
            if (str_contains($text, '{{') || str_contains($text, '__(')) {
                return $m[0];
            }
            if (preg_match('/^\(/', $text)) {
                return $m[0];
            }
            $keys[$text] = true;
            $escaped = str_replace("'", "\\'", $text);
            return $m[1] . ' {{ __(\'' . $escaped . '\') }}';
        },
        $c
    ) ?? $c;

    // $ui['x'] ?? 'English' in @php blocks
    $c = preg_replace_callback(
        "/\\\$ui\[['\"][^'\"]+['\"]\]\s*\?\?\s*'([A-Za-z][^']*)'/",
        function ($m) use (&$keys) {
            if (str_contains($m[0], "__('")) {
                return $m[0];
            }
            $keys[$m[1]] = true;
            $esc = str_replace("'", "\\'", $m[1]);

            return str_replace("?? '" . $m[1] . "'", "?? __('{$esc}')", $m[0]);
        },
        $c
    ) ?? $c;

    if ($c !== $orig) {
        file_put_contents($path, $c);
        $modified++;
    }
}

echo "Pass2 modified: {$modified}\n";
echo "New keys in pass2: " . count($keys) . "\n";