<?php

$p = dirname(__DIR__).'/lang/sw.json';
$sw = json_decode((string) file_get_contents($p), true);

$extra = [
    'Prime Location' => 'Eneo bora',
    'Quick Links' => 'Viungo vya haraka',
    'Contact Us' => 'Wasiliana nasi',
    'Digital Platforms' => 'Majukwaa ya kidijitali',
    'About us' => 'Kuhusu sisi',
    'Hotel' => 'Hoteli',
    'Contact' => 'Mawasiliano',
    'Home' => 'Nyumbani',
    'All rights reserved.' => 'Haki zote zimehifadhiwa.',
    'Powered By' => 'Imewezeshwa na',
    'Back to top' => 'Rudi juu',
    'Quick contact' => 'Mawasiliano ya haraka',
    'Open map' => 'Fungua ramani',
    'WhatsApp' => 'WhatsApp',
];

foreach ($extra as $k => $v) {
    if (! isset($sw[$k]) || $sw[$k] === $k) {
        $sw[$k] = $v;
    }
}

ksort($sw, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents($p, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
echo 'keys='.count($sw)."\n";
