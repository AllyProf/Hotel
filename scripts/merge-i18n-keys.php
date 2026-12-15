<?php

$files = [
    'lang/sw.json',
    'storage/app/i18n-keys-pms.json',
    'storage/app/i18n-keys-erp.json',
    'storage/app/i18n-keys-ops.json',
    'storage/app/i18n-keys-admin.json',
];

$merged = [];

foreach ($files as $f) {
    if (! is_file($f)) {
        fwrite(STDERR, "MISSING {$f}\n");
        continue;
    }

    $data = json_decode((string) file_get_contents($f), true);
    if (! is_array($data)) {
        fwrite(STDERR, "BAD JSON {$f}\n");
        continue;
    }

    echo $f.': '.count($data)." keys\n";

    foreach ($data as $k => $v) {
        if (! is_string($k) || ! is_string($v)) {
            continue;
        }

        $k = trim($k);
        $v = trim($v);
        if ($k === '' || $v === '') {
            continue;
        }

        if (! isset($merged[$k])) {
            $merged[$k] = $v;
        } elseif ($merged[$k] === $k && $v !== $k) {
            $merged[$k] = $v;
        }
    }
}

ksort($merged, SORT_NATURAL | SORT_FLAG_CASE);

$out = json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($out === false) {
    fwrite(STDERR, "encode fail\n");
    exit(1);
}

file_put_contents('lang/sw.json', $out."\n");
echo 'MERGED: '.count($merged)." keys into lang/sw.json\n";
