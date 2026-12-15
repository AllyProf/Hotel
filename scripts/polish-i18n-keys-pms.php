<?php
$path = dirname(__DIR__).'/storage/app/i18n-keys-pms.json';
$data = json_decode(file_get_contents($path), true);

$phrases = [
    'A secure payment link will be sent to the guest. You can also open the link from the Payment column after sending.' =>
        'Kiungo salama cha malipo kitatumwa kwa mgeni. Unaweza pia kufungua kiungo kutoka safu ya Malipo baada ya kutuma.',
    'Accounting' => 'Uhasibu',
    'Action Type' => 'Aina ya kitendo',
    'Add' => 'Ongeza',
    'Add Company' => 'Ongeza kampuni',
    'Add Expense' => 'Ongeza matumizi',
    'Add a company' => 'Ongeza kampuni',
    'Add custom service?' => 'Ongeza huduma maalum?',
    'Add room type' => 'Ongeza aina ya chumba',
    'Add service?' => 'Ongeza huduma?',
    'Address' => 'Anwani',
    'Adjust check-in or check-out. Availability is checked against other bookings before saving.' =>
        'Rekebisha kuingia au kutoka. Upatikanaji huangaliwa dhidi ya uhifadhi mwingine kabla ya kuhifadhi.',
    'Adults' => 'Watu wazima',
    'Adults / children' => 'Watu wazima / watoto',
    'Ageing Report' => 'Ripoti ya umri wa deni',
    'Amount Paid' => 'Kiasi kilicholipwa',
    'Amount Transferred' => 'Kiasi kilichohamishwa',
    'Amount paid:' => 'Kiasi kilicholipwa:',
    'Arrival' => 'Kuwasili',
    'Arrival Report' => 'Ripoti ya wanaowasili',
    'Arrival today' => 'Kuwasili leo',
    'Assign rooms first' => 'Kabidhi vyumba kwanza',
    'Assign group rooms' => 'Kabidhi vyumba vya kikundi',
    '(not on folio)' => '(si kwenye folio)',
    '(optional for walk-in)' => '(si lazima kwa mgeni wa moja kwa moja)',
    '(optional)' => '(si lazima)',
    '# Rooms' => '# Vyumba',
];

foreach ($data as $key => $value) {
    if (isset($phrases[$key])) {
        $data[$key] = $phrases[$key];
    } elseif ($value === $key && preg_match('/^[A-Z]/', $key)) {
        // Keep English technical report names transliterated lightly
        if (str_ends_with($key, ' Report')) {
            $data[$key] = 'Ripoti ya '.str_replace(' Report', '', $key);
        }
    }
}

ksort($data);
file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");

$untranslated = 0;
foreach ($data as $k => $v) {
    if ($k === $v) {
        $untranslated++;
    }
}
echo "Untranslated remaining: $untranslated / ".count($data)."\n";