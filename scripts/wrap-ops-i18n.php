<?php

declare(strict_types=1);

/**
 * One-off: wrap user-visible English in hotel ops blade dirs with __().
 * Run: php scripts/wrap-ops-i18n.php
 */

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

$skipFiles = [
    'brand-tab-styles.blade.php',
    '_layout-styles.blade.php',
];

$allKeys = [];
$modifiedCount = 0;

foreach ($dirs as $relDir) {
    $absDir = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
    if (! is_dir($absDir)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($absDir));
    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php' || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        if (in_array($file->getFilename(), $skipFiles, true)) {
            continue;
        }
        $path = $file->getPathname();
        [$newContent, $keys, $changed] = transformBlade(file_get_contents($path));
        if ($changed) {
            file_put_contents($path, $newContent);
            $modifiedCount++;
        }
        foreach ($keys as $k) {
            $allKeys[$k] = true;
        }
    }
}

$sw = loadSwahiliMap($root . '/lang/sw.json');
$out = [];
foreach (array_keys($allKeys) as $key) {
    $out[$key] = $sw[$key] ?? swahiliGuess($key);
}
ksort($out);

$jsonPath = $root . '/storage/app/i18n-keys-ops.json';
if (! is_dir(dirname($jsonPath))) {
    mkdir(dirname($jsonPath), 0755, true);
}
file_put_contents($jsonPath, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");

echo "Modified blade files: {$modifiedCount}\n";
echo "Keys written: " . count($out) . " -> {$jsonPath}\n";

/**
 * @return array{0: string, 1: list<string>, 2: bool}
 */
function transformBlade(string $content): array
{
    $keys = [];
    $original = $content;

    $content = preg_replace_callback(
        "/@section\\(\\s*['\"]title['\"]\\s*,\\s*(?!__\\()(['\"])([^'\"]+)\\1\\s*\\)/",
        function (array $m) use (&$keys): string {
            $keys[] = $m[2];

            return "@section('title', __('" . addslashes($m[2]) . "'))";
        },
        $content
    ) ?? $content;

    $attrNames = ['title', 'aria-label', 'placeholder', 'data-title'];
    foreach ($attrNames as $attr) {
        $content = preg_replace_callback(
            '/\b' . preg_quote($attr, '/') . '=(["\'])(?!\\{\\{ __)([^"\']*)\1/',
            function (array $m) use (&$keys, $attr): string {
                $val = $m[2];
                if ($val === '' || looksLikeCode($val)) {
                    return $m[0];
                }
                if (preg_match('/\{\{/', $val)) {
                    return wrapMixedAttribute($m[0], $val, $attr, $m[1], $keys);
                }
                $keys[] = $val;

                return $attr . '="{{ __(\'' . addcslashes($val, "'\\") . '\') }}"';
            },
            $content
        ) ?? $content;
    }

    $content = preg_replace_callback(
        '/\bdata-text=(["\'])(?!\\{\\{ __)([^"\']*)\1/',
        function (array $m) use (&$keys): string {
            $val = $m[2];
            if ($val === '' || looksLikeCode($val)) {
                return $m[0];
            }
            if (preg_match('/\{\{/', $val)) {
                return wrapMixedAttribute($m[0], $val, 'data-text', $m[1], $keys);
            }
            $keys[] = $val;

            return 'data-text="{{ __(\'' . addcslashes($val, "'\\") . '\') }}"';
        },
        $content
    ) ?? $content;

    $lines = explode("\n", $content);
    foreach ($lines as $i => $line) {
        if (shouldSkipLine($line)) {
            continue;
        }
        $lines[$i] = wrapLineTextNodes($line, $keys);
        $lines[$i] = wrapThTd($lines[$i], $keys);
        $lines[$i] = wrapOptionLabels($lines[$i], $keys);
        $lines[$i] = wrapButtonTextAfterIcon($lines[$i], $keys);
    }
    $content = implode("\n", $lines);

    $content = dedupeDoubleWrap($content);

    return [$content, $keys, $content !== $original];
}

function shouldSkipLine(string $line): bool
{
    $t = trim($line);
    if ($t === '' || str_starts_with($t, '//') || str_starts_with($t, '/*') || str_starts_with($t, '*')) {
        return true;
    }
    if (preg_match('/^\s*<style\b|^\s*@push\(\s*[\'"]styles|^\s*<\/style>|^\s*@endpush\s*$/', $line)) {
        return true;
    }
    if (preg_match('/^\s*<script\b|^\s*@push\(\s*[\'"]scripts|^\s*<\/script>/', $line)) {
        return true;
    }

    return false;
}

function looksLikeCode(string $val): bool
{
    return (bool) preg_match('/\$\{|@|route\(|url\(|config\(|::|\.blade|fa-|[{}]/', $val);
}

/**
 * @param  list<string>  $keys
 */
function wrapMixedAttribute(string $full, string $val, string $attr, string $quote, array &$keys): string
{
  // e.g. This will remove {{ $member->name }} from your team.
    if (preg_match('/^(.+?)\{\{\s*\$(\w+)(?:->(\w+))?\s*\}\}(.+)$/', $val, $m)) {
        $before = trim($m[1]);
        $var = $m[2];
        $prop = $m[3] ?? null;
        $after = trim($m[4]);
        $expr = $prop ? "\${$var}->{$prop}" : "\${$var}";
        $template = trim($before) . ' :name ' . trim($after);
        $template = preg_replace('/\s+/', ' ', $template) ?? $template;
        $keys[] = $template;

        return $attr . '="{{ __(\'' . addcslashes($template, "'\\") . '\', [\'name\' => ' . $expr . ']) }}"';
    }

    return $full;
}

/**
 * @param  list<string>  $keys
 */
function wrapLineTextNodes(string $line, array &$keys): string
{
    return preg_replace_callback(
        '/>([^<@{}]+)</',
        function (array $m) use (&$keys, $line): string {
            $text = $m[1];
            if (! shouldTranslateTextChunk($text, $line)) {
                return $m[0];
            }
            $trimmed = trim($text);
            if ($trimmed === '' || $trimmed === '—' || $trimmed === '-') {
                return $m[0];
            }
            if (preg_match('/__\(/', $text)) {
                return $m[0];
            }
            $keys[] = $trimmed;
            $padBefore = strspn($text, " \t");
            $padAfter = strlen($text) - strlen(rtrim($text));
            $before = substr($text, 0, $padBefore);
            $after = $padAfter > 0 ? substr($text, -$padAfter) : '';

            return '>' . $before . '{{ __(\'' . addcslashes($trimmed, "'\\") . '\') }}' . $after . '<';
        },
        $line
    ) ?? $line;
}

function shouldTranslateTextChunk(string $text, string $line): bool
{
    $trimmed = trim($text);
    if ($trimmed === '') {
        return false;
    }
    if (! preg_match('/[A-Za-z]/', $trimmed)) {
        return false;
    }
    if (preg_match('/^\d+$/', $trimmed)) {
        return false;
    }
    if (preg_match('/^&[a-z]+;$/i', $trimmed)) {
        return false;
    }
    if (preg_match('/^(badge|btn|form-|col-|text-|table|fa |d-|js-|is-|mb-|mt-|py-|px-)/', $trimmed)) {
        return false;
    }
    if (str_contains($line, '@foreach') || str_contains($line, '@forelse') || str_contains($line, '@if') || str_contains($line, '@csrf')) {
        return false;
    }

    return true;
}

/**
 * @param  list<string>  $keys
 */
function wrapThTd(string $line, array &$keys): string
{
    return preg_replace_callback(
        '/<(th|td|label|h[1-6]|p|small|span|a|button|option)(\s[^>]*)?>([^<{]+)</iu',
        function (array $m) use (&$keys): string {
            $tag = $m[1];
            $attrs = $m[2] ?? '';
            $inner = $m[3];
            $trimmed = trim($inner);
            if ($trimmed === '' || ! preg_match('/[A-Za-z]{2,}/', $trimmed) || preg_match('/__\(/', $inner)) {
                return $m[0];
            }
            if (preg_match('/^\$/', $trimmed) || str_contains($inner, '{{')) {
                return $m[0];
            }
            $keys[] = $trimmed;

            return '<' . $tag . $attrs . '>{{ __(\'' . addcslashes($trimmed, "'\\") . '\') }}</' . $tag . '>';
        },
        $line
    ) ?? $line;
}

/**
 * @param  list<string>  $keys
 */
function wrapOptionLabels(string $line, array &$keys): string
{
    return preg_replace_callback(
        "/<option([^>]*?)>([^<{@][^<]*)<\/option>/",
        function (array $m) use (&$keys): string {
            $inner = trim($m[2]);
            if ($inner === '' || preg_match('/__\(/', $inner)) {
                return $m[0];
            }
            $keys[] = $inner;

            return '<option' . $m[1] . '>{{ __(\'' . addcslashes($inner, "'\\") . '\') }}</option>';
        },
        $line
    ) ?? $line;
}

/**
 * @param  list<string>  $keys
 */
function wrapButtonTextAfterIcon(string $line, array &$keys): string
{
    return preg_replace_callback(
        '/(<i class="fa[^"]*"><\/i>)\s*([A-Za-z][^<{@]{1,80})/',
        function (array $m) use (&$keys): string {
            $label = trim($m[2]);
            if (preg_match('/__\(/', $label)) {
                return $m[0];
            }
            $keys[] = $label;

            return $m[1] . ' {{ __(\'' . addcslashes($label, "'\\") . '\') }}';
        },
        $line
    ) ?? $line;
}

function dedupeDoubleWrap(string $content): string
{
    $content = preg_replace("/\{\{\s*__\(\s*'([^']*)'\s*\)\s*\}\}\s*\{\{\s*__\(\s*'\\1'\s*\)\s*\}\}/", "{{ __('$1') }}", $content) ?? $content;
    $content = preg_replace('/\{\{\s*\{\{\s*__/', '{{ __', $content) ?? $content;

    return $content;
}

/** @return array<string, string> */
function loadSwahiliMap(string $path): array
{
    if (! is_file($path)) {
        return [];
    }
    $decoded = json_decode((string) file_get_contents($path), true);

    return is_array($decoded) ? $decoded : [];
}

function swahiliGuess(string $key): string
{
    static $extra = [
        'Manage team members and their access' => 'Simamia wanachama wa timu na ufikiaji wao',
        'All Staff' => 'Wafanyakazi wote',
        'Add Staff' => 'Ongeza mfanyakazi',
        'Name' => 'Jina',
        'Department' => 'Idara',
        'Role' => 'Jukumu',
        'Branch' => 'Tawi',
        'Actions' => 'Vitendo',
        'Active' => 'Hai',
        'Inactive' => 'Haifanyi kazi',
        'Remove staff?' => 'Ondoa mfanyakazi?',
        'This will remove :name from your team.' => 'Hii itaondoa :name kutoka kwa timu yako.',
        'No staff yet.' => 'Hakuna wafanyakazi bado.',
        'Add your first team member' => 'Ongeza mfanyakazi wako wa kwanza',
        'All Room Types' => 'Aina zote za vyumba',
        'Add Room' => 'Ongeza chumba',
        'Room Type' => 'Aina ya chumba',
        'Room Numbers' => 'Nambari za vyumba',
        'Max Guests' => 'Wageni wa juu',
        'Pricing' => 'Bei',
        'Set prices' => 'Weka bei',
        'Local:' => 'Ndani:',
        'Intl:' => 'Kimataifa:',
        'photo(s)' => 'picha',
        'Delete room?' => 'Futa chumba?',
        'This will permanently remove :name.' => 'Hii itaondoa :name kabisa.',
        'No rooms yet.' => 'Hakuna vyumba bado.',
        'Add your first room' => 'Ongeza chumba chako cha kwanza',
        'only 4 fields to fill in' => 'sehemu 4 tu za kujaza',
        'Manage prices under' => 'Simamia bei chini ya',
        'Settings → Prices' => 'Mipangilio → Bei',
        'Update daily availability under' => 'Sasisha upatikanaji wa kila siku chini ya',
        'Room limit reached' => 'Kikomo cha vyumba kimefikiwa',
        'Plan limit:' => 'Kikomo cha mpango:',
        'room types used.' => 'aina za vyumba zimetumika.',
        'Manage room types for' => 'Simamia aina za vyumba kwa',
        'Monthly' => 'Kila mwezi',
        'Weekly' => 'Kila wiki',
        'Daily' => 'Kila siku',
        'Checkout Date' => 'Tarehe ya kutoka',
        'Checkin Date' => 'Tarehe ya kuingia',
        'Booking Date' => 'Tarehe ya uhifadhi',
        'Pick Up By Date' => 'Pickup kwa tarehe',
        'Pick Up By Date Range' => 'Pickup kwa masafa ya tarehe',
        'Date Wise' => 'Kwa tarehe',
        'Week Wise' => 'Kwa wiki',
        'Month Wise' => 'Kwa mwezi',
        'Subscription invoices for your hotel SaaS plan.' => 'Ankara za usajili kwa mpango wako wa Hotel SaaS.',
        'Billing period' => 'Kipindi cha malipo',
        'Plan' => 'Mpango',
        'Amount' => 'Kiasi',
        'Paid' => 'Imelipwa',
        'Due' => 'Inadaiwa',
        'Overdue' => 'Imechelewa',
        'Cancelled' => 'Imefutwa',
        'Invoice #' => 'Ankara #',
        'Date' => 'Tarehe',
    ];

    return $extra[$key] ?? $key;
}