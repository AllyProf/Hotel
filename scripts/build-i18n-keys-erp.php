<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once __DIR__ . '/erp-i18n-swahili.php';
$keys = [];

$paths = [];
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp'));
foreach ($rii as $f) {
    if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
        $paths[] = $f->getPathname();
    }
}

$serviceFiles = glob($root . '/app/Services/Bar/*.php') ?: [];
$serviceFiles[] = $root . '/app/Services/Erp/HousekeepingMaintenanceService.php';
$serviceFiles[] = $root . '/app/Services/AccountsDataService.php';
$serviceFiles[] = $root . '/app/Services/Hr/HotelHrService.php';
$paths = array_merge($paths, $serviceFiles);

foreach ($paths as $path) {
    $c = (string) file_get_contents($path);
    if (preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)*)'\\s*\\)/", $c, $m)) {
        foreach ($m[1] as $raw) {
            $keys[stripcslashes($raw)] = true;
        }
    }
    if (preg_match_all('/__\(\s*"((?:[^"\\\\]|\\\\.)*)"\s*\)/', $c, $m)) {
        foreach ($m[1] as $raw) {
            $keys[stripcslashes($raw)] = true;
        }
    }
}

ksort($keys);
$sw = buildSwahiliMap(array_keys($keys));
$jsonPath = $root . '/storage/app/i18n-keys-erp.json';
file_put_contents($jsonPath, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");

echo 'Keys: ' . count($sw) . PHP_EOL;
echo 'Path: ' . $jsonPath . PHP_EOL;