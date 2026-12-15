<?php

$p = dirname(__DIR__).'/lang/sw.json';
$sw = json_decode((string) file_get_contents($p), true);

$extra = [
    'Bar · Received' => 'Baa · Zilizopokelewa',
    'Edit purchase list' => 'Hariri orodha ya ununuzi',
    'Guest bills' => 'Bili za wageni',
    'Laundry bill' => 'Bili ya uoshaji',
    'Not posted' => 'Haijachapishwa',
    'Pool bill' => 'Bili ya bwawa',
    'Stores · Purchase Orders' => 'Maduka · Maagizo ya ununuzi',
    'Goods received' => 'Bidhaa zilizopokelewa',
    'New purchase list' => 'Orodha mpya ya ununuzi',
];

foreach ($extra as $k => $v) {
    if (! isset($sw[$k]) || $sw[$k] === $k) {
        $sw[$k] = $v;
    }
}

ksort($sw, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents($p, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
echo 'keys='.count($sw)."\n";
