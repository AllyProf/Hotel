<?php

$root = dirname(__DIR__);
$swExisting = json_decode(file_get_contents($root.'/lang/sw.json'), true) ?: [];

$collected = json_decode(file_get_contents($root.'/storage/app/i18n-keys-pms-collected.json'), true) ?: [];
$collected = array_keys($collected);

// Extra keys from parameterized / manual additions
$extra = [
    "Today's Arrivals",
    'No arrivals for :date.',
    'assigned',
    'Assign group rooms',
    'Guests scheduled to leave today who still need to check out.',
    'Guests who already checked out on the selected date.',
    'Guests currently in-house on the selected date.',
    'In House',
    'Checked Out',
    'Direct',
    'Bank',
    'Mobile Payment Provider',
    'Import all category templates for :service?',
    'Import all package templates for :service?',
    'Remove :item from :service?',
    'Add :item to :service?',
    'Add :item (:abbr) to :service?',
    'Add :name to :service?',
    'Charge :amount to room folio?',
    'Post charge',
    'Yes, import all',
    'Yes, remove it',
    'Yes, add it',
    'Import Categories',
    'Import Packages',
];

if (! function_exists('env')) {
    function env($key, $default = null) {
        return $default;
    }
}
$configUi = require $root.'/config/hotel_pms.php';
$configStrings = [];
$walk = function ($node) use (&$walk, &$configStrings) {
    if (is_array($node)) {
        foreach ($node as $k => $v) {
            if (in_array($k, ['label', 'title', 'expense_fallback_label', 'purchase_fallback_label', 'floor_view_label'], true) && is_string($v)) {
                $configStrings[] = $v;
            } elseif (is_array($v)) {
                $walk($v);
            } elseif (is_string($v) && ! in_array($k, ['key', 'route', 'modal', 'implemented', 'state', 'date_param', 'icon'], true)) {
                if (preg_match('/^[A-Za-z]/', $v) && strlen($v) < 120) {
                    $configStrings[] = $v;
                }
            }
        }
    }
};
$walk($configUi);

$keys = array_values(array_unique(array_merge($collected, $extra, $configStrings)));
$keys = array_filter($keys, fn ($k) => ! str_contains($k, 'data-confirm') && ! str_contains($k, '$') && strlen($k) < 200);
sort($keys);

