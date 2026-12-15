<?php

$p = dirname(__DIR__).'/lang/sw.json';
$sw = json_decode((string) file_get_contents($p), true);

$extra = [
    'You do not have permission to access this page.' => 'Huna ruhusa ya kufikia ukurasa huu.',
    'You do not have permission to access this module.' => 'Huna ruhusa ya kufikia moduli hii.',
    'Only the platform owner can access this area.' => 'Eneo hili linapatikana kwa mmiliki wa jukwaa pekee.',
    'Hotel access only.' => 'Ufikiaji wa hoteli pekee.',
    'No hotel assigned to this account.' => 'Hakuna hoteli iliyopewa akaunti hii.',
    'Only hotel administrators can access this area.' => 'Eneo hili linapatikana kwa wasimamizi wa hoteli pekee.',
    'This feature is not included in your subscription plan.' => 'Kipengele hiki hakijajumuishwa katika mpango wako wa usajili.',
    'Access denied' => 'Ufikiaji umekataliwa',
];

foreach ($extra as $k => $v) {
    $sw[$k] = $v;
}

ksort($sw, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents($p, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
echo 'keys='.count($sw)."\n";
