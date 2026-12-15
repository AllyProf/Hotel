<?php

$root = dirname(__DIR__);
$swPath = $root.'/lang/sw.json';
$missingPath = $root.'/storage/app/i18n-missing-keys.json';

$sw = json_decode((string) file_get_contents($swPath), true);
$missing = json_decode((string) file_get_contents($missingPath), true);

if (! is_array($sw) || ! is_array($missing)) {
    fwrite(STDERR, "bad input\n");
    exit(1);
}

/** Manual quality Swahili for missing UI strings */
$manual = [
    '#Guests' => '#Wageni',
    '#Rooms' => '#Vyumba',
    'Ad / Ch' => 'Mzazi / Mtoto',
    'Add booking' => 'Ongeza uhifadhi',
    'Add to folio' => 'Ongeza kwenye folio',
    'Allow external / walk-in bookings' => 'Ruhusu uhifadhi wa nje / walk-in',
    'Allow walk-in (non guest)' => 'Ruhusu walk-in (si mgeni wa hoteli)',
    'Always complimentary for in-house guests' => 'Daima bila malipo kwa wageni wa ndani',
    'Applies when an in-house guest is selected on the laundry desk' => 'Inatumika wakati mgeni wa ndani anachaguliwa kwenye dawati la uoshaji',
    'Apply to all rows' => 'Tumia kwenye safu zote',
    'Auto post to room folio' => 'Chapisha moja kwa moja kwenye folio ya chumba',
    'Auto post to room folio (in-house)' => 'Chapisha moja kwa moja kwenye folio (wageni wa ndani)',
    'Auto-calculated from settings VAT rate.' => 'Inakokotolewa kiotomatiki kutoka kiwango cha VAT katika mipangilio.',
    'Booking total:' => 'Jumla ya uhifadhi:',
    'Business Segment' => 'Sehemu ya biashara',
    'Capacity' => 'Uwezo',
    'Categories &amp; units' => 'Kategoria na vitengo',
    'Charges &amp; payment' => 'Ada na malipo',
    'Charges are added to the guest folio total and included in the check-out balance.' => 'Ada zinaongezwa kwenye jumla ya folio ya mgeni na zinajumuishwa katika salio la kutoka.',
    'Checkout day' => 'Siku ya kutoka',
    'Closes' => 'Inafunga',
    'Complimentary Booking' => 'Uhifadhi bila malipo',
    'Complimentary for in-house guests' => 'Bila malipo kwa wageni wa ndani',
    'Conference / event confirmation' => 'Uthibitisho wa mkutano / tukio',
    'Conference rates &amp; packages' => 'Bei na vifurushi vya mkutano',
    'Contracted Rate :' => 'Bei ya mkataba:',
    'Curr.' => 'Sarafu',
    'Custom / other' => 'Maalum / nyingine',
    'Day pass / membership' => 'Kipasi cha siku / uanachama',
    'Default currency (TZS / USD)' => 'Sarafu chaguo-msingi (TZS / USD)',
    'Default currency for new rows' => 'Sarafu chaguo-msingi kwa safu mpya',
    'Done by' => 'Imefanywa na',
    'Edit Category' => 'Hariri kategoria',
    'Edit Package' => 'Hariri kifurushi',
    'Editable at front desk' => 'Inaweza kuhaririwa kwenye dawati la mbele',
    'Example: Day Pass · Child · Per person · 15,000 TZS' => 'Mfano: Kipasi cha siku · Mtoto · Kwa kila mtu · 15,000 TZS',
    'Express surcharge' => 'Ada ya haraka',
    'External booking requires phone' => 'Uhifadhi wa nje unahitaji simu',
    'Free pieces (in-house)' => 'Vipande bila malipo (wageni wa ndani)',
    'From catalog (optional)' => 'Kutoka katalogi (si lazima)',
    'Garment / item types' => 'Aina za nguo / vipengele',
    'Gender' => 'Jinsia',
    'Grace period' => 'Kipindi cha neema',
    'Guest Type' => 'Aina ya mgeni',
    'Guest notes' => 'Maelezo ya mgeni',
    'Guest type' => 'Aina ya mgeni',
    'Hours from' => 'Saa kuanzia',
    'Hours to' => 'Saa hadi',
    'ID detail' => 'Maelezo ya kitambulisho',
    'Identity' => 'Utambulisho',
    'Import categories below (Room Hire, Catering, AV Equipment), then add rate rows here.' => 'Ingiza kategoria hapa chini (Kukodisha chumba, Upishi, Vifaa vya AV), kisha ongeza bei hapa.',
    'Import pass categories below (Day Pass, Membership, …), then add rate rows here.' => 'Ingiza kategoria za vipasi hapa chini (Kipasi cha siku, Uanachama, …), kisha ongeza bei hapa.',
    'International' => 'Kimataifa',
    'Invoice Id' => 'Kitambulisho cha ankara',
    'Item Prices' => 'Bei za vipengele',
    'Items per page:' => 'Vipengele kwa ukurasa:',
    'Label (optional)' => 'Lebo (si lazima)',
    'Laundry &amp; services' => 'Uoshaji na huduma',
    'Local' => 'Ndani',
    'Max persons / entry' => 'Idadi kubwa ya watu / kuingia',
    'Name / room' => 'Jina / chumba',
    'New Laundry Ticket' => 'Tiketi mpya ya uoshaji',
    'New conference booking' => 'Uhifadhi mpya wa mkutano',
    'Nights remaining' => 'Usiku zilizobaki',
    'Nights spent' => 'Usiku zilizotumika',
    'No extra services recorded for this stay yet.' => 'Hakuna huduma za ziada zilizorekodiwa kwa makao haya bado.',
    'No rate plans configured yet. Add rooms and rate plans in Settings first.' => 'Hakuna mipango ya bei iliyosanidiwa bado. Ongeza vyumba na mipango ya bei katika Mipangilio kwanza.',
    'Ok' => 'Sawa',
    'On' => 'Washa',
    'Opens' => 'Inafungua',
    'Optional display name' => 'Jina la kuonyesha (si lazima)',
    'Optional notes (color, make, ticket)' => 'Maelezo (rangi, aina, tiketi) — si lazima',
    'Other services (folio)' => 'Huduma nyingine (folio)',
    'Packages' => 'Vifurushi',
    'Pass type' => 'Aina ya kipasi',
    'Pass type…' => 'Aina ya kipasi…',
    'Payment reference / notes' => 'Rejea ya malipo / maelezo',
    'Per day VAT' => 'VAT kwa siku',
    'Photo Id' => 'Kitambulisho chenye picha',
    'Please specify details to send the Payment Link.' => 'Tafadhali bainisha maelezo ili kutuma kiungo cha malipo.',
    'Pool rate plans' => 'Mipango ya bei ya bwawa',
    'Post to room folio' => 'Chapisha kwenye folio ya chumba',
    'Posted' => 'Imechapishwa',
    'Pricing Unit' => 'Kitengo cha bei',
    'Receipt no., M-Pesa ref…' => 'Namba ya risiti, rejea ya M-Pesa…',
    'Reception can mark in-house visit free (when not always free)' => 'Mapokezi yanaweza kuweka ziara ya ndani bila malipo (ikiwa si daima bure)',
    'Record how the external guest paid (method, amount, reference).' => 'Rekodi jinsi mgeni wa nje alivyolipa (njia, kiasi, rejea).',
    'Register pool entry' => 'Sajili kuingia bwawa',
    'Remove booking' => 'Ondoa uhifadhi',
    'Remove row' => 'Ondoa safu',
    'Require plate number' => 'Hitaji namba ya namba',
    'Require room for in-house guests' => 'Hitaji chumba kwa wageni wa ndani',
    'Require room for in-house link' => 'Hitaji chumba kwa kiungo cha ndani',
    'Require vehicle type' => 'Hitaji aina ya gari',
    'Room / package name' => 'Jina la chumba / kifurushi',
    'Search by name, email, or phone' => 'Tafuta kwa jina, barua pepe, au simu',
    'Select Guest' => 'Chagua mgeni',
    'Select option' => 'Chagua chaguo',
    'Send Link' => 'Tuma kiungo',
    'Service' => 'Huduma',
    'Set every row to this currency' => 'Weka safu zote kwa sarafu hii',
    'Settlement account details for payment gateway transfers.' => 'Maelezo ya akaunti ya malipo kwa uhamisho wa languzi la malipo.',
    'Start here.' => 'Anza hapa.',
    'Stay overview' => 'Muhtasari wa kukaa',
    'TZS — TZ Shilling' => 'TZS — Shilingi ya Tanzania',
    'Tax inclusive' => 'Imejumuisha kodi',
    'Tax name' => 'Jina la kodi',
    'This feature is currently enabled.' => 'Kipengele hiki kimewashwa sasa.',
    'Turnaround' => 'Muda wa kugeuza',
    'USD — US Dollar' => 'USD — Dola ya Marekani',
    'VIP Guest' => 'Mgeni VIP',
    'Visible on booking engine' => 'Inaonekana kwenye injini ya uhifadhi',
    'Walk-in requires phone number' => 'Walk-in inahitaji namba ya simu',
    'adult vs child' => 'mzazi dhidi ya mtoto',
    'categories' => 'kategoria',
    'day' => 'siku',
    'default currency' => 'sarafu chaguo-msingi',
    'delegate' => 'mjumbe',
    'e.g. Shirt' => 'mf. Shati',
    'e.g. Spa treatment, minibar' => 'mf. Matibabu ya spa, minibar',
    'e.g. kg, box' => 'mf. kg, sanduku',
    'fixed' => 'isiyobadilika',
    'half-day' => 'nusu siku',
    'hrs' => 'saa',
    'min' => 'dak',
    'per person, hour, day' => 'kwa mtu, saa, siku',
    'units' => 'vitengo',
    'All Postpaid bookings will be sent a Payment Link automatically on their email ID.
          When the payment is made, the details will be recorded in the system automatically.' => 'Uhifadhi wote wa Postpaid utatumwa Kiungo cha Malipo kiotomatiki kwenye barua pepe yao. Malipo yakifanywa, maelezo yatarekodiwa kwenye mfumo kiotomatiki.',
];

$added = 0;
foreach ($missing as $key) {
    if (! is_string($key) || array_key_exists($key, $sw)) {
        continue;
    }

    if (isset($manual[$key])) {
        $sw[$key] = $manual[$key];
    } else {
        // Symbols / codes / placeholders keep same visible form
        $sw[$key] = $key;
    }
    $added++;
}

ksort($sw, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents(
    $swPath,
    json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n"
);

echo "Added {$added} missing keys. Total now: ".count($sw)."\n";
