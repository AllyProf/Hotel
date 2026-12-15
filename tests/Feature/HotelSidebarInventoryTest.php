<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HotelSidebarInventoryTest extends TestCase
{
    public function test_original_sidebar_with_current_operations_and_security(): void
    {
        $config = require config_path('hotel_sidebar.php');

        $this->assertSame('My Hotel SaaS', $config['account_group']['label']);
        $this->assertSame(
            ['channel_manager_rms', 'pms', 'operations', 'erp', 'physical_security', 'analytics', 'booking_engine'],
            collect($config['groups'])->pluck('key')->all()
        );

        $this->assertSame('Dashboard', $config['groups'][1]['items'][0]['label']);
        $this->assertSame('hotel.dashboard', $config['groups'][1]['items'][0]['route']);

        foreach (array_merge([$config['account_group']], $config['groups']) as $group) {
            foreach ($group['items'] as $item) {
                $route = $item['route'] ?? null;
                if (! $route) {
                    continue;
                }
                $this->assertTrue(Route::has($route), "Missing route: {$route}");
            }
        }

        $opsLabels = collect($config['groups'][2]['items'])->pluck('label')->all();
        $this->assertContains('Departments', $opsLabels);
        $this->assertContains('Ops Tasks', $opsLabels);

        $secLabels = collect($config['groups'][4]['items'])->pluck('label')->all();
        $this->assertContains('Security Dashboard', $secLabels);
        $this->assertContains('CCTV & Devices', $secLabels);
    }
}
