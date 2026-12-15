<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\PlatformActivityLog;
use App\Services\Auth\HotelAccessPolicyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneAuditEventsCommand extends Command
{
    protected $signature = 'hotel:prune-audit-events {--days= : Override retention days from config} {--no-archive : Skip JSONL archive before delete}';

    protected $description = 'Archive then prune old hotel and platform audit events past retention';

    public function handle(HotelAccessPolicyService $accessPolicy): int
    {
        $defaultDays = (int) ($this->option('days') ?: config('auditing.retention_days', 365));
        $defaultDays = max(30, $defaultDays);
        $archive = ! $this->option('no-archive');
        $stamp = now()->format('Ymd_His');

        $hotelDeleted = 0;
        Hotel::query()->orderBy('id')->chunkById(50, function ($hotels) use ($accessPolicy, $defaultDays, $archive, $stamp, &$hotelDeleted) {
            foreach ($hotels as $hotel) {
                $days = $accessPolicy->auditRetentionDays($hotel) ?? $defaultDays;
                $days = max(30, (int) $days);
                $cutoff = now()->subDays($days);
                $query = HotelAuditEvent::query()
                    ->where('hotel_id', $hotel->id)
                    ->where('occurred_at', '<', $cutoff);

                if ($archive && (clone $query)->exists()) {
                    $this->archiveQuery((clone $query), "audit-archive/hotel/{$hotel->id}/{$stamp}.jsonl");
                }

                $hotelDeleted += (clone $query)->delete();
            }
        });

        $platformCutoff = now()->subDays($defaultDays);
        $platformQuery = PlatformActivityLog::query()
            ->where(function ($q) use ($platformCutoff) {
                $q->where('occurred_at', '<', $platformCutoff)
                    ->orWhere(function ($inner) use ($platformCutoff) {
                        $inner->whereNull('occurred_at')->where('created_at', '<', $platformCutoff);
                    });
            });

        if ($archive && (clone $platformQuery)->exists()) {
            $this->archiveQuery((clone $platformQuery), "audit-archive/platform/{$stamp}.jsonl");
        }

        $platformDeleted = (clone $platformQuery)->delete();

        $this->info("Pruned {$hotelDeleted} hotel audit events and {$platformDeleted} platform activity logs (default {$defaultDays} days).");

        return self::SUCCESS;
    }

    private function archiveQuery($query, string $relativePath): void
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(dirname($relativePath));
        $absolute = $disk->path($relativePath);
        $handle = fopen($absolute, 'ab');
        if ($handle === false) {
            $this->warn("Could not open archive file: {$relativePath}");

            return;
        }

        $query->orderBy('id')->chunkById(500, function ($rows) use ($handle) {
            foreach ($rows as $row) {
                fwrite($handle, json_encode($row->toArray(), JSON_UNESCAPED_UNICODE).PHP_EOL);
            }
        });

        fclose($handle);
    }
}
