<?php

namespace App\Services;

use App\Models\PlatformSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PlatformSettingsService
{
    public function __construct(private HotelSettingsService $hotelSettings) {}

    /** @return array<string, string> */
    public function tabs(): array
    {
        return [
            'general' => 'General',
            'branding' => 'Branding',
            'security' => 'Security',
            'communications' => 'Communications',
            'integrations' => 'Integrations',
            'defaults' => 'Hotel defaults',
            'backup' => 'Backup',
            'billing' => 'Billing',
        ];
    }

    public function ensure(): PlatformSetting
    {
        $setting = PlatformSetting::current();
        $dirty = false;

        foreach ([
            'general' => $this->defaultGeneral(),
            'branding' => $this->defaultBranding(),
            'security' => $this->defaultSecurity(),
            'communications' => $this->defaultCommunications(),
            'hotel_defaults' => $this->defaultHotelDefaults(),
            'backup' => $this->defaultBackup(),
            'billing' => $this->defaultBilling(),
        ] as $key => $defaults) {
            if (! is_array($setting->{$key})) {
                $setting->{$key} = $defaults;
                $dirty = true;
            } else {
                $merged = array_replace_recursive($defaults, $setting->{$key});
                if ($merged !== $setting->{$key}) {
                    $setting->{$key} = $merged;
                    $dirty = true;
                }
            }
        }

        if ($dirty) {
            $setting->save();
        }

        return $setting->fresh();
    }

    /** @return array<string, mixed> */
    public function defaultGeneral(): array
    {
        return [
            'app_name' => config('app.name', 'Hotel SaaS'),
            'support_email' => '',
            'support_phone' => '',
            'default_locale' => 'en',
            'default_currency' => 'TZS',
            'default_timezone' => config('app.timezone', 'Africa/Dar_es_Salaam'),
            'report_timezone' => config('app.timezone', 'Africa/Dar_es_Salaam'),
        ];
    }

    /** @return array<string, mixed> */
    public function defaultBranding(): array
    {
        return [
            'brand_color' => '#940000',
            'brand_color_dark' => '#7a0000',
            'sidebar_logo_scale' => 1.5,
            'logo_path' => null,
            'favicon_path' => null,
            'login_background_path' => null,
        ];
    }

    /** @return array<string, mixed> */
    public function defaultSecurity(): array
    {
        return [
            'two_factor_platform_owner' => true,
            'two_factor_hotel_admin' => true,
            'session_lifetime_minutes' => (int) config('session.lifetime', 120),
            'password_min_length' => 8,
            'password_require_mixed_case' => true,
            'password_require_numbers' => true,
            'password_require_uncompromised' => true,
        ];
    }

    /** @return array<string, mixed> */
    public function defaultCommunications(): array
    {
        return [
            'mail_from_name' => config('mail.from.name', config('app.name', 'Hotel SaaS')),
            'mail_from_address' => config('mail.from.address', ''),
            'mail_reply_to' => '',
            'sms_enabled' => false,
            'sms_provider' => '',
            'sms_api_key' => null,
            'sms_sender_id' => '',
        ];
    }

    /** @return array<string, mixed> */
    public function defaultHotelDefaults(): array
    {
        return [
            'operations' => $this->hotelSettings->defaultOperations(),
            'guest' => [
                'send_confirmation_email' => true,
                'send_confirmation_sms' => false,
                'welcome_message' => '',
                'house_rules' => '',
                'pets_allowed' => false,
                'smoking_allowed' => false,
                'children_policy' => '',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function defaultBackup(): array
    {
        return [
            'enabled' => true,
            'keep_days' => 14,
            'schedule_time' => '02:15',
            'last_run_at' => null,
            'last_run_status' => null,
            'last_run_path' => null,
        ];
    }

    /** @return array<string, mixed> */
    public function defaultBilling(): array
    {
        return [
            'invoice_prefix' => 'SAAS',
            'tax_label' => 'VAT',
            'tax_percent' => 0,
            'default_currency' => 'TZS',
            'company_name' => config('app.name', 'Hotel SaaS'),
            'company_address' => '',
            'company_tin' => '',
        ];
    }

    /** @return array<string, mixed> */
    public function general(): array
    {
        return array_replace_recursive($this->defaultGeneral(), $this->ensure()->general ?? []);
    }

    /** @return array<string, mixed> */
    public function branding(): array
    {
        return array_replace_recursive($this->defaultBranding(), $this->ensure()->branding ?? []);
    }

    /** @return array<string, mixed> */
    public function security(): array
    {
        return array_replace_recursive($this->defaultSecurity(), $this->ensure()->security ?? []);
    }

    /** @return array<string, mixed> */
    public function communications(): array
    {
        $comms = array_replace_recursive($this->defaultCommunications(), $this->ensure()->communications ?? []);
        $comms['has_sms_api_key'] = ! empty($comms['sms_api_key']);
        unset($comms['sms_api_key']);

        return $comms;
    }

    /** @return array<string, mixed> */
    public function hotelDefaults(): array
    {
        return array_replace_recursive($this->defaultHotelDefaults(), $this->ensure()->hotel_defaults ?? []);
    }

    /** @return array<string, mixed> */
    public function backup(): array
    {
        return array_replace_recursive($this->defaultBackup(), $this->ensure()->backup ?? []);
    }

    /** @return array<string, mixed> */
    public function billing(): array
    {
        return array_replace_recursive($this->defaultBilling(), $this->ensure()->billing ?? []);
    }

    public function appName(): string
    {
        $name = trim((string) ($this->general()['app_name'] ?? ''));
        if ($name === '' || strcasecmp($name, 'Laravel') === 0) {
            return 'Hotel SaaS';
        }

        return $name;
    }

    public function logoUrl(): ?string
    {
        $path = $this->branding()['logo_path'] ?? null;

        return $path ? Storage::disk('public')->url($path) : null;
    }

    public function faviconUrl(): ?string
    {
        $path = $this->branding()['favicon_path'] ?? null;

        return $path ? Storage::disk('public')->url($path) : null;
    }

    public function loginBackgroundUrl(): ?string
    {
        $path = $this->branding()['login_background_path'] ?? null;

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** @param  array<string, mixed>  $data */
    public function updateGeneral(array $data): void
    {
        $setting = $this->ensure();
        $setting->general = array_replace_recursive($this->defaultGeneral(), [
            'app_name' => trim((string) ($data['app_name'] ?? '')),
            'support_email' => trim((string) ($data['support_email'] ?? '')),
            'support_phone' => trim((string) ($data['support_phone'] ?? '')),
            'default_locale' => $data['default_locale'] ?? 'en',
            'default_currency' => strtoupper((string) ($data['default_currency'] ?? 'TZS')),
            'default_timezone' => $data['default_timezone'] ?? config('app.timezone'),
            'report_timezone' => $data['report_timezone'] ?? config('app.timezone'),
        ]);
        $setting->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function updateBranding(array $data, array $files = []): void
    {
        $setting = $this->ensure();
        $branding = array_replace_recursive($this->defaultBranding(), is_array($setting->branding) ? $setting->branding : []);

        $branding['brand_color'] = $data['brand_color'] ?? $branding['brand_color'];
        $branding['brand_color_dark'] = $data['brand_color_dark'] ?? $branding['brand_color_dark'];
        $branding['sidebar_logo_scale'] = round(max(1, min(3, (float) ($data['sidebar_logo_scale'] ?? $branding['sidebar_logo_scale'] ?? 1.5))), 1);

        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path', 'login_background' => 'login_background_path'] as $input => $column) {
            if (! empty($data['remove_'.$input])) {
                $this->deletePublicFile($branding[$column] ?? null);
                $branding[$column] = null;
            }
            if (! empty($files[$input]) && $files[$input] instanceof UploadedFile) {
                $this->deletePublicFile($branding[$column] ?? null);
                $branding[$column] = $files[$input]->store('platform/branding', 'public');
            }
        }

        $setting->branding = $branding;
        $setting->save();
    }

    /** @param  array<string, mixed>  $data */
    public function updateSecurity(array $data): void
    {
        $setting = $this->ensure();
        $setting->security = array_replace_recursive($this->defaultSecurity(), [
            'two_factor_platform_owner' => (bool) ($data['two_factor_platform_owner'] ?? false),
            'two_factor_hotel_admin' => (bool) ($data['two_factor_hotel_admin'] ?? false),
            'session_lifetime_minutes' => max(15, min(10080, (int) ($data['session_lifetime_minutes'] ?? 120))),
            'password_min_length' => max(6, min(32, (int) ($data['password_min_length'] ?? 8))),
            'password_require_mixed_case' => (bool) ($data['password_require_mixed_case'] ?? false),
            'password_require_numbers' => (bool) ($data['password_require_numbers'] ?? false),
            'password_require_uncompromised' => (bool) ($data['password_require_uncompromised'] ?? false),
        ]);
        $setting->save();
    }

    /** @param  array<string, mixed>  $data */
    public function updateCommunications(array $data): void
    {
        $setting = $this->ensure();
        $current = array_replace_recursive($this->defaultCommunications(), is_array($setting->communications) ? $setting->communications : []);

        $current['mail_from_name'] = trim((string) ($data['mail_from_name'] ?? ''));
        $current['mail_from_address'] = trim((string) ($data['mail_from_address'] ?? ''));
        $current['mail_reply_to'] = trim((string) ($data['mail_reply_to'] ?? ''));
        $current['sms_enabled'] = (bool) ($data['sms_enabled'] ?? false);
        $current['sms_provider'] = trim((string) ($data['sms_provider'] ?? ''));
        $current['sms_sender_id'] = trim((string) ($data['sms_sender_id'] ?? ''));

        $smsKey = trim((string) ($data['sms_api_key'] ?? ''));
        if ($smsKey !== '') {
            $current['sms_api_key'] = Crypt::encryptString($smsKey);
        }

        $setting->communications = $current;
        $setting->save();
    }

    /** @param  array<string, mixed>  $data */
    public function updateHotelDefaults(array $data): void
    {
        $setting = $this->ensure();
        $ops = $this->hotelSettings->defaultOperations();
        $guest = $this->defaultHotelDefaults()['guest'];

        $setting->hotel_defaults = [
            'operations' => [
                'tax_inclusive' => (bool) ($data['tax_inclusive'] ?? false),
                'deposit_required' => (bool) ($data['deposit_required'] ?? false),
                'deposit_percent' => max(0, min(100, (float) ($data['deposit_percent'] ?? 0))),
                'cancellation_hours' => max(0, (int) ($data['cancellation_hours'] ?? 24)),
                'no_show_fee_percent' => max(0, min(100, (float) ($data['no_show_fee_percent'] ?? 100))),
                'default_locale' => in_array(($data['default_locale'] ?? 'en'), ['en', 'sw'], true) ? $data['default_locale'] : 'en',
                'housekeeping_turnaround_hours' => max(0, (int) ($data['housekeeping_turnaround_hours'] ?? 2)),
            ] + $ops,
            'guest' => [
                'send_confirmation_email' => (bool) ($data['send_confirmation_email'] ?? false),
                'send_confirmation_sms' => (bool) ($data['send_confirmation_sms'] ?? false),
                'welcome_message' => (string) ($data['welcome_message'] ?? ''),
                'house_rules' => (string) ($data['house_rules'] ?? ''),
                'pets_allowed' => (bool) ($data['pets_allowed'] ?? false),
                'smoking_allowed' => (bool) ($data['smoking_allowed'] ?? false),
                'children_policy' => (string) ($data['children_policy'] ?? ''),
            ] + $guest,
        ];
        $setting->save();
    }

    /** @param  array<string, mixed>  $data */
    public function updateBackup(array $data): void
    {
        $setting = $this->ensure();
        $current = array_replace_recursive($this->defaultBackup(), is_array($setting->backup) ? $setting->backup : []);
        $current['enabled'] = (bool) ($data['enabled'] ?? false);
        $current['keep_days'] = max(1, min(365, (int) ($data['keep_days'] ?? 14)));
        $time = (string) ($data['schedule_time'] ?? '02:15');
        if (! preg_match('/^\d{2}:\d{2}$/', $time)) {
            $time = '02:15';
        }
        $current['schedule_time'] = $time;
        $setting->backup = $current;
        $setting->save();
    }

    /** @param  array<string, mixed>  $data */
    public function updateBilling(array $data): void
    {
        $setting = $this->ensure();
        $setting->billing = array_replace_recursive($this->defaultBilling(), [
            'invoice_prefix' => strtoupper(trim((string) ($data['invoice_prefix'] ?? 'SAAS'))),
            'tax_label' => trim((string) ($data['tax_label'] ?? 'VAT')),
            'tax_percent' => max(0, min(100, (float) ($data['tax_percent'] ?? 0))),
            'default_currency' => strtoupper(trim((string) ($data['default_currency'] ?? 'TZS'))),
            'company_name' => trim((string) ($data['company_name'] ?? '')),
            'company_address' => trim((string) ($data['company_address'] ?? '')),
            'company_tin' => trim((string) ($data['company_tin'] ?? '')),
        ]);
        $setting->save();
    }

    /** @param  array{status: string, path?: string|null}  $result */
    public function markBackupRun(array $result): void
    {
        $setting = $this->ensure();
        $backup = array_replace_recursive($this->defaultBackup(), is_array($setting->backup) ? $setting->backup : []);
        $backup['last_run_at'] = now()->toDateTimeString();
        $backup['last_run_status'] = $result['status'];
        $backup['last_run_path'] = $result['path'] ?? null;
        $setting->backup = $backup;
        $setting->save();
    }

    /** @return list<array{name: string, path: string, size: int, modified: int}> */
    public function listBackups(): array
    {
        $dir = storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            return [];
        }

        $files = collect(File::files($dir))
            ->filter(fn ($f) => preg_match('/\.(sql|sqlite)$/i', $f->getFilename()))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        return $files->map(fn ($f) => [
            'name' => $f->getFilename(),
            'path' => $f->getPathname(),
            'size' => $f->getSize(),
            'modified' => $f->getMTime(),
        ])->all();
    }

    /** @return array<string, mixed> */
    public function operationsDefaultsForNewHotels(): array
    {
        return array_replace_recursive(
            $this->hotelSettings->defaultOperations(),
            $this->hotelDefaults()['operations'] ?? []
        );
    }

    /** @return array<string, mixed> */
    public function guestDefaultsForNewHotels(): array
    {
        return array_replace_recursive(
            $this->hotelSettings->defaultGuest(),
            $this->hotelDefaults()['guest'] ?? []
        );
    }

    public function applyRuntimeConfig(): void
    {
        try {
            $general = $this->general();
            $security = $this->security();
            $comms = array_replace_recursive($this->defaultCommunications(), $this->ensure()->communications ?? []);
            $branding = $this->branding();

            if (! empty($general['app_name'])) {
                config(['app.name' => $general['app_name']]);
            }
            if (! empty($general['default_timezone'])) {
                config(['app.timezone' => $general['default_timezone']]);
                date_default_timezone_set($general['default_timezone']);
            }
            if (! empty($security['session_lifetime_minutes'])) {
                config(['session.lifetime' => (int) $security['session_lifetime_minutes']]);
            }
            if (! empty($comms['mail_from_address'])) {
                config(['mail.from.address' => $comms['mail_from_address']]);
            }
            if (! empty($comms['mail_from_name'])) {
                config(['mail.from.name' => $comms['mail_from_name']]);
            }
            config([
                'platform.branding.color' => $branding['brand_color'] ?? '#940000',
                'platform.branding.color_dark' => $branding['brand_color_dark'] ?? '#7a0000',
            ]);
        } catch (\Throwable) {
            // DB may be unavailable during early boot / migrate.
        }
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
