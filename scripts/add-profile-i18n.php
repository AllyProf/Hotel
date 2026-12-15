<?php

$p = dirname(__DIR__).'/lang/sw.json';
$sw = json_decode((string) file_get_contents($p), true);

$extra = [
    'My Profile' => 'Wasifu wangu',
    'View and update your account details' => 'Angalia na sasisha maelezo ya akaunti yako',
    'Account details' => 'Maelezo ya akaunti',
    'Country code' => 'Msimbo wa nchi',
    'Change password' => 'Badilisha nenosiri',
    'Leave password fields blank to keep your current password.' => 'Acha sehemu za nenosiri tupu ili kuweka nenosiri lako la sasa.',
    'Current password' => 'Nenosiri la sasa',
    'New password' => 'Nenosiri jipya',
    'Confirm password' => 'Thibitisha nenosiri',
    'Save profile' => 'Hifadhi wasifu',
    'Profile updated successfully.' => 'Wasifu umesasishwa.',
];

foreach ($extra as $k => $v) {
    $sw[$k] = $v;
}

ksort($sw, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents($p, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
echo 'keys='.count($sw)."\n";
