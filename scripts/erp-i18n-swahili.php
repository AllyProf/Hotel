<?php

/** @param list<string> $keys */
function buildSwahiliMap(array $keys): array
{
    $existing = [];
    $swPath = dirname(__DIR__) . '/lang/sw.json';
    if (is_file($swPath)) {
        $decoded = json_decode((string) file_get_contents($swPath), true);
        if (is_array($decoded)) {
            $existing = $decoded;
        }
    }

    $map = [];
    foreach ($keys as $key) {
        if (isset($existing[$key])) {
            $map[$key] = $existing[$key];
        } else {
            $map[$key] = erpTranslateToSwahili($key);
        }
    }

    return $map;
}

function erpTranslateToSwahili(string $en): string
{
    static $phrases = [
        'ERP' => 'ERP', 'POS' => 'POS', 'HR' => 'HR',
        'GST No.' => 'Nambari ya GST', 'PO No.' => 'Nambari ya PO',
        'Pre tax' => 'Kabla ya kodi', 'Qty' => 'Kiasi',
        'Recipient settings' => 'Mipangilio ya mpokeaji',
        'Accountant queue' => 'Foleni ya mhasibu',
        'Receive from store' => 'Pokea kutoka dukani',
        'Receive stock' => 'Pokea hifadhi',
        'Menu setup' => 'Usanidi wa menyu',
        'Submit to Accounts' => 'Wasilisha kwa Akaunti',
        'Complete receive' => 'Kamilisha upokeaji',
        'Confirm receive & view stock' => 'Thibitisha upokeaji na angalia hifadhi',
        'Complete purchase' => 'Kamilisha ununuzi',
        'Save Prices' => 'Hifadhi bei',
        'Sell Price' => 'Bei ya kuuza',
        'Revise budget' => 'Rekebisha bajeti',
        'Edit & expected prices' => 'Hariri na bei zinazotarajiwa',
        'New work order' => 'Agizo jipya la kazi',
        'Log item' => 'Rekodi bidhaa',
        'Roles & access' => 'Majukumu na ufikiaji',
        'PO access (roles)' => 'Ufikiaji wa PO (majukumu)',
        'Add tax group' => 'Ongeza kundi la kodi',
        'Add sale unit' => 'Ongeza kipimo cha kuuza',
        'Add another item' => 'Ongeza bidhaa nyingine',
        'Back to items' => 'Rudi kwa bidhaa',
        'Save changes' => 'Hifadhi mabadiliko',
        'Register Items' => 'Sajili bidhaa',
        'Upload photo' => 'Pakia picha',
        'Take picture' => 'Piga picha',
        'Department Stores' => 'Maduka ya idara',
        'Maintenance & HK' => 'Matengenezo na HK',
        'Recipients' => 'Wapokeaji',
        'Add Company' => 'Ongeza kampuni',
        'Add Vendor' => 'Ongeza muuzaji',
        'Add Payment' => 'Ongeza malipo',
        'Add Item' => 'Ongeza bidhaa',
        'Add Department' => 'Ongeza idara',
        'Create PO' => 'Unda PO',
        'Edit PO' => 'Hariri PO',
        'Update item' => 'Sasisha bidhaa',
        'Add item' => 'Ongeza bidhaa',
        'Select item' => 'Chagua bidhaa',
        'This section will be available in a later update.' => 'Sehemu hii itapatikana katika sasisho lijalo.',
        'Receive from store' => 'Pokea kutoka dukani',
        'Receive stock' => 'Pokea hifadhi',
        'Status set to ' => 'Hali imewekwa kuwa ',
        'Unit' => 'Kipimo',
        'Sale unit' => 'Kipimo cha kuuza',
        'Register items' => 'Sajili bidhaa',
    ];

    if (isset($phrases[$en])) {
        return $phrases[$en];
    }

    $lower = mb_strtolower($en);
    $dict = [
        'add' => 'ongeza', 'new' => 'mpya', 'edit' => 'hariri', 'delete' => 'futa', 'save' => 'hifadhi',
        'cancel' => 'ghairi', 'search' => 'tafuta', 'view' => 'angalia', 'print' => 'chapisha',
        'create' => 'unda', 'update' => 'sasisha', 'submit' => 'wasilisha', 'close' => 'funga',
        'list' => 'orodha', 'lists' => 'orodha', 'item' => 'bidhaa', 'items' => 'bidhaa',
        'stock' => 'hifadhi', 'order' => 'agizo', 'orders' => 'maagizo', 'purchase' => 'ununuzi',
        'vendor' => 'muuzaji', 'vendors' => 'wauzaji', 'invoice' => 'ankara', 'invoices' => 'ankara',
        'report' => 'ripoti', 'reports' => 'ripoti', 'department' => 'idara', 'departments' => 'idara',
        'store' => 'duka', 'stores' => 'maduka', 'request' => 'ombi', 'requests' => 'maombi',
        'receive' => 'pokea', 'received' => 'imepokelewa', 'pending' => 'inasubiri',
        'draft' => 'rasimu', 'completed' => 'imekamilika', 'back' => 'rudi',
        'total' => 'jumla', 'amount' => 'kiasi', 'quantity' => 'kiasi', 'price' => 'bei', 'unit' => 'kipimo',
        'category' => 'aina', 'tax' => 'kodi', 'budget' => 'bajeti', 'payment' => 'malipo',
        'market' => 'soko', 'bar' => 'baa', 'room' => 'chumba', 'rooms' => 'vyumba',
        'complete' => 'kamilisha', 'confirm' => 'thibitisha', 'remove' => 'ondoa', 'line' => 'mstari',
        'grid' => 'gridi', 'sale' => 'uuzaji', 'menu' => 'menyu', 'setup' => 'usanidi',
        'register' => 'sajili', 'changes' => 'mabadiliko', 'photo' => 'picha', 'picture' => 'picha',
        'access' => 'ufikiaji', 'roles' => 'majukumu', 'group' => 'kundi', 'prices' => 'bei',
        'expected' => 'zinazotarajiwa', 'work' => 'kazi', 'log' => 'rekodi', 'upload' => 'pakia',
        'take' => 'chukua', 'from' => 'kutoka', 'and' => 'na', 'to' => 'kwa',
    ];

    $words = preg_split('/\s+/', $lower) ?: [$lower];
    $parts = [];
    foreach ($words as $w) {
        $w = trim($w, ".,;:!?'\"&");
        if ($w === '' || $w === '&amp') {
            continue;
        }
        $parts[] = $dict[$w] ?? $w;
    }
    $sw = trim(implode(' ', array_filter($parts, fn ($p) => $p !== '')));
    if ($sw === '') {
        return $en;
    }
    if (preg_match('/^[A-Z]/', $en)) {
        $sw = mb_strtoupper(mb_substr($sw, 0, 1)) . mb_substr($sw, 1);
    }

    return $sw;
}