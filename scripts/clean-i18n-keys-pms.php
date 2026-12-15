<?php
$path = dirname(__DIR__).'/storage/app/i18n-keys-pms.json';
$data = json_decode(file_get_contents($path), true);

$remove = [
    'departure_report', 'fa-bed', 'fa-check', 'fa-check-circle', 'fa-gift', 'fa-sign-out', 'fa-star-o', 'fa-user', 'fa-wrench',
    'reservation) }}\" class=\"btn btn-sv-edit mt-2\">View reservation',
    '+',
    'Ad / Ch',
];

$complete = [
    'Departures' => 'Wanaoondoka',
    'Back to list' => 'Rudi kwenye orodha',
    'Back to stay' => 'Rudi kwenye makao',
    'Back to ticket' => 'Rudi kwenye tiketi',
    'Balance' => 'Salio',
    'Bill To' => 'Lipia kwa',
    'Booked By' => 'Imehifadhiwa na',
    'Booked On' => 'Imehifadhiwa tarehe',
    'Booking' => 'Uhifadhi',
    'Booking ID, guest, source' => 'Kitambulisho cha uhifadhi, mgeni, chanzo',
    'Booking ID:' => 'Kitambulisho cha uhifadhi:',
    'Booking Id' => 'Kitambulisho cha uhifadhi',
    'Booking Id:' => 'Kitambulisho cha uhifadhi:',
    'By %' => 'Kwa %',
    'By amount' => 'Kwa kiasi',
    'Cancelled' => 'Imefutwa',
    'Cancelled Reports' => 'Ripoti za kufutwa',
    'Changed By' => 'Ilibadilishwa na',
    'Charge by' => 'Toza kwa',
    'Check in' => 'Ingia',
    'Check out guest' => 'Mfanye mgeni atoke',
    'Check in to pool' => 'Ingia kwenye bwawa',
    'CheckIn' => 'Kuingia',
    'CheckOut' => 'Kutoka',
    'Checkin' => 'Kuingia',
    'Checkout' => 'Kutoka',
    'Checkout today' => 'Anatoka leo',
    'Children' => 'Watoto',
    'City' => 'Jiji',
    'City Ledger' => 'Daftari la jiji',
    'Audit' => 'Ukaguzi',
    'Audit trail for inventory sync, payments, and room actions' => 'Kumbukumbu ya usawazishaji wa hesabu, malipo, na vitendo vya vyumba',
    'Conference / event confirmation' => 'Uthibitisho wa mkutano / tukio',
    'Configure packages' => 'Sanidi vifurushi',
    'Configure rate plans' => 'Sanidi mipango ya bei',
    'Confirmation ID' => 'Kitambulisho cha uthibitisho',
    'Contact Email' => 'Barua pepe ya mwasiliani',
    'Contact Person' => 'Mtu wa mawasiliano',
    'Contact Person (Company Leader)' => 'Mtu wa mawasiliano (kiongozi wa kampuni)',
    'Contact Phone' => 'Simu ya mawasiliano',
    'Contracted Rates' => 'Bei za mkataba',
    'Contracted rates' => 'Bei za mkataba',
    'Corporate accounts, billing, and contracted rates' => 'Akaunti za kampuni, bili, na bei za mkataba',
    'Country' => 'Nchi',
    'Country code' => 'Msimbo wa nchi',
    'Country code + local number (walk-in).' => 'Msimbo wa nchi + nambari ya ndani (mgeni wa moja kwa moja).',
    'Create ticket' => 'Unda tiketi',
    'Custom' => 'Maalum',
    'Custom category' => 'Kategoria maalum',
    'Customer Name' => 'Jina la mteja',
    'Daily rate' => 'Bei ya kila siku',
    'Dates' => 'Tarehe',
    'Delegates' => 'Wajumbe',
    'Delete entry?' => 'Futa ingizo?',
    'Deposit' => 'Amana',
    'Discount' => 'Punguzo',
    'Discount Value' => 'Thamani ya punguzo',
    'Discount Reports' => 'Ripoti za punguzo',
    'Download sample template' => 'Pakua kiolezo cha mfano',
    'End' => 'Mwisho',
    'End Date' => 'Tarehe ya mwisho',
    'End Date:' => 'Tarehe ya mwisho:',
    'Enter Guest Name' => 'Weka jina la mgeni',
    'Enter email' => 'Weka barua pepe',
    'Entered' => 'Imeingia',
    'Entry' => 'Ingizo',
    'Estimated total' => 'Jumla inayokadiriwa',
    'Event' => 'Tukio',
    'Events desk' => 'Dawati la matukio',
    'Exited' => 'Imetoka',
    'Expense Date' => 'Tarehe ya matumizi',
    'Express' => 'Haraka',
    'External / walk-in' => 'Nje / mgeni wa moja kwa moja',
    'Female' => 'Mke',
    'Filter By:' => 'Chuja kwa:',
    'First page' => 'Ukurasa wa kwanza',
    'Folio' => 'Folio',
    'Folio No' => 'Nambari ya folio',
    'Free' => 'Bure',
    'From Date' => 'Kutoka tarehe',
    'From Date:' => 'Kutoka tarehe:',
    'From Month:' => 'Kutoka mwezi:',
    'Front Office' => 'Ofisi ya mbele',
    'GUEST FOLIO & SERVICE BILLS' => 'FOLIO YA MGENI NA BILI ZA HUDUMA',
    'GUEST FOLIO &amp; SERVICE BILLS' => 'FOLIO YA MGENI NA BILI ZA HUDUMA',
    'Groups' => 'Vikundi',
    'Guest profiles aggregated from reservations' => 'Wasifu wa wageni waliokusanywa kutoka uhifadhi',
    'Guests appear here when their check-in date matches the selected date and they are not yet checked in.' =>
        'Wageni huonekana hapa tarehe yao ya kuingia inapolingana na tarehe iliyochaguliwa na bado hawajaingia.',
    'Swimming' => 'Kuogelea',
    'When' => 'Lini',
    'Package' => 'Kifurushi',
    'Paid' => 'Imelipwa',
];

foreach ($remove as $k) {
    unset($data[$k]);
}

foreach ($data as $key => $value) {
    if (isset($complete[$key])) {
        $data[$key] = $complete[$key];
    } elseif ($value === $key && str_ends_with($key, ' Report')) {
        $base = str_replace(' Report', '', $key);
        $data[$key] = 'Ripoti ya '.$base;
    }
}

ksort($data);
file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo 'Keys after clean: '.count($data)."\n";