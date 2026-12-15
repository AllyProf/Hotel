<?php
$root = dirname(__DIR__) . '/resources/views/hotel/erp';
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($it as $f) {
    if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
        continue;
    }
    $c = file_get_contents($f->getPathname());
    if (! str_contains($c, '__(')) {
        echo str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $f->getPathname()) . PHP_EOL;
    }
}