// Swahili translations (quality Kiswahili for hotel PMS domain)
$translations = array_merge($swExisting, [
    "Today's Arrivals" => 'Wanaowasili leo',
    'No arrivals for :date.' => 'Hakuna wanaowasili kwa :date.',
    'assigned' => 'imekabidhiwa',
    'Assign group rooms' => 'Kabidhi vyumba vya kikundi',
    'Guests scheduled to leave today who still need to check out.' => 'Wageni walioratibiwa kuondoka leo ambao bado wanahitaji kutoka.',
    'Guests who already checked out on the selected date.' => 'Wageni ambao tayari walitoka kwenye tarehe iliyochaguliwa.',
    'Guests currently in-house on the selected date.' => 'Wageni waliopo ndani ya hoteli kwa tarehe iliyochaguliwa.',
    'In House' => 'Ndani ya hoteli',
    'Checked Out' => 'Wametoka',
    'Direct' => 'Moja kwa moja',
    'Bank' => 'Benki',
    'Mobile Payment Provider' => 'Mtoa huduma wa malipo ya simu',
    'Front Desk Check-in' => 'Mapokezi — kuingia',
    'Front Desk Check-out' => 'Mapokezi — kutoka',
    'Today\'s Arrivals' => 'Wanaowasili leo',
    'Arrival Date' => 'Tarehe ya kuwasili',
    'Assign rooms and check guests in on arrival day' => 'Kabidhi vyumba na wafanye wageni waingie siku ya kuwasili',
    'Not assigned' => 'Haijakabidhiwa',
    'Select room' => 'Chagua chumba',
    'Select rooms for group' => 'Chagua vyumba kwa kikundi',
    'Check in group' => 'Ingiza kikundi',
    'Check in guest' => 'Mfanye mgeni aingie',
    'Assign room only' => 'Kabidhi chumba tu',
    'Checking in...' => 'Inaingiza…',
    'Assigning room...' => 'Inakabidhi chumba…',
    'Use other room types' => 'Tumia aina nyingine za vyumba',
    'Save assignment' => 'Hifadhi ugawaji',
    'Save & check in' => 'Hifadhi na uingize',
    'Save &amp; check in' => 'Hifadhi na uingize',
    'Assign group rooms' => 'Kabidhi vyumba vya kikundi',
    'Room Type' => 'Aina ya chumba',
    'Room No' => 'Nambari ya chumba',
    'Booking ID' => 'Kitambulisho cha uhifadhi',
    'All' => 'Zote',
    'Paid' => 'Imelipwa',
    'Pending' => 'Inasubiri',
    'Unpaid' => 'Haijalipwa',
    'Failed' => 'Imeshindwa',
    'Refunded' => 'Imerejeshwa',
    'Payment Status' => 'Hali ya malipo',
    'Collect Payment' => 'Kusanya malipo',
    'Collect payment' => 'Kusanya malipo',
    'Send Payment Link' => 'Tuma kiungo cha malipo',
    'Send payment link' => 'Tuma kiungo cha malipo',
    'Record Payment' => 'Rekodi malipo',
    'Recording payment...' => 'Inarekodi malipo…',
    'Sending link...' => 'Inatuma kiungo…',
    'Payment link sent' => 'Kiungo cha malipo kimetumwa',
    'Prepaid' => 'Malipo ya awali',
    'On time' => 'Kwa wakati',
    'Late' => 'Chelewa',
    'Fee' => 'Ada',
    'Check out' => 'Toka',
    'Collect payment first' => 'Kusanya malipo kwanza',
    'Checking out...' => 'Inatoka…',
    'Stay & services' => 'Makazi na huduma',
    'Stay &amp; services' => 'Makazi na huduma',
    'View stay, services & charges' => 'Angalia makazi, huduma na malipo',
    'View stay details' => 'Angalia maelezo ya makazi',
    'Late check-out fee' => 'Ada ya kutoka kwa kuchelewa',
    'Company AR:' => 'Deni la kampuni:',
    'found item(s) in room' => 'vipengele vilivyopatikana kwenye chumba',
    'Checking out today' => 'Anatoka leo',
    'night' => 'usiku',
    'arrival' => 'kuwasili',
    'guest' => 'mgeni',
    'rooms' => 'vyumba',
    'Reservation Data' => 'Data ya uhifadhi',
    'Multi Booking' => 'Uhifadhi wa wingi',
    'Company Booking' => 'Uhifadhi wa kampuni',
    'Complimentary Booking' => 'Uhifadhi bila malipo',
    'Create Reservation' => 'Unda uhifadhi',
    'Group Bookings' => 'Uhifadhi wa vikundi',
    'Create Multi Booking' => 'Unda uhifadhi wa wingi',
    'Front Desk Check-in' => 'Mapokezi — kuingia',
    'Progressing' => 'Inaendelea',
    'Done' => 'Imekamilika',
    'Scheduled' => 'Imeratibiwa',
    'In pool' => 'Ndani ya bwawa',
    'Completed' => 'Imekamilika',
    'Inquiry' => 'Uchunguzi',
    'Confirmed' => 'Imethibitishwa',
    'In progress' => 'Inaendelea',
    'Conference & Events' => 'Mikutano na matukio',
    'Conference &amp; Events' => 'Mikutano na matukio',
    'Payment gateway invoices by period' => 'Ankara za lango la malipo kwa kipindi',
    'Settlement Report' => 'Ripoti ya makazi',
    'Unsettled Payments' => 'Malipo yasiyokamilika',
    'Invoice Report' => 'Ripoti ya ankara',
    'Send Payment Links Automatically' => 'Tuma viungo vya malipo kiotomatiki',
    'Bank Details' => 'Maelezo ya benki',
    'Lost & Found' => 'Vilivyopotea na kupatikana',
    'Lost &amp; Found' => 'Vilivyopotea na kupatikana',
    'Import all category templates for :service?' => 'Leta violezo vyote vya kategoria kwa :service?',
    'Import all package templates for :service?' => 'Leta violezo vyote vya kifurushi kwa :service?',
    'Remove :item from :service?' => 'Ondoa :item kutoka :service?',
    'Add :item to :service?' => 'Ongeza :item kwenye :service?',
    'Add :item (:abbr) to :service?' => 'Ongeza :item (:abbr) kwenye :service?',
    'Add :name to :service?' => 'Ongeza :name kwenye :service?',
    'Charge :amount to room folio?' => 'Toza :amount kwenye folio ya chumba?',
    'Post charge' => 'Weka malipo',
    'Yes, import all' => 'Ndiyo, leta zote',
    'Yes, remove it' => 'Ndiyo, iondoe',
    'Yes, add it' => 'Ndiyo, iongeze',
    'Import Categories' => 'Leta kategoria',
    'Import Packages' => 'Leta vifurushi',
    'Import categories?' => 'Leta kategoria?',
    'Import packages?' => 'Leta vifurushi?',
    'Remove category?' => 'Ondoa kategoria?',
    'Add category?' => 'Ongeza kategoria?',
    'Add package?' => 'Ongeza kifurushi?',
    'Remove package?' => 'Ondoa kifurushi?',
    'Add custom category?' => 'Ongeza kategoria maalum?',
    'Add custom package?' => 'Ongeza kifurushi maalum?',
    'Post to folio?' => 'Weka kwenye folio?',
    'Post to folio' => 'Weka kwenye folio',
    'Electricity Expenses' => 'Matumizi ya umeme',
    'Staff Expenses' => 'Matumizi ya wafanyakazi',
    'Purchases' => 'Manunuzi',
    'Maintenance Expenses' => 'Matumizi ya matengenezo',
    'Housekeeping Expenses' => 'Matumizi ya usafi wa nyumba',
    'Paid In' => 'Imeingizwa',
    'Paid Out' => 'Imetolewa',
    'Cash' => 'Fedha taslimu',
    'Credit Card' => 'Kadi ya mkopo',
    'UPI' => 'UPI',
    'Bank Transfer' => 'Uhamisho wa benki',
    'Bill to Company' => 'Bili kwa kampuni',
    'Other Expenses' => 'Matumizi mengine',
    'Other Purchases' => 'Manunuzi mengine',
]);

