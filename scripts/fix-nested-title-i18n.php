<?php
$root = dirname(__DIR__) . '/resources/views/hotel/erp';
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$n = 0;
foreach ($rii as $f) {
    if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
        continue;
    }
    $c = file_get_contents($f->getPathname());
    $n2 = preg_replace(
        "/__\(\\\$ui\['title'\] \?\? __\('([^']+)'\)\)/",
        '__($ui[\'title\'] ?? \'$1\')',
        $c
    );
    if ($n2 !== $c) {
        file_put_contents($f->getPathname(), $n2);
        $n++;
    }
}
echo "Fixed nested title: {$n}\n";