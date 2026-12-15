<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$dirs = [
    'resources/views/hotel/channel-manager',
    'resources/views/hotel/booking-engine',
    'resources/views/hotel/analytics',
    'resources/views/hotel/settings',
    'resources/views/hotel/staff',
    'resources/views/hotel/rooms',
    'resources/views/hotel/roles',
    'resources/views/hotel/branches',
    'resources/views/hotel/invoices',
    'resources/views/hotel/partials',
];

$keys = [];
$modified = 0;

foreach ($dirs as $relDir) {
    $absDir = $root . '/' . str_replace('\\', '/', $relDir);
    if (! is_dir($absDir)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($absDir));
    foreach ($iterator as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        $path = $file->getPathname();
        $content = file_get_contents($path);
        if (str_contains($content, "__(") || str_contains($content, "__('")) {
            $modified++;
        }
        if (preg_match_all("/__\\(\\s*'((?:\\\\'|[^'])*)'/", $content, $m1)) {
            foreach ($m1[1] as $k) {
                $keys[str_replace("\\'", "'", $k)] = true;
            }
        }
        if (preg_match_all('/__\(\s*"((?:\\\\"|[^"])*)"/', $content, $m2)) {
            foreach ($m2[1] as $k) {
                $keys[str_replace('\\"', '"', $k)] = true;
            }
        }
    }
}

$hotelAnalytics = require $root . '/config/hotel_analytics.php';
$configStrings = [
    require $root . '/config/hotel_booking_engine.php',
    $hotelAnalytics['hotel_performance'] ?? [],
    $hotelAnalytics['daily_report'] ?? [],
    $hotelAnalytics['trend_analysis'] ?? [],
    $hotelAnalytics['dynamic_pricing'] ?? [],
    $hotelAnalytics['pickup_report'] ?? [],
    require $root . '/config/hotel_saas_invoices.php',
];

foreach ($configStrings as $cfg) {
    collectUiStrings($cfg, $keys);
}

$swPath = $root . '/lang/sw.json';
$sw = is_file($swPath) ? json_decode((string) file_get_contents($swPath), true) : [];
if (! is_array($sw)) {
    $sw = [];
}

$extraSw = extraSwahili();

$out = [];
foreach (array_keys($keys) as $key) {
    if (! is_string($key) || $key === '') {
        continue;
    }
    $out[$key] = $sw[$key] ?? $extraSw[$key] ?? guessSwahili($key);
}
ksort($out);

