<?php

declare(strict_types=1);

$root = dirname(__DIR__) . '/resources/views/hotel/erp';
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

$replacements = [
    'value="{{ __($vendorSearch) }}"' => 'value="{{ $vendorSearch }}"',
    'value="{{ __($statusDefault) }}"' => 'value="{{ $statusDefault }}"',
    'data-item-index="{{ __($itemIndex) }}"' => 'data-item-index="{{ $itemIndex }}"',
    'value="{{ __($itemName) }}"' => 'value="{{ $itemName }}"',
    '<strong>{{ __($qtyDisplay) }}</strong>' => '<strong>{{ $qtyDisplay }}</strong>',
    '<strong>{{ __($itemCount) }}' => '<strong>{{ $itemCount }}',
    'data-item-ref="{{ __($itemRef) }}"' => 'data-item-ref="{{ $itemRef }}"',
    '<option value="{{ __($name) }}">{{ __($name) }}</option>' => '<option value="{{ $name }}">{{ $name }}</option>',
    '<option value="{{ __($name) }}"></option>' => '<option value="{{ $name }}"></option>',
];

// value="{{ __($value) }}" only in option tags — revert to plain value
$varPatterns = [
    '\$vendorSearch', '\$statusDefault', '\$itemIndex', '\$itemName',
    '\$qtyDisplay', '\$itemCount', '\$itemRef', '\$value', '\$name',
];

$n = 0;
foreach ($rii as $f) {
    if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
        continue;
    }
    $c = file_get_contents($f->getPathname());
    $orig = $c;

    foreach ($replacements as $from => $to) {
        $c = str_replace($from, $to, $c);
    }

    // option value="{{ __($value) }}" -> value="{{ $value }}"
    $c = preg_replace('/option value="\{\{ __\(\$value\) \}\}"/', 'option value="{{ $value }}"', $c) ?? $c;
    $c = preg_replace('/value="\{\{ __\(\$value\) \}\}"/', 'value="{{ $value }}"', $c) ?? $c;

    // Fix lost-found data-text broken by partial wrap — leave as blade string
    $c = preg_replace(
        '/data-text="Email \{\{ \$hint\[\'guest_name\'\] \}\} about possible found item \{\{ __\(\$itemRef\) \}\}\?/',
        'data-text="Email {{ $hint[\'guest_name\'] }} about possible found item {{ $itemRef }}?',
        $c
    ) ?? $c;

    // consumption items plural
    $c = str_replace(
        "{{ $itemCount === 1 ? 'item' : 'items' }}",
        "{{ $itemCount === 1 ? __('item') : __('items') }}",
        $c
    );

    if ($c !== $orig) {
        file_put_contents($f->getPathname(), $c);
        $n++;
    }
}

echo "Fixed dynamic vars in {$n} files\n";