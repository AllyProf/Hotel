<?php

/**
 * One-shot ERP Blade i18n wrapper. Run from project root: php scripts/wrap-erp-i18n.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$erpGlob = $root . '/resources/views/hotel/erp/**/*.blade.php';
$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . '/resources/views/hotel/erp', FilesystemIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
    if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
        $files[] = $file->getPathname();
    }
}
sort($files);

$keys = [];
$modified = 0;

foreach ($files as $path) {
    $original = file_get_contents($path);
    if ($original === false) {
        continue;
    }
    $result = wrapBladeContent($original, $keys, basename($path));
    if ($result !== $original) {
        file_put_contents($path, $result);
        $modified++;
    }
}

// Service files
$serviceFiles = [
    $root . '/app/Services/Bar/BarCatalogService.php',
    $root . '/app/Services/Bar/BarSaleService.php',
    $root . '/app/Services/Bar/BarPurchaseListService.php',
    $root . '/app/Services/Erp/HousekeepingMaintenanceService.php',
    $root . '/app/Services/AccountsDataService.php',
    $root . '/app/Services/Hr/HotelHrService.php',
];

foreach ($serviceFiles as $path) {
    if (! is_file($path)) {
        continue;
    }
    $original = file_get_contents($path);
  $result = wrapPhpService($original, $keys);
    if ($result !== $original) {
        file_put_contents($path, $result);
        $modified++;
    }
}

