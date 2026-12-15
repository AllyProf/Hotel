<?php

$checkOut = dirname(__DIR__).'/resources/views/hotel/pms/check-out/index.blade.php';
$co = file_get_contents($checkOut);
$co = str_replace(
    "      'in_house' => 'In House',\n      'checked_out' => 'Checked Out',\n      default => __(Departures),",
    "      'in_house' => __('In House'),\n      'checked_out' => __('Checked Out'),\n      default => __('Departures'),",
    $co
);
file_put_contents($checkOut, $co);
echo "Fixed check-out index\n";

$servicesShow = dirname(__DIR__).'/resources/views/hotel/pms/services/show.blade.php';
$s = file_get_contents($servicesShow);

$replacements = [
    <<<'OLD'
                  <button type="submit" class="btn btn-sv"
                    data-title="{{ __('Import categories?') }}"
                    data-text="Import all category templates for {{ $service->{{ __('name }}?"
                    data-confirm="Yes, import all"
                    data-cancel="Cancel">
                    Import Categories') }}</button>
OLD => <<<'NEW'
                  <button type="submit" class="btn btn-sv"
                    data-title="{{ __('Import categories?') }}"
                    data-text="{{ __('Import all category templates for :service?', ['service' => $service->name]) }}"
                    data-confirm="{{ __('Yes, import all') }}"
                    data-cancel="{{ __('Cancel') }}">
                    {{ __('Import Categories') }}</button>
NEW,
    <<<'OLD'
                        <button type="button" class="btn btn-sv-remove"
                          data-title="{{ __('Remove category?') }}"
                          data-text="Remove {{ $card['name'] }} from {{ $service->{{ __('name }}?"
                          data-confirm="Yes, remove it"
                          data-cancel="Cancel">
                          Remove') }}</button>
OLD => <<<'NEW'
                        <button type="button" class="btn btn-sv-remove"
                          data-title="{{ __('Remove category?') }}"
                          data-text="{{ __('Remove :item from :service?', ['item' => $card['name'], 'service' => $service->name]) }}"
                          data-confirm="{{ __('Yes, remove it') }}"
                          data-cancel="{{ __('Cancel') }}">
                          {{ __('Remove') }}</button>
NEW,
    <<<'OLD'
                      <button type="submit" class="btn btn-sv-outline"
                        data-title="{{ __('Add package?') }}"
                        data-text="Add {{ $card['name'] }} ({{ $card['abbreviation'] }}) to {{ $service->{{ __('name }}?"
                        data-confirm="Yes, add it"
                        data-cancel="Cancel">
                        Add') }}</button>
OLD => <<<'NEW'
                      <button type="submit" class="btn btn-sv-outline"
                        data-title="{{ __('Add package?') }}"
                        data-text="{{ __('Add :item (:abbr) to :service?', ['item' => $card['name'], 'abbr' => $card['abbreviation'], 'service' => $service->name]) }}"
                        data-confirm="{{ __('Yes, add it') }}"
                        data-cancel="{{ __('Cancel') }}">
                        {{ __('Add') }}</button>
NEW,
];

foreach ($replacements as $from => $to) {
    $s = str_replace($from, $to, $s);
}

file_put_contents($servicesShow, $s);
echo "Fixed services show\n";