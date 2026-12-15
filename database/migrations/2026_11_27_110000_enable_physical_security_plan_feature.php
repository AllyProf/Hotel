<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $feature = 'physical_security_management';

        DB::table('plans')->orderBy('id')->each(function ($plan) use ($feature) {
            $features = json_decode($plan->features ?? '[]', true);
            if (! is_array($features)) {
                $features = [];
            }

            if (in_array($feature, $features, true)) {
                return;
            }

            // Starter stays lean; Professional+ and custom plans get security.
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
        $feature = 'physical_security_management';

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