ksort($keys);
$sw = buildSwahiliMap(array_keys($keys));
$jsonPath = $root . '/storage/app/i18n-keys-erp.json';
file_put_contents($jsonPath, json_encode($sw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");

echo "Modified files: {$modified}\n";
echo "Keys: " . count($keys) . "\n";
echo "JSON: {$jsonPath}\n";

function recordKey(array &$keys, string $key): void
{
    $key = trim($key);
    if ($key === '' || preg_match('/^[#\/\*@]/', $key)) {
        return;
    }
    if (preg_match('/^(route|config|asset|url|csrf|method|old|session|json|isset|empty|count|number_format|route_is|request|auth|optional|collect|now|date|e\(|\\$|{{)/i', $key)) {
        return;
    }
    if (preg_match('/^[a-z_]+$/', $key) && ! str_contains($key, ' ')) {
        return;
    }
    if (preg_match('/^(btn-|fa |nav-|col-|row |alert-|modal-|ac-|bar-|st-|pos-|hk-)/', $key)) {
        return;
    }
    $keys[$key] = true;
}

function alreadyWrapped(string $before, string $after = ''): bool
{
    return str_contains($before, '__(') || str_contains($after, '__(');
}

function wrapBladeContent(string $content, array &$keys, string $basename): string
{
    $skipPureStyle = preg_match('/^-?(styles?|_styles)\.blade\.php$/i', $basename)
        || preg_match('/-styles\.blade\.php$/i', $basename);
    $skipPureScript = preg_match('/-scripts\.blade\.php$/i', $basename) && ! preg_match('/respond-scripts/i', $basename);

    if ($skipPureStyle && ! preg_match('/[>][A-Za-z]{3,}/', preg_replace('/<style[\s\S]*?<\/style>/i', '', $content))) {
        return $content;
    }

    $parts = preg_split('/(<style[\s\S]*?<\/style>|<script[\s\S]*?<\/script>)/i', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        $parts = [$content];
    }

    $out = '';
    foreach ($parts as $i => $part) {
        if (preg_match('/^<style/i', $part) || (preg_match('/^<script/i', $part) && $skipPureScript)) {
            $out .= $part;
            continue;
        }
        if (preg_match('/^<script/i', $part)) {
            $out .= wrapScriptBlock($part, $keys);
            continue;
        }
        $out .= wrapHtmlBladeSegment($part, $keys);
    }

    return $out;
}

function wrapScriptBlock(string $script, array &$keys): string
{
    // Only wrap user-visible literals in setAttribute / textContent patterns
    $script = preg_replace_callback(
        "/setAttribute\\(\\s*['\"]aria-label['\"]\\s*,\\s*['\"]([^'\"]+)['\"]\\s*\\)/",
        function ($m) use (&$keys) {
            recordKey($keys, $m[1]);
            return "setAttribute('aria-label', " . phpExport($m[1]) . ')';
        },
        $script
    ) ?? $script;

    $script = preg_replace_callback(
        "/setAttribute\\(\\s*['\"]title['\"]\\s*,\\s*['\"]([^'\"]+)['\"]\\s*\\)/",
        function ($m) use (&$keys) {
            recordKey($keys, $m[1]);
            return "setAttribute('title', " . phpExport($m[1]) . ')';
        },
        $script
    ) ?? $script;

    return $script;
}

function phpExport(string $english): string
{
    return "@json(__('" . str_replace("'", "\\'", $english) . "'))";
}

function bladeExport(string $english): string
{
    return "{{ __('" . str_replace("'", "\\'", $english) . "') }}";
}

function wrapHtmlBladeSegment(string $segment, array &$keys): string
{
    // @section('title', '...')
    $segment = preg_replace_callback(
        "/@section\\(\\s*['\"]title['\"]\\s*,\\s*'([^']+)'\\s*\\)/",
        function ($m) use (&$keys) {
            if (alreadyWrapped($m[0])) {
                return $m[0];
            }
            recordKey($keys, $m[1]);
            return "@section('title', __('" . str_replace("'", "\\'", $m[1]) . "'))";
        },
        $segment
    ) ?? $segment;

    $segment = preg_replace_callback(
        "/@section\\(\\s*['\"]title['\"]\\s*,\\s*([^)]+)\\)/",
        function ($m) use (&$keys) {
            $inner = trim($m[1]);
            if (str_starts_with($inner, '__(')) {
                return $m[0];
            }
            return "@section('title', __({$inner}))";
        },
        $segment
    ) ?? $segment;

    // placeholder="English" (not blade)
    $segment = preg_replace_callback(
        '/(?<![\$\{])(placeholder|aria-label|alt)=(["\'])([A-Za-z][^"\']*)\2/',
        function ($m) use (&$keys) {
            if (str_contains($m[0], '__(')) {
                return $m[0];
            }
            recordKey($keys, $m[3]);
            $q = $m[2];
            return $m[1] . '=' . $q . '{{ __(' . $q . str_replace("'", "\\'", $m[3]) . $q . ') }}' . $q;
        },
        $segment
    ) ?? $segment;

    // title="English" static tooltips (skip URLs and single chars)
    $segment = preg_replace_callback(
        '/\btitle=(["\'])([A-Za-z][A-Za-z0-9 ,.&\/\-]{2,})\1/',
        function ($m) use (&$keys) {
            if (str_contains($m[0], '__(') || str_contains($m[0], '{{')) {
                return $m[0];
            }
            recordKey($keys, $m[2]);
            $q = $m[1];
            return 'title=' . $q . '{{ __(' . $q . str_replace("'", "\\'", $m[2]) . $q . ') }}' . $q;
        },
        $segment
    ) ?? $segment;

    // Blade fallbacks ?? 'English'
    $segment = preg_replace_callback(
        "/\\?\\?\\s*'([^'\\\\]*[A-Za-z][^'\\\\]*)'/",
        function ($m) use (&$keys) {
            if (preg_match('/^(stock|received|market|team|receivables)$/i', $m[1])) {
                return $m[0];
            }
            recordKey($keys, $m[1]);
            return "?? __('" . str_replace("'", "\\'", $m[1]) . "')";
        },
        $segment
    ) ?? $segment;

    // {{ 'English' }} or {{ "English" }}
    $segment = preg_replace_callback(
        '/\{\{\s*[\'"]([A-Za-z][^\'"]+)[\'"]\s*\}\}/',
        function ($m) use (&$keys) {
            recordKey($keys, $m[1]);
            return bladeExport($m[1]);
        },
        $segment
    ) ?? $segment;

    // Wrap {{ $var }} outputs that are labels - config tabs: {{ $tabLabel }} -> {{ __($tabLabel) }}
    $segment = preg_replace_callback(
        '/\{\{\s*(\$[a-zA-Z_][\w\-\>\'"\[\]]*)\s*\}\}/',
        function ($m) {
            $var = $m[1];
            if (str_contains($m[0], '__(') || preg_match('/\$(errors|slot|loop|component)/', $var)) {
                return $m[0];
            }
            if (preg_match('/\$(tabLabel|label|title|columnLabel|statusLabel|heading|emptyText|badge|count|name|email|phone|total|amount|qty|quantity|price|date|number|ref|po_number|status|vendor|item|row|cell|value|text|message|success|error|info|warning)/', $var)) {
                return '{{ __(' . $var . ') }}';
            }
            return $m[0];
        },
        $segment
    ) ?? $segment;

    // HTML text nodes: >Text<
    $segment = preg_replace_callback(
        '/>([^<{@\n]+)</',
        function ($m) use (&$keys) {
            $text = trim($m[1]);
            if ($text === '' || $text === '|' || $text === '·') {
                return $m[0];
            }
            if (! preg_match('/[A-Za-z]{2,}/', $text)) {
                return $m[0];
            }
            if (preg_match('/^[\d\s\.,\-\+\/%$:;#]+$/', $text)) {
                return $m[0];
            }
            if (str_contains($text, '{{') || str_contains($text, '__(')) {
                return $m[0];
            }
            if (preg_match('/^(fa|btn|badge|ml-|mr-|text-|bg-)/', $text)) {
                return $m[0];
            }
            recordKey($keys, $text);
            return '>' . bladeExport($text) . '<';
        },
        $segment
    ) ?? $segment;

    // <option value="x">English</option> - value kept, text wrapped
    $segment = preg_replace_callback(
        '/<option([^>]*?)>([^<]+)<\/option>/i',
        function ($m) use (&$keys) {
            $text = trim($m[2]);
            if (str_contains($text, '{{') || ! preg_match('/[A-Za-z]/', $text)) {
                return $m[0];
            }
            recordKey($keys, $text);
            return '<option' . $m[1] . '>' . bladeExport($text) . '</option>';
        },
        $segment
    ) ?? $segment;

    // <label>...</label> inner text partially caught above

    // <th>Text</th> caught by text node regex

    return $segment;
}

function wrapPhpService(string $content, array &$keys): string
{
    // BarCatalogService defaults
    $content = preg_replace_callback(
        "/'title'\s*=>\s*'([^']+)'/",
        function ($m) use (&$keys) {
            if (str_contains($m[0], '__(')) {
                return $m[0];
            }
            recordKey($keys, $m[1]);
            return "'title' => __('" . str_replace("'", "\\'", $m[1]) . "')";
        },
        $content
    ) ?? $content;

    $content = preg_replace_callback(
        "/'items_title'\s*=>\s*'([^']+)'/",
        function ($m) use (&$keys) {
            recordKey($keys, $m[1]);
            return "'items_title' => __('" . str_replace("'", "\\'", $m[1]) . "')";
        },
        $content
    ) ?? $content;

    // ?: 'Unit' fallbacks in Bar services
    $content = preg_replace_callback(
        "/\?:\s*'([A-Z][A-Za-z0-9 ,.&\/\-]*)'/",
        function ($m) use (&$keys) {
            if (in_array($m[1], ['Unit'], true)) {
                recordKey($keys, $m[1]);
                return "?: __('" . $m[1] . "')";
            }
            if (preg_match('/^(id|name|key|bar|stock)$/i', $m[1])) {
                return $m[0];
            }
            if (strlen($m[1]) > 2 && preg_match('/[a-z]/', $m[1]) && preg_match('/[A-Z]/', $m[1])) {
                recordKey($keys, $m[1]);
                return "?: __('" . str_replace("'", "\\'", $m[1]) . "')";
            }
            return $m[0];
        },
        $content
    ) ?? $content;

    // 'Sale unit' and similar quoted UI in services
    foreach (['Sale unit', 'User #'] as $needle) {
        if (str_contains($content, "'".$needle) || str_contains($content, '"'.$needle)) {
            // skip partial User #
        }
    }

    $content = preg_replace_callback(
        "/'Sale unit'/",
        function ($m) use (&$keys) {
            recordKey($keys, 'Sale unit');
            return "__('Sale unit')";
        },
        $content
    ) ?? $content;

    // Housekeeping status labels from config - wrap ucfirst fallbacks in details strings
    $content = preg_replace_callback(
        "/'Status set to '\s*\./",
        fn ($m) => $m[0],
        $content
    ) ?? $content;

    $content = preg_replace_callback(
        "/'details'\s*=>\s*'([^']*[A-Za-z][^']*)'/",
        function ($m) use (&$keys) {
            if (str_contains($m[1], '__(')) {
                return $m[0];
            }
            if (str_starts_with($m[1], 'Status set to ')) {
                recordKey($keys, 'Status set to ');
                return "'details' => __('Status set to ')." . substr($m[1], 14);
            }
            return $m[0];
        },
        $content
    ) ?? $content;

    // Translate uiConfig returns for accounts/hr - map config labels
    if (str_contains($content, 'function uiConfig(): array') && str_contains($content, "return config('hotel_accounts'")) {
        $content = str_replace(
            "return config('hotel_accounts', []);",
            "return \$this->translateConfigLabels(config('hotel_accounts', []));",
            $content
        );
        if (! str_contains($content, 'function translateConfigLabels')) {
            $insert = <<<'PHP'

    /** @param array<string, mixed> $config */
    private function translateConfigLabels(array $config): array
    {
        if (isset($config['title']) && is_string($config['title'])) {
            $config['title'] = __($config['title']);
        }
        if (isset($config['tabs']) && is_array($config['tabs'])) {
            foreach ($config['tabs'] as $k => $label) {
                if (is_string($label)) {
                    $config['tabs'][$k] = __($label);
                }
            }
        }
        foreach (['receivables', 'payables', 'reconciliation'] as $section) {
            if (! isset($config[$section]['columns']) || ! is_array($config[$section]['columns'])) {
                continue;
            }
            foreach ($config[$section]['columns'] as $i => $col) {
                if (isset($col['label']) && is_string($col['label'])) {
                    $config[$section]['columns'][$i]['label'] = __($col['label']);
                }
            }
            if (isset($config[$section]['vendor_columns'])) {
                foreach ($config[$section]['vendor_columns'] as $i => $col) {
                    if (isset($col['label']) && is_string($col['label'])) {
                        $config[$section]['vendor_columns'][$i]['label'] = __($col['label']);
                    }
                }
            }
        }
        if (isset($config['taxes']['types']) && is_array($config['taxes']['types'])) {
            foreach ($config['taxes']['types'] as $k => $label) {
                if (is_string($label)) {
                    $config['taxes']['types'][$k] = __($label);
                }
            }
        }
        if (isset($config['reconciliation']['default_pos_name']) && is_string($config['reconciliation']['default_pos_name'])) {
            $config['reconciliation']['default_pos_name'] = __($config['reconciliation']['default_pos_name']);
        }

        return $config;
    }

PHP;
            $content = preg_replace('/\n    \/\*\* @return array<string, mixed> \*\/\n    public function uiConfig/', $insert . "\n    /** @return array<string, mixed> */\n    public function uiConfig", $content, 1);
        }
    }

    if (str_contains($content, 'HotelHrService') && str_contains($content, "return config('hotel_hr'")) {
        $content = str_replace(
            "return config('hotel_hr', []);",
            "return \$this->translateConfigLabels(config('hotel_hr', []));",
            $content
        );
        if (! str_contains($content, 'function translateConfigLabels')) {
            $insert = <<<'PHP'

    /** @param array<string, mixed> $config */
    private function translateConfigLabels(array $config): array
    {
        if (isset($config['title']) && is_string($config['title'])) {
            $config['title'] = __($config['title']);
        }
        if (isset($config['tabs']) && is_array($config['tabs'])) {
            foreach ($config['tabs'] as $k => $label) {
                if (is_string($label)) {
                    $config['tabs'][$k] = __($label);
                }
            }
        }

        return $config;
    }

PHP;
            $content = preg_replace('/\n    \/\*\* @return array<string, mixed> \*\/\n    public function uiConfig/', $insert . "\n    /** @return array<string, mixed> */\n    public function uiConfig", $content, 1);
        }
    }

    if (str_contains($content, 'HousekeepingMaintenanceService') && str_contains($content, "return config('hotel_erp_hk'")) {
        $content = str_replace(
            "return config('hotel_erp_hk', []);",
            "return \$this->translateConfigLabels(config('hotel_erp_hk', []));",
            $content
        );
        if (! str_contains($content, 'function translateConfigLabels')) {
            $insert = <<<'PHP'

    /** @param array<string, mixed> $config */
    private function translateConfigLabels(array $config): array
    {
        if (isset($config['title']) && is_string($config['title'])) {
            $config['title'] = __($config['title']);
        }
        if (isset($config['tabs']) && is_array($config['tabs'])) {
            foreach ($config['tabs'] as $k => $label) {
                if (is_string($label)) {
                    $config['tabs'][$k] = __($label);
                }
            }
        }
        if (isset($config['room_status_labels']) && is_array($config['room_status_labels'])) {
            foreach ($config['room_status_labels'] as $k => $label) {
                if (is_string($label)) {
                    $config['room_status_labels'][$k] = __($label);
                }
            }
        }

        return $config;
    }

PHP;
            $content = preg_replace('/\n    \/\*\* @return array<string, mixed> \*\/\n    public function uiConfig/', $insert . "\n    /** @return array<string, mixed> */\n    public function uiConfig", $content, 1);
        }
    }

    return $content;
}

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
            $map[$key] = translateToSwahili($key);
        }
    }

    return $map;
}

