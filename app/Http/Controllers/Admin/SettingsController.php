<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ChannelManagerApiTester;
use App\Services\PlatformActivityLogger;
use App\Services\PlatformIntegrationService;
use App\Services\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    public function __construct(
        private PlatformSettingsService $settings,
        private PlatformIntegrationService $integrations,
        private ChannelManagerApiTester $apiTester,
        private PlatformActivityLogger $activity,
    ) {}

    public function index(Request $request): View
    {
        $this->settings->ensure();
        $tabs = $this->settings->tabs();
        $tab = (string) $request->query('tab', 'general');
        if (! array_key_exists($tab, $tabs)) {
            $tab = 'general';
        }

        $general = $this->settings->general();
        $branding = $this->settings->branding();
        $security = $this->settings->security();
        $communications = $this->settings->communications();
        $hotelDefaults = $this->settings->hotelDefaults();
        $backup = $this->settings->backup();
        $billing = $this->settings->billing();
        $backups = $tab === 'backup' ? $this->settings->listBackups() : [];

        $channelManager = null;
        $cmEndpoints = [];
        $testReport = session('cm_test_report');
        $cmDoc = config('channel_manager_integration');
        $otas = config('otas', []);
        if ($tab === 'integrations') {
            $channelManager = $this->integrations->channelManagerForDisplay();
            foreach (config('channel_manager_integration.endpoints', []) as $endpoint) {
                $cmEndpoints[] = array_merge($endpoint, [
                    'url' => $this->integrations->resolveEndpointUrl($channelManager, $endpoint['path']),
                ]);
            }
        }

        $timezones = timezone_identifiers_list();

        return view('admin.settings.index', compact(
            'tabs',
            'tab',
            'general',
            'branding',
            'security',
            'communications',
            'hotelDefaults',
            'backup',
            'billing',
            'backups',
            'channelManager',
            'cmEndpoints',
            'testReport',
            'cmDoc',
            'otas',
            'timezones'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $tab = (string) $request->input('tab', 'general');

        match ($tab) {
            'general' => $this->updateGeneral($request),
            'branding' => $this->updateBranding($request),
            'security' => $this->updateSecurity($request),
            'communications' => $this->updateCommunications($request),
            'defaults' => $this->updateDefaults($request),
            'backup' => $this->updateBackup($request),
            'billing' => $this->updateBilling($request),
            default => null,
        };

        $this->activity->log('platform.settings.updated', 'Updated platform settings tab: '.$tab);

        return redirect()
            ->route('admin.settings.index', ['tab' => $tab])
            ->with('success', __('Settings saved successfully.'));
    }

    public function runBackup(): RedirectResponse
    {
        $keep = (int) ($this->settings->backup()['keep_days'] ?? 14);
        $exit = Artisan::call('hotel:backup-database', ['--keep' => max(1, $keep)]);
        $output = trim(Artisan::output());

        if ($exit === 0) {
            $this->activity->log('platform.backup.ran', 'Manual database backup completed');

            return redirect()
                ->route('admin.settings.index', ['tab' => 'backup'])
                ->with('success', $output !== '' ? $output : __('Backup completed.'));
        }

        return redirect()
            ->route('admin.settings.index', ['tab' => 'backup'])
            ->with('error', $output !== '' ? $output : __('Backup failed.'));
    }

    public function downloadBackup(string $file): BinaryFileResponse|RedirectResponse
    {
        $safe = basename($file);
        if ($safe !== $file || ! preg_match('/^hotel_.+\.(sql|sqlite)$/i', $safe)) {
            abort(404);
        }

        $path = storage_path('app/backups/'.$safe);
        if (! File::exists($path)) {
            abort(404);
        }

        return response()->download($path, $safe);
    }

    private function updateGeneral(Request $request): void
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'default_locale' => ['required', Rule::in(['en', 'sw'])],
            'default_currency' => ['required', 'string', 'size:3'],
            'default_timezone' => ['required', 'timezone'],
            'report_timezone' => ['required', 'timezone'],
        ]);

        $this->settings->updateGeneral($validated);
    }

    private function updateBranding(Request $request): void
    {
        $validated = $request->validate([
            'brand_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_color_dark' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sidebar_logo_scale' => ['required', 'numeric', 'min:1', 'max:3'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'favicon' => ['nullable', 'image', 'max:512'],
            'login_background' => ['nullable', 'image', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
            'remove_login_background' => ['nullable', 'boolean'],
        ]);

        $this->settings->updateBranding($validated, [
            'logo' => $request->file('logo'),
            'favicon' => $request->file('favicon'),
            'login_background' => $request->file('login_background'),
        ]);
    }

    private function updateSecurity(Request $request): void
    {
        $validated = $request->validate([
            'session_lifetime_minutes' => ['required', 'integer', 'min:15', 'max:10080'],
            'password_min_length' => ['required', 'integer', 'min:6', 'max:32'],
        ]);

        $validated['two_factor_platform_owner'] = $request->boolean('two_factor_platform_owner');
        $validated['two_factor_hotel_admin'] = $request->boolean('two_factor_hotel_admin');
        $validated['password_require_mixed_case'] = $request->boolean('password_require_mixed_case');
        $validated['password_require_numbers'] = $request->boolean('password_require_numbers');
        $validated['password_require_uncompromised'] = $request->boolean('password_require_uncompromised');

        $this->settings->updateSecurity($validated);
    }

    private function updateCommunications(Request $request): void
    {
        $validated = $request->validate([
            'mail_from_name' => ['nullable', 'string', 'max:120'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_reply_to' => ['nullable', 'email', 'max:255'],
            'sms_provider' => ['nullable', 'string', 'max:80'],
            'sms_api_key' => ['nullable', 'string', 'max:255'],
            'sms_sender_id' => ['nullable', 'string', 'max:40'],
        ]);
        $validated['sms_enabled'] = $request->boolean('sms_enabled');

        $this->settings->updateCommunications($validated);
    }

    private function updateDefaults(Request $request): void
    {
        $validated = $request->validate([
            'deposit_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cancellation_hours' => ['nullable', 'integer', 'min:0', 'max:8760'],
            'no_show_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_locale' => ['required', Rule::in(['en', 'sw'])],
            'housekeeping_turnaround_hours' => ['nullable', 'integer', 'min:0', 'max:168'],
            'welcome_message' => ['nullable', 'string', 'max:5000'],
            'house_rules' => ['nullable', 'string', 'max:10000'],
            'children_policy' => ['nullable', 'string', 'max:5000'],
        ]);
        $validated['tax_inclusive'] = $request->boolean('tax_inclusive');
        $validated['deposit_required'] = $request->boolean('deposit_required');
        $validated['send_confirmation_email'] = $request->boolean('send_confirmation_email');
        $validated['send_confirmation_sms'] = $request->boolean('send_confirmation_sms');
        $validated['pets_allowed'] = $request->boolean('pets_allowed');
        $validated['smoking_allowed'] = $request->boolean('smoking_allowed');

        $this->settings->updateHotelDefaults($validated);
    }

    private function updateBackup(Request $request): void
    {
        $validated = $request->validate([
            'keep_days' => ['required', 'integer', 'min:1', 'max:365'],
            'schedule_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
        ]);
        $validated['enabled'] = $request->boolean('enabled');

        $this->settings->updateBackup($validated);
    }

    private function updateBilling(Request $request): void
    {
        $validated = $request->validate([
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'tax_label' => ['required', 'string', 'max:40'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_currency' => ['required', 'string', 'size:3'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_tin' => ['nullable', 'string', 'max:60'],
        ]);

        $this->settings->updateBilling($validated);
    }
}