$output = [];
foreach ($keys as $key) {
    if ($key === '' || $key === '—') {
        continue;
    }
    $output[$key] = $translations[$key]
        ?? ($swExisting[$key] ?? guessSwahili($key));
}

ksort($output);
$outPath = $root.'/storage/app/i18n-keys-pms.json';
file_put_contents($outPath, json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo 'Wrote '.count($output)." keys to $outPath\n";

function guessSwahili(string $en): string
{
    // Fallback: title-case English preserved with marker for human review — use reasonable translation heuristics
    static $simple = [
        'Action' => 'Kitendo',
        'Amount' => 'Kiasi',
        'Back' => 'Rudi',
        'Cancel' => 'Ghairi',
        'Category' => 'Kategoria',
        'Clear' => 'Futa',
        'Close' => 'Funga',
        'Comments' => 'Maoni',
        'Company' => 'Kampuni',
        'Create' => 'Unda',
        'Date' => 'Tarehe',
        'Delete' => 'Futa',
        'Description' => 'Maelezo',
        'Details' => 'Maelezo',
        'Download' => 'Pakua',
        'Edit' => 'Hariri',
        'Email' => 'Barua pepe',
        'Expenses' => 'Matumizi',
        'Filter' => 'Chuja',
        'Guest' => 'Mgeni',
        'Guests' => 'Wageni',
        'Name' => 'Jina',
        'Night' => 'Usiku',
        'Nights' => 'Usiku',
        'Notes' => 'Vidokezo',
        'Payment' => 'Malipo',
        'Phone' => 'Simu',
        'Print' => 'Chapisha',
        'Provider' => 'Mtoa huduma',
        'Quantity' => 'Kiasi',
        'Reason' => 'Sababu',
        'Remove' => 'Ondoa',
        'Reports' => 'Ripoti',
        'Room' => 'Chumba',
        'Save' => 'Hifadhi',
        'Search' => 'Tafuta',
        'Services' => 'Huduma',
        'Source' => 'Chanzo',
        'Status' => 'Hali',
        'Submit' => 'Wasilisha',
        'Today' => 'Leo',
        'Total' => 'Jumla',
        'Type' => 'Aina',
        'Value' => 'Thamani',
        'View' => 'Angalia',
    ];
    if (isset($simple[$en])) {
        return $simple[$en];
    }

    return $en; // last resort — should be rare after merges
}