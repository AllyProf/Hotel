<?php
$path = dirname(__DIR__).'/resources/views/hotel/pms/services/show.blade.php';
$s = file_get_contents($path);
$s = str_replace(
    "data-confirm=\"Yes, remove it\"\n                          data-cancel=\"Cancel\">\n                          Remove') }}",
    "data-confirm=\"{{ __('Yes, remove it') }}\"\n                          data-cancel=\"{{ __('Cancel') }}\">\n                          {{ __('Remove') }}",
    $s
);
file_put_contents($path, $s);
echo "ok\n";