function translateToSwahili(string $en): string
{
  static $phrases = [
        'ERP' => 'ERP',
        'POS' => 'POS',
        'GST No.' => 'Nambari ya GST',
        'PO No.' => 'Nambari ya PO',
        'Pre tax' => 'Kabla ya kodi',
        'VAT' => 'VAT',
        'AR' => 'AR',
        'HK' => 'HK',
        'ID' => 'Kitambulisho',
        'SKU' => 'SKU',
        'Qty' => 'Kiasi',
        'No.' => 'Na.',
    ];

    if (isset($phrases[$en])) {
        return $phrases[$en];
    }

    // Load merged ERP hints from sw.json partial list
    $hints = [
        'Accounts' => 'Akaunti',
        'Receivables' => 'Madeni yanayopaswa kukusanywa',
        'Payables' => 'Madeni yanayolipwa',
        'Purchase budgets' => 'Bajeti za ununuzi',
        'Taxes' => 'Kodi',
        'Reconciliation' => 'Upatanisho',
        'Bar' => 'Baa',
        'Stock' => 'Hifadhi',
        'Purchase lists' => 'Orodha za ununuzi',
        'Received' => 'Imepokelewa',
        'Recipient settings' => 'Mipangilio ya mpokeaji',
        'Accountant queue' => 'Foleni ya mhasibu',
        'Market lists' => 'Orodha za soko',
        'New list' => 'Orodha mpya',
        'Stores' => 'Maduka',
        'Maintenance & HK' => 'Matengenezo na HK',
        'Housekeeping' => 'Usafi wa vyumba',
        'Maintenance' => 'Matengenezo',
        'Reception' => 'Mapokezi',
        'Department stores' => 'Maduka ya idara',
        'Register items' => 'Sajili bidhaa',
        'Unit' => 'Kipimo',
        'Sale unit' => 'Kipimo cha kuuza',
        'Search' => 'Tafuta',
        'Save' => 'Hifadhi',
        'Cancel' => 'Ghairi',
        'Close' => 'Funga',
        'Delete' => 'Futa',
        'Edit' => 'Hariri',
        'Add' => 'Ongeza',
        'Create' => 'Unda',
        'Update' => 'Sasisha',
        'Submit' => 'Wasilisha',
        'Print' => 'Chapisha',
        'Export' => 'Hamisha',
        'Import' => 'Ingiza',
        'Back' => 'Rudi',
        'Next' => 'Ifuatayo',
        'Previous' => 'Iliyotangulia',
        'Actions' => 'Vitendo',
        'Status' => 'Hali',
        'Date' => 'Tarehe',
        'Name' => 'Jina',
        'Vendor' => 'Muuzaji',
        'Vendors' => 'Wauzaji',
        'Total' => 'Jumla',
        'Amount' => 'Kiasi',
        'Description' => 'Maelezo',
        'Notes' => 'Maelezo',
        'Comments' => 'Maoni',
        'User' => 'Mtumiaji',
        'Phone' => 'Simu',
        'Email' => 'Barua pepe',
        'Address' => 'Anwani',
        'Region' => 'Mkoa',
        'Contact Person' => 'Mhusika wa mawasiliano',
        'No records found.' => 'Hakuna rekodi zilizopatikana.',
        'Loading…' => 'Inapakia…',
        'Loading...' => 'Inapakia...',
        'Front Desk' => 'Dawati la mapokezi',
        'Paid In' => 'Kilicholipwa ndani',
        'Paid Out' => 'Kilicholipwa nje',
        'Sales' => 'Mauzo',
        'Purchases' => 'Manunuzi',
        'Team' => 'Timu',
        'Departments' => 'Idara',
        'Roles' => 'Majukumu',
        'Attendance' => 'Mahudhurio',
        'Lost & Found' => 'Vilivyopotea na kupatikana',
        'Room board' => 'Ubao wa vyumba',
        'Consumption' => 'Matumizi',
        'Dept stock' => 'Hifadhi ya idara',
        'Store requests' => 'Maombi ya duka',
    ];

    if (isset($hints[$en])) {
        return $hints[$en];
    }

    // Simple word-by-word fallback for unseen strings
    $lower = mb_strtolower($en);
    $words = preg_split('/\s+/', $lower) ?: [$lower];
    $dict = [
        'add' => 'ongeza', 'new' => 'mpya', 'edit' => 'hariri', 'delete' => 'futa', 'save' => 'hifadhi',
        'cancel' => 'ghairi', 'search' => 'tafuta', 'view' => 'angalia', 'print' => 'chapisha',
        'create' => 'unda', 'update' => 'sasisha', 'submit' => 'wasilisha', 'close' => 'funga',
        'list' => 'orodha', 'lists' => 'orodha', 'item' => 'bidhaa', 'items' => 'bidhaa',
        'stock' => 'hifadhi', 'order' => 'agizo', 'orders' => 'maagizo', 'purchase' => 'ununuzi',
        'vendor' => 'muuzaji', 'vendors' => 'wauzaji', 'invoice' => 'ankara', 'invoices' => 'ankara',
        'report' => 'ripoti', 'reports' => 'ripoti', 'department' => 'idara', 'departments' => 'idara',
        'store' => 'duka', 'stores' => 'maduka', 'request' => 'ombi', 'requests' => 'maombi',
        'receive' => 'pokea', 'received' => 'imepokelewa', 'pending' => 'inasubiri', 'approved' => 'imeidhinishwa',
        'rejected' => 'imekataliwa', 'draft' => 'rasimu', 'completed' => 'imekamilika', 'open' => 'wazi',
        'closed' => 'imefungwa', 'all' => 'zote', 'filter' => 'chuja', 'filters' => 'vifilter',
        'from' => 'kutoka', 'to' => 'hadi', 'date' => 'tarehe', 'name' => 'jina', 'status' => 'hali',
        'total' => 'jumla', 'amount' => 'kiasi', 'quantity' => 'kiasi', 'qty' => 'kiasi',
        'price' => 'bei', 'unit' => 'kipimo', 'units' => 'vipimo', 'package' => 'kifurushi',
        'category' => 'aina', 'categories' => 'aina', 'tax' => 'kodi', 'budget' => 'bajeti',
        'payment' => 'malipo', 'mode' => 'njia', 'cash' => 'taslimu', 'card' => 'kadi',
        'market' => 'soko', 'bar' => 'baa', 'room' => 'chumba', 'rooms' => 'vyumba',
        'guest' => 'mgeni', 'staff' => 'wafanyakazi', 'team' => 'timu', 'role' => 'jukumu',
        'attendance' => 'mahudhurio', 'settings' => 'mipangilio', 'help' => 'msaada',
        'details' => 'maelezo', 'summary' => 'muhtasari', 'history' => 'historia',
        'indent' => 'agizo la ndani', 'indents' => 'maagizo ya ndani', 'goods' => 'bidhaa',
        'reconciliation' => 'upatanisho', 'receivable' => 'deni linalokusanywa', 'receivables' => 'madeni yanayokusanywa',
        'payable' => 'deni linalolipwa', 'payables' => 'madeni yanayolipwa',
        'maintenance' => 'matengenezo', 'housekeeping' => 'usafi wa vyumba',
        'consumption' => 'matumizi', 'lost' => 'iliyopotea', 'found' => 'iliyopatikana',
        'and' => 'na', 'or' => 'au', 'for' => 'kwa', 'the' => '', 'a' => '', 'an' => '',
        'no' => 'hakuna', 'not' => 'sio', 'yet' => 'bado', 'selected' => 'iliyochaguliwa',
        'select' => 'chagua', 'optional' => 'hiari', 'required' => 'lazima',
        'recipient' => 'mpokeaji', 'accountant' => 'mhasibu', 'queue' => 'foleni',
        'procurement' => 'ununuzi', 'manual' => 'mwongozo', 'workflow' => 'mfumo wa kazi',
        'respond' => 'jibu', 'response' => 'majibu', 'send' => 'tuma', 'approve' => 'idhinisha',
        'reject' => 'kataa', 'confirm' => 'thibitisha', 'remove' => 'ondoa', 'clear' => 'futa',
        'refresh' => 'onyesha upya', 'download' => 'pakua', 'upload' => 'pakia', 'image' => 'picha',
        'attachment' => 'kiambatisho', 'line' => 'mstari', 'lines' => 'mistari',
        'budget' => 'bajeti', 'collected' => 'imekusanywa', 'outstanding' => 'linalosalia',
        'billed' => 'limebillishwa', 'company' => 'kampuni', 'bookings' => 'uhifadhi',
        'pos' => 'POS', 'erp' => 'ERP', 'active' => 'hai', 'inactive' => 'isiyotumika',
    ];

    $parts = [];
    foreach ($words as $w) {
        $w = trim($w, ".,;:!?'\"");
        if ($w === '') {
            continue;
        }
        $parts[] = $dict[$w] ?? $w;
    }
    $sw = trim(implode(' ', array_filter($parts, fn ($p) => $p !== '')));
    if ($sw === '') {
        return $en;
    }

    // Preserve sentence case roughly
    if (preg_match('/^[A-Z]/', $en)) {
        $sw = mb_strtoupper(mb_substr($sw, 0, 1)) . mb_substr($sw, 1);
    }

    return $sw;
}