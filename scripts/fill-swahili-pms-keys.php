<?php

$dictPath = __DIR__.'/sw-pms-dictionary.php';
$dict = is_file($dictPath) ? require $dictPath : [];

$jsonPath = dirname(__DIR__).'/storage/app/i18n-keys-pms.json';
$data = json_decode(file_get_contents($jsonPath), true);

$wordMap = [
    'Back' => 'Rudi',
    'list' => 'orodha',
    'stay' => 'makao',
    'ticket' => 'tiketi',
    'Balance' => 'Salio',
    'Bill To' => 'Lipia kwa',
    'Booked By' => 'Imehifadhiwa na',
    'Booked On' => 'Imehifadhiwa tarehe',
    'Booking' => 'Uhifadhi',
    'By' => 'Kwa',
    'amount' => 'kiasi',
    'Cancelled' => 'Imefutwa',
    'Changed By' => 'Ilibadilishwa na',
    'Charge by' => 'Toza kwa',
    'Check in' => 'Ingia',
    'Check out guest' => 'Mfanye mgeni atoke',
    'Check in to pool' => 'Ingia kwenye bwawa',
    'Checkout' => 'Kutoka',
    'today' => 'leo',
    'Children' => 'Watoto',
    'City' => 'Jiji',
    'Ledger' => 'Daftari',
    'Coming soon' => 'Inakuja hivi karibuni',
    'Audit' => 'Ukaguzi',
    'Configure packages' => 'Sanidi vifurushi',
    'Configure rate plans' => 'Sanidi mipango ya bei',
    'Conference / event confirmation' => 'Uthibitisho wa mkutano / tukio',
    'Event' => 'Tukio',
    'Hotel' => 'Hoteli',
];

foreach ($data as $key => $value) {
    if (isset($dict[$key])) {
        $data[$key] = $dict[$key];
    } elseif ($key === $value && isset($wordMap[$key])) {
        $data[$key] = $wordMap[$key];
    } elseif ($key === $value && str_starts_with($key, 'Back to ')) {
        $tail = substr($key, 8);
        $data[$key] = 'Rudi kwenye '.$tail; // partial
    }
}

foreach ($dict as $k => $v) {
    $data[$k] = $v;
}

ksort($data);
file_put_contents($jsonPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");

$left = 0;
foreach ($data as $k => $v) {
    if ($k === $v) {
        $left++;
    }
}
echo "Remaining identical: $left\n";