<?php
$path = dirname(__DIR__).'/resources/views/hotel/pms/check-in/index.blade.php';
$s = file_get_contents($path);
$s = str_replace("Today's Arrivals", '{{ __("Today\'s Arrivals") }}', $s);
$s = str_replace(
    '<div>No arrivals for {{ $date->format(\'d M Y\') }}.</div>',
    '<div>{{ __(\'No arrivals for :date.\', [\'date\' => $date->format(\'d M Y\')]) }}</div>',
    $s
);
$s = str_replace(' }} rooms</span>', ' }} {{ __(\'rooms\') }}</span>', $s);
$s = str_replace(' }} assigned</span>', ' }} {{ __(\'assigned\') }}</span>', $s);
$s = str_replace(
    '<h5 class="modal-title"><i class="fa fa-bed"></i> Assign group rooms</h5>',
    '<h5 class="modal-title"><i class="fa fa-bed"></i> {{ __(\'Assign group rooms\') }}</h5>',
    $s
);
file_put_contents($path, $s);
echo "patched check-in\n";