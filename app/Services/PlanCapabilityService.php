<?php

namespace App\Services;

class PlanCapabilityService
{
    /** @return array<string, array{label: string, module: string, group: string}> */
    public function catalog(): array
    {
        $catalog = config('plan_capabilities.catalog', []);

        return is_array($catalog) ? $catalog : [];
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->catalog());
    }

    public function label(string $key): string
    {
        return (string) ($this->catalog()[$key]['label'] ?? $key);
    }

    public function moduleFor(string $key): ?string
    {
        $module = $this->catalog()[$key]['module'] ?? null;

        return is_string($module) && $module !== '' ? $module : null;
    }

    /** @return array<string, list<array{key: string, label: string, module: string}>> */
    public function grouped(): array
    {
        $groups = [];

        foreach ($this->catalog() as $key => $meta) {
            $group = (string) ($meta['group'] ?? 'Other');
            $groups[$group][] = [
                'key' => $key,
                'label' => (string) ($meta['label'] ?? $key),
                'module' => (string) ($meta['module'] ?? ''),
            ];
        }

        return $groups;
    }

    /** @return list<string> */
    public function packForTier(string $tier): array
    {
        $packs = config('plan_capabilities.tier_packs', []);
        $pack = is_array($packs[$tier] ?? null) ? $packs[$tier] : [];

        if (in_array('*', $pack, true)) {
            return $this->keys();
        }

        return array_values(array_filter($pack, fn ($key) => is_string($key) && isset($this->catalog()[$key])));
    }
}
