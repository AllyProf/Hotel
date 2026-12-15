<?php

namespace App\Services\Auth;

use App\Models\Hotel;
use App\Services\HotelSettingsService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

class HotelAccessPolicyService
{
    public function __construct(private HotelSettingsService $settingsService) {}

    /** @return array<string, mixed> */
    public function settings(Hotel $hotel): array
    {
        $settings = $this->settingsService->ensureDefaults($hotel);
        $hr = is_array($settings->hr) ? $settings->hr : $this->settingsService->defaultHr();
        $defaults = $this->settingsService->defaultHr()['access'] ?? [];
        $access = is_array($hr['access'] ?? null) ? $hr['access'] : [];

        return array_merge($defaults, $access);
    }

    /** @return array{max_attempts: int, lockout_minutes: int} */
    public function lockoutConfig(Hotel $hotel): array
    {
        $access = $this->settings($hotel);

        return [
            'max_attempts' => max(1, (int) ($access['lockout_max_attempts'] ?? 5)),
            'lockout_minutes' => max(1, (int) ($access['lockout_minutes'] ?? 15)),
        ];
    }

    /** @return array{ttl_minutes: int, max_resends: int} */
    public function invitationConfig(Hotel $hotel): array
    {
        $access = $this->settings($hotel);

        return [
            'ttl_minutes' => max(5, (int) ($access['invitation_ttl_minutes'] ?? 60)),
            'max_resends' => max(0, (int) ($access['invitation_max_resends'] ?? 5)),
        ];
    }

    public function isIpAllowed(Hotel $hotel, ?string $ip): bool
    {
        if ($ip === null || $ip === '') {
            return true;
        }

        $allowed = $this->settings($hotel)['allowed_ips'] ?? [];
        if (! is_array($allowed) || $allowed === []) {
            return true;
        }

        $allowed = array_values(array_filter(array_map('trim', $allowed)));

        return in_array($ip, $allowed, true);
    }

    public function isWithinAccessWindow(Hotel $hotel, ?CarbonInterface $at = null): bool
    {
        $access = $this->settings($hotel);
        $days = $access['access_days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
        if (! is_array($days) || $days === []) {
            return true;
        }

        $timezone = $access['timezone'] ?? $hotel->timezone ?? config('app.timezone');
        $moment = $at ? Carbon::parse($at)->timezone($timezone) : Date::now($timezone);
        $dayKey = strtolower($moment->format('D'));
        $dayMap = [
            'mon' => 'mon',
            'tue' => 'tue',
            'wed' => 'wed',
            'thu' => 'thu',
            'fri' => 'fri',
            'sat' => 'sat',
            'sun' => 'sun',
        ];
        $normalizedDays = collect($days)->map(fn ($d) => strtolower((string) $d))->all();
        if (! in_array($dayKey, $normalizedDays, true) && ! in_array($dayMap[$dayKey] ?? $dayKey, $normalizedDays, true)) {
            return false;
        }

        $start = (string) ($access['access_start'] ?? '00:00');
        $end = (string) ($access['access_end'] ?? '23:59');
        $time = $moment->format('H:i');

        if ($start <= $end) {
            return $time >= $start && $time <= $end;
        }

        return $time >= $start || $time <= $end;
    }

    /** @return array{0: bool, 1: string|null} */
    public function canAccess(Hotel $hotel, Request $request): array
    {
        $ip = $request->ip();
        if (! $this->isIpAllowed($hotel, $ip)) {
            return [false, __('Sign-in is not allowed from this network location.')];
        }

        if (! $this->isWithinAccessWindow($hotel)) {
            return [false, __('Sign-in is outside your hotel\'s allowed access hours.')];
        }

        return [true, null];
    }

    public function assertCanAccess(Hotel $hotel, Request $request): void
    {
        [$ok, $message] = $this->canAccess($hotel, $request);
        if (! $ok) {
            throw new AuthorizationException($message ?? __('Access denied.'));
        }
    }

    public function auditRetentionDays(Hotel $hotel): ?int
    {
        $value = $this->settings($hotel)['audit_retention_days'] ?? null;
        if ($value === null || $value === '') {
            return null;
        }

        return max(30, (int) $value);
    }

    /** @param  array<string, mixed>  $patch */
    public function updateAccess(Hotel $hotel, array $patch): void
    {
        $settings = $this->settingsService->ensureDefaults($hotel);
        $hr = is_array($settings->hr) ? $settings->hr : $this->settingsService->defaultHr();
        $defaults = $this->settingsService->defaultHr()['access'];
        $current = is_array($hr['access'] ?? null) ? $hr['access'] : [];
        $hr['access'] = array_merge($defaults, $current, $patch);
        $settings->update(['hr' => $hr]);
    }
}