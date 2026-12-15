<?php

namespace App\Services\Ops;

use App\Models\Hotel;
use App\Models\HotelOpsNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
class OpsNotificationService
{
    /** @param  array<string, mixed>  $data */
    public function notify(Hotel $hotel, array $data): HotelOpsNotification
    {
        return HotelOpsNotification::query()->create([
            'hotel_id' => $hotel->id,
            'user_id' => $data['user_id'] ?? null,
            'audience' => $data['audience'] ?? null,
            'type' => (string) ($data['type'] ?? 'info'),
            'title' => (string) $data['title'],
            'body' => isset($data['body']) ? (string) $data['body'] : null,
            'link_route' => $data['link_route'] ?? null,
            'link_params' => $data['link_params'] ?? null,
            'source_type' => $data['source_type'] ?? null,
            'source_id' => $data['source_id'] ?? null,
        ]);
    }

    /** @param  array<string, mixed>  $extra */
    public function notifyAudience(Hotel $hotel, string $audience, string $type, string $title, ?string $body = null, array $extra = []): HotelOpsNotification
    {
        return $this->notify($hotel, array_merge($extra, [
            'audience' => $audience,
            'type' => $type,
            'title' => $title,
            'body' => $body,
        ]));
    }

    /**
     * @param  list<string>  $permissions
     * @param  array<string, mixed>  $extra
     */
    public function notifyUsersWithPermission(
        Hotel $hotel,
        array $permissions,
        string $type,
        string $title,
        ?string $body = null,
        array $extra = [],
    ): void {
        if ($permissions === []) {
            return;
        }

        $users = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('is_active', true)
            ->with('hotelRole')
            ->get();

        foreach ($users as $user) {
            if (! $user->hasAnyPermission($permissions)) {
                continue;
            }

            $this->notify($hotel, array_merge($extra, [
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
            ]));
        }
    }

  /** @return Collection<int, HotelOpsNotification> */
    public function unreadFor(User $user, Hotel $hotel): Collection
    {
        $audiences = $this->audiencesForUser($user);

        return HotelOpsNotification::query()
            ->where('hotel_id', $hotel->id)
            ->whereNull('read_at')
            ->where(function ($query) use ($user, $audiences) {
                $query->where('user_id', $user->id);
                if ($audiences !== []) {
                    $query->orWhere(function ($inner) use ($audiences) {
                        $inner->whereNull('user_id')->whereIn('audience', $audiences);
                    });
                }
            })
            ->orderByDesc('created_at')
            ->get();
    }

    public function markRead(User $user, Hotel $hotel, HotelOpsNotification $notification): void
    {
        abort_unless((int) $notification->hotel_id === (int) $hotel->id, 404);

        if ($notification->user_id !== null && (int) $notification->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($notification->user_id === null) {
            $audiences = $this->audiencesForUser($user);
            if (! in_array((string) $notification->audience, $audiences, true) && ! $user->isHotelAdmin() && ! $user->isPlatformOwner()) {
                abort(403);
            }
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }
    }

    public function markAllRead(User $user, Hotel $hotel): int
    {
        $ids = $this->unreadFor($user, $hotel)->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return HotelOpsNotification::query()
            ->whereIn('id', $ids)
            ->update(['read_at' => now()]);
    }

    /** @return list<array<string, mixed>> */
    public function recentForDashboard(Hotel $hotel, int $limit = 5): array
    {
        return HotelOpsNotification::query()
            ->where('hotel_id', $hotel->id)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (HotelOpsNotification $row) => [
                'id' => $row->id,
                'type' => $row->type,
                'title' => $row->title,
                'body' => $row->body,
                'created_at' => $row->created_at?->diffForHumans(),
                'unread' => $row->isUnread(),
                'link_route' => $row->link_route,
                'link_params' => $row->link_params,
            ])
            ->all();
    }

    public function unreadCountFor(User $user, Hotel $hotel): int
    {
        return $this->unreadFor($user, $hotel)->count();
    }

    /** @return Collection<int, HotelOpsNotification> */
    public function listForUser(User $user, Hotel $hotel, int $limit = 100): Collection
    {
        $audiences = $this->audiencesForUser($user);

        return HotelOpsNotification::query()
            ->where('hotel_id', $hotel->id)
            ->where(function ($query) use ($user, $audiences) {
                $query->where('user_id', $user->id);
                if ($audiences !== []) {
                    $query->orWhere(function ($inner) use ($audiences) {
                        $inner->whereNull('user_id')->whereIn('audience', $audiences);
                    });
                }
            })
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /** @return list<string> */
    private function audiencesForUser(User $user): array
    {
        if ($user->isPlatformOwner() || $user->isHotelAdmin()) {
            return array_keys(config('hotel_ops.notification_audiences', []));
        }

        $map = config('hotel_ops.notification_audiences', []);
        $matched = [];

        foreach ($map as $audience => $permissions) {
            $perms = is_array($permissions) ? $permissions : [];
            if ($perms !== [] && $user->hasAnyPermission($perms)) {
                $matched[] = $audience;
            }
        }

        return $matched;
    }
}