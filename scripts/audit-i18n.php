<?php

$root = dirname(__DIR__);
$sw = json_decode((string) file_get_contents($root.'/lang/sw.json'), true);
if (! is_array($sw)) {
    fwrite(STDERR, "bad sw.json\n");
    exit(1);
}

$views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/views'));
$keys = [];
$broken = [];
$hardTitles = [];

foreach ($views as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $path = $file->getPathname();
    $rel = str_replace($root.DIRECTORY_SEPARATOR, '', $path);
    $content = (string) file_get_contents($path);

    if (preg_match_all("/__\(\s*'((?:\\\\'|[^'])*)'\s*\)/", $content, $m)) {
        foreach ($m[1] as $k) {
            $keys[stripcslashes($k)] = true;
        }
    }
    if (preg_match_all('/__\(\s*"((?:\\\\"|[^"])*)"\s*\)/', $content, $m)) {
        foreach ($m[1] as $k) {
            $keys[stripcslashes($k)] = true;
        }
    }

    if (preg_match('/__\(\s*__\(/', $content) || preg_match("/__\(\s*\{\{\s*__/", $content)) {
        $broken[] = $rel.' (double wrap)';
    }
    if (preg_match("/@section\('title',\s*'[^']+'\)/", $content)) {
        $hardTitles[] = $rel;
    }
}

$missing = [];
foreach (array_keys($keys) as $k) {
    if (! array_key_exists($k, $sw)) {
        $missing[] = $k;
    }
}

sort($missing);
sort($broken);

echo 'Unique __() string keys in views: '.count($keys)."\n";
echo 'Missing from sw.json: '.count($missing)."\n";
echo 'Broken double-wrap suspects: '.count($broken)."\n";
echo 'Hardcoded titles left: '.count($hardTitles)."\n";

file_put_contents($root.'/storage/app/i18n-missing-keys.json', json_encode($missing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
file_put_contents($root.'/storage/app/i18n-broken.json', json_encode($broken, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");

echo "Wrote storage/app/i18n-missing-keys.json and i18n-broken.json\n";
if ($missing) {
    echo "Sample missing:\n";
    foreach (array_slice($missing, 0, 30) as $k) {
        echo ' - '.$k."\n";
    }
}
if ($broken) {
    echo "Broken files:\n";
    foreach ($broken as $b) {
        echo ' - '.$b."\n";
    }
}
