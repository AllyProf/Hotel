<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesHotelOwned
{
    protected function currentHotel(array $with = []): Hotel
    {
        $query = auth()->user()->hotel();

        if ($with !== []) {
            $query->with($with);
        }

        return $query->firstOrFail();
    }

    protected function assertOwns(Model $model, ?Hotel $hotel = null, string $column = 'hotel_id'): void
    {
        $hotel ??= $this->currentHotel();

        abort_unless((int) ($model->{$column} ?? 0) === (int) $hotel->id, 404);
    }
}
