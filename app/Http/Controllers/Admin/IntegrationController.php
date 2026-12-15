<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ChannelManagerApiTester;
use App\Services\PlatformActivityLogger;
use App\Services\PlatformIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    public function __construct(
        private PlatformIntegrationService $integrations,
        private ChannelManagerApiTester $apiTester,
        private PlatformActivityLogger $activity,
    ) {}

    public function index(): RedirectResponse
    {
        return redirect()->route('admin.settings.index', ['tab' => 'integrations']);
    }

    public function updateChannelManager(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled');
        $current = $this->integrations->channelManagerForDisplay();
        $hasWebhookPassword = ! empty($current['has_webhook_password']);

        $validated = $request->validate([
            'provider_name' => ['nullable', 'string', 'max:120'],
            'base_url' => ['nullable', 'url', 'max:255'],
            'partner_id' => ['nullable', 'string', 'max:120'],
            'api_username' => ['nullable', 'string', 'max:120'],
            'api_password' => ['nullable', 'string', 'max:255'],
            'webhook_username' => [$enabled ? 'required' : 'nullable', 'string', 'max:120'],
            'webhook_password' => [$enabled && ! $hasWebhookPassword ? 'required' : 'nullable', 'string', 'max:255'],
            'webhook_path' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['enabled'] = $enabled;
        $validated['use_sandbox'] = $request->boolean('use_sandbox');

        $this->integrations->updateChannelManager($validated);
        $this->activity->log('integrations.channel_manager.updated', 'Updated Channel Manager integration settings');

        return redirect()
            ->to(route('admin.settings.index', ['tab' => 'integrations']).'#cm-integration')
            ->with('success', __('Channel Manager integration settings saved.'));
    }

    public function testApis(): RedirectResponse
    {
        $report = $this->apiTester->runAll();

        $message = sprintf(
            'API tests complete: %d passed, %d failed out of %d.',
            $report['summary']['passed'],
            $report['summary']['failed'],
            $report['summary']['total']
        );

        return redirect()
            ->to(route('admin.settings.index', ['tab' => 'integrations']).'#cm-api-tests')
            ->with('success', $message)
            ->with('cm_test_report', $report);
    }
}
