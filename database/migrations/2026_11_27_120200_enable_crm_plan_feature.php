<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $feature = 'crm_leads_management_system';

        DB::table('plans')->orderBy('id')->each(function ($plan) use ($feature) {
            $features = json_decode($plan->features ?? '[]', true);
            if (! is_array($features)) {
                $features = [];
            }

            if (in_array($feature, $features, true)) {
                return;
            }

            if (($plan->slug ?? '') === 'starter') {
                return;
            }

            $features[] = $feature;
            DB::table('plans')->where('id', $plan->id)->update([
                'features' => json_encode(array_values($features)),
            ]);
        });
    }

    public function down(): void
    {
        $feature = 'crm_leads_management_system';

        DB::table('plans')->orderBy('id')->each(function ($plan) use ($feature) {
            $features = json_decode($plan->features ?? '[]', true);
            if (! is_array($features) || ! in_array($feature, $features, true)) {
                return;
            }

            $features = array_values(array_filter($features, fn ($item) => $item !== $feature));
            DB::table('plans')->where('id', $plan->id)->update([
                'features' => json_encode($features),
            ]);
        });
    }
};