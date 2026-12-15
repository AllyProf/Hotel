<?php

namespace App\Auditing\Support;

use Illuminate\Database\Eloquent\Model;

class AuditDiff
{
    /**
     * @param  array<int, string>|null  $only
     * @param  array<int, string>  $ignore
     * @return array{old: array<string, mixed>, new: array<string, mixed>}
     */
    public static function forModel(Model $model, string $event, ?array $only = null, array $ignore = []): array
    {
        $sensitive = array_map('strtolower', config('auditing.sensitive_keys', []));
        $ignore = array_map('strtolower', $ignore);

        if ($event === 'created') {
            $attrs = self::filter($model->getAttributes(), $only, $ignore, $sensitive);

            return ['old' => [], 'new' => self::normalize($attrs)];
        }

        if ($event === 'deleted') {
            $attrs = self::filter($model->getOriginal() ?: $model->getAttributes(), $only, $ignore, $sensitive);

            return ['old' => self::normalize($attrs), 'new' => []];
        }

        $changes = $model->getChanges();
        if ($changes === []) {
            return ['old' => [], 'new' => []];
        }

        $old = [];
        $new = [];
        foreach ($changes as $key => $value) {
            if ($only !== null && ! in_array($key, $only, true)) {
                continue;
            }
            if (in_array(strtolower($key), $ignore, true) || in_array(strtolower($key), $sensitive, true)) {
                continue;
            }
            $old[$key] = self::normalizeValue($model->getOriginal($key));
            $new[$key] = self::normalizeValue($value);
        }

        return ['old' => $old, 'new' => $new];
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @param  array<int, string>|null  $only
     * @param  array<int, string>  $ignore
     * @param  array<int, string>  $sensitive
     * @return array<string, mixed>
     */
    private static function filter(array $attrs, ?array $only, array $ignore, array $sensitive): array
    {
        $out = [];
        foreach ($attrs as $key => $value) {
            if ($only !== null && ! in_array($key, $only, true)) {
                continue;
            }
            if (in_array(strtolower((string) $key), $ignore, true) || in_array(strtolower((string) $key), $sensitive, true)) {
                continue;
            }
            $out[$key] = $value;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @return array<string, mixed>
     */
    private static function normalize(array $attrs): array
    {
        $out = [];
        foreach ($attrs as $key => $value) {
            $out[$key] = self::normalizeValue($value);
        }

        return $out;
    }

    private static function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (is_string($value) && strlen($value) > 2000) {
            return substr($value, 0, 2000).'…';
        }

        if (is_array($value)) {
            $encoded = json_encode($value);
            if (is_string($encoded) && strlen($encoded) > 4000) {
                return ['_truncated' => true, 'bytes' => strlen($encoded)];
            }
        }

        return $value;
    }
}
