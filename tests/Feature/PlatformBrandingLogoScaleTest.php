<?php

namespace Tests\Feature;

use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformBrandingLogoScaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_logo_scale_is_saved_with_platform_branding(): void
    {
        $settings = app(PlatformSettingsService::class);
        $settings->updateBranding([
            'brand_color' => '#940000',
            'brand_color_dark' => '#7a0000',
            'sidebar_logo_scale' => '2.4',
        ]);

        $this->assertSame(2.4, (float) $settings->branding()['sidebar_logo_scale']);
    }
}
