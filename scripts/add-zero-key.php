<?php

$p = dirname(__DIR__).'/lang/sw.json';
$sw = json_decode((string) file_get_contents($p), true);
$sw['0'] = '0';
ksort($sw, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents($p, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
echo 'keys='.count($sw)."\n";
