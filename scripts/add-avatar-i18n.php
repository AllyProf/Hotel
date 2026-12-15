<?php

$p = dirname(__DIR__).'/lang/sw.json';
$sw = json_decode((string) file_get_contents($p), true);

$extra = [
    'Upload photo' => 'Pakia picha',
    'Change photo' => 'Badilisha picha',
    'Remove photo' => 'Ondoa picha',
    'JPG, PNG, WEBP or GIF · max 2MB' => 'JPG, PNG, WEBP au GIF · upeo 2MB',
    'Profile picture' => 'Picha ya wasifu',
    'Profile picture updated.' => 'Picha ya wasifu imesasishwa.',
    'Profile picture removed.' => 'Picha ya wasifu imeondolewa.',
];

foreach ($extra as $k => $v) {
    $sw[$k] = $v;
}

ksort($sw, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents($p, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
echo 'keys='.count($sw)."\n";
