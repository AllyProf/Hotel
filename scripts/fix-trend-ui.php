<?php
$f = dirname(__DIR__) . '/app/Services/HotelAnalyticsService.php';
$c = file_get_contents($f);
$c = str_replace(
    "return config('hotel_analytics.trend_analysis', []);",
    "return \$this->translateHotelPmsUi(config('hotel_analytics.trend_analysis', []));",
    $c
);
file_put_contents($f, $c);
echo "done\n";