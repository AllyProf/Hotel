<?php

namespace App\Support;

trait TranslatesHotelPmsUi
{
    /** @param  array<string, mixed>  $ui */
    protected function translateHotelPmsUi(array $ui): array
    {
        return $this->translateHotelPmsUiNode($ui);
    }

    /**
     * @param  mixed  $node
     * @return mixed
     */
    protected function translateHotelPmsUiNode(mixed $node): mixed
    {
        if (! is_array($node)) {
            return is_string($node) ? __($node) : $node;
        }

        $skipValueTranslationKeys = [
            'key',
            'route',
            'modal',
            'implemented',
            'state',
            'date_param',
            'poll_interval_seconds',
            'poll_reload_delay_ms',
            'demo_on_empty',
            'allow_sample_bookings',
            'default_report',
            'default_date_range_days',
            'default_per_page',
            'default_view',
            'default_filter',
            'default_from_months',
            'default_future_days',
            'per_page_options',
            'card_icons',
            // Machine bucket keys used for chart aggregation joins
            'lead_time_buckets',
            'length_of_stay_labels',
            'occupancy_guest_labels',
            'historical_days',
            'future_days',
            'past_days',
            'max_future_days',
            'rolling_days',
            'override_months',
            'forward_days',
            'max_range_days',
        ];

        $result = [];

        foreach ($node as $key => $value) {
            if (in_array($key, $skipValueTranslationKeys, true)) {
                $result[$key] = $value;

                continue;
            }

            if ($key === 'columns' || $key === 'header_actions' || $key === 'legend' || $key === 'views' || $key === 'reports' || $key === 'categories' || $key === 'revenue_lines') {
                $result[$key] = array_map(function ($item) {
                    if (! is_array($item)) {
                        return is_string($item) ? __($item) : $item;
                    }

                    return $this->translateHotelPmsUiLabeledRow($item);
                }, $value);

                continue;
            }

            if ($key === 'tabs' || $key === 'statuses' || $key === 'stats' || $key === 'filter_options' || $key === 'genders' || $key === 'reasons') {
                $result[$key] = [];
                foreach ($value as $mapKey => $mapValue) {
                    $result[$key][$mapKey] = is_string($mapValue) ? __($mapValue) : $this->translateHotelPmsUiNode($mapValue);
                }

                continue;
            }

            if ($key === 'settlement' || $key === 'invoices' || $key === 'unsettled' || $key === 'monthly_pl') {
                $result[$key] = $this->translateHotelPmsUiNode($value);

                continue;
            }

            if ($key === 'title' || $key === 'label' || $key === 'expense_fallback_label' || $key === 'purchase_fallback_label' || $key === 'floor_view_label') {
                $result[$key] = is_string($value) ? __($value) : $this->translateHotelPmsUiNode($value);

                continue;
            }

            $result[$key] = $this->translateHotelPmsUiNode($value);
        }

        return $result;
    }

    /** @param  array<string, mixed>  $row */
    protected function translateHotelPmsUiLabeledRow(array $row): array
    {
        foreach (['label', 'title'] as $labelKey) {
            if (isset($row[$labelKey]) && is_string($row[$labelKey]) && $row[$labelKey] !== '') {
                $row[$labelKey] = __($row[$labelKey]);
            }
        }

        foreach ($row as $nestedKey => $nestedValue) {
            if (in_array($nestedKey, ['key', 'route', 'modal', 'implemented', 'state', 'date_param'], true)) {
                continue;
            }
            if (is_array($nestedValue)) {
                $row[$nestedKey] = $this->translateHotelPmsUiNode($nestedValue);
            }
        }

        return $row;
    }
}