$jsonPath = $root . '/storage/app/i18n-keys-ops.json';
file_put_contents($jsonPath, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");

echo "Blade files with __(): {$modified}\n";
echo 'Keys: ' . count($out) . "\n";
echo $jsonPath . "\n";

/** @param  array<string, true>  $keys */
function collectUiStrings(mixed $node, array &$keys): void
{
    if (is_string($node)) {
        if (preg_match('/[A-Za-z]{2,}/', $node) && ! preg_match('/^\d+$/', $node)) {
            $keys[$node] = true;
        }

        return;
    }
    if (is_int($node) || is_float($node)) {
        return;
    }
    if (! is_array($node)) {
        return;
    }
  foreach ($node as $key => $value) {
        if (in_array($key, ['key', 'route', 'route_is', 'badge', 'base_url', 'cache_seconds', 'poll_interval_seconds', 'card_icons'], true)) {
            continue;
        }
        collectUiStrings($value, $keys);
    }
}

/** @return array<string, string> */
function extraSwahili(): array
{
    return json_decode(<<<'JSON'
{
    "Manage team members and their access": "Simamia wanachama wa timu na ufikiaji wao",
    "All Staff": "Wafanyakazi wote",
    "Add Staff": "Ongeza mfanyakazi",
    "Remove staff?": "Ondoa mfanyakazi?",
    "This will remove :name from your team.": "Hii itaondoa :name kutoka kwa timu yako.",
    "No staff yet.": "Hakuna wafanyakazi bado.",
    "Add your first team member": "Ongeza mfanyakazi wako wa kwanza",
    "All Room Types": "Aina zote za vyumba",
    "Add Room": "Ongeza chumba",
    "Room Type": "Aina ya chumba",
    "Room Numbers": "Nambari za vyumba",
    "Max Guests": "Wageni wa juu",
    "Set prices": "Weka bei",
    "Local:": "Ndani:",
    "Intl:": "Kimataifa:",
    "photo(s)": "picha",
    "photos": "picha",
    "Delete room?": "Futa chumba?",
    "This will permanently remove :name.": "Hii itaondoa :name kabisa.",
    "No rooms yet.": "Hakuna vyumba bado.",
    "Add your first room": "Ongeza chumba chako cha kwanza",
    "only 4 fields to fill in": "sehemu 4 tu za kujaza",
    "Manage prices under": "Simamia bei chini ya",
    "Settings → Prices": "Mipangilio → Bei",
    "Update daily availability under": "Sasisha upatikanaji wa kila siku chini ya",
    "Room limit reached": "Kikomo cha vyumba kimefikiwa",
    "Plan limit:": "Kikomo cha mpango:",
    "room types used.": "aina za vyumba zimetumika.",
    "Manage room types for": "Simamia aina za vyumba kwa",
    "Checkin Date": "Tarehe ya kuingia",
    "Booking Date": "Tarehe ya uhifadhi",
    "Subscription invoices for your hotel SaaS plan.": "Ankara za usajili kwa mpango wako wa Hotel SaaS.",
    "Billing period": "Kipindi cha malipo",
    "Plan": "Mpango",
    "Amount": "Kiasi",
    "Paid": "Imelipwa",
    "Due": "Inadaiwa",
    "Overdue": "Imechelewa",
    "Cancelled": "Imefutwa",
    "Invoice #": "Ankara #",
    "Date": "Tarehe",
    "Control what each staff role can access": "Dhibiti kile kila jukumu la wafanyakazi linaweza kufikia",
    "All Roles": "Majukumu yote",
    "Create Role": "Unda jukumu",
    "Staff assigned": "Wafanyakazi waliokabidhiwa",
    "Permissions": "Ruhusa",
    "permissions": "ruhusa",
    "Type": "Aina",
    "System": "Mfumo",
    "Custom": "Maalum",
    "Delete role?": "Futa jukumu?",
    "No roles yet.": "Hakuna majukumu bado.",
    "Controls sidebar for assigned staff": "Hudhibiti upau wa kando kwa wafanyakazi waliyokabidhiwa",
    "Edit Role": "Hariri jukumu",
    "Role Details": "Maelezo ya jukumu",
    "Save Role": "Hifadhi jukumu",
    "Reset to defaults": "Weka upya kwa chaguo-msingi",
    "How this works:": "Jinsi hii inavyofanya kazi:",
    "Select all": "Chagua zote",
    "Clear all": "Futa zote",
    "Toggle": "Geuza",
    "Role name": "Jina la jukumu",
    "Description": "Maelezo",
    "Upload room photos shown on your public booking page": "Pakia picha za vyumba zinazoonekana kwenye ukurasa wako wa uhifadhi",
    "Booking Engine Photos": "Picha za Booking Engine",
    "Photos — Booking Engine": "Picha — Booking Engine",
    "Book your stay": "Hifadhi kukaa kwako",
    "Missing on booking page": "Haipo kwenye ukurasa wa uhifadhi",
    "Disabled": "Imezimwa",
    "Primary": "Kuu",
    "primary": "kuu",
    "Remove this photo?": "Ondoa picha hii?",
    "No photos yet — guests see “No photo yet”": "Hakuna picha bado — wageni wanaona \"Hakuna picha bado\"",
    "Add photos to :room": "Ongeza picha kwa :room",
    "Upload": "Pakia",
    "No room types yet.": "Hakuna aina za vyumba bado.",
    "Add a room type": "Ongeza aina ya chumba",
    "Upload up to :count images per room type (JPEG / PNG / WebP, max 5MB each).": "Pakia hadi picha :count kwa kila aina ya chumba (JPEG / PNG / WebP, kiwango cha juu 5MB kila moja).",
    "The :primary photo is shown first on": "Picha :primary inaonyeshwa kwanza kwenye",
    "route access": "ufikiaji wa njia",
    "sidebar modules": "moduli za upau wa kando",
    "and": "na",
    "Pick Up By Date": "Pickup kwa tarehe",
    "Pick Up By Date Range": "Pickup kwa masafa ya tarehe",
    "Date Wise": "Kwa tarehe",
    "Week Wise": "Kwa wiki",
    "Month Wise": "Kwa mwezi",
    "intro": "Utangulizi"
}
JSON, true, 512, JSON_THROW_ON_ERROR);
}

function guessSwahili(string $key): string
{
    return $key;
}