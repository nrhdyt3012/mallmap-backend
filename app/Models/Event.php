<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\LocalDates;

class Event extends Model {
    use LocalDates;
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime'];

    public function venues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class)->withPivot('position')->orderByPivot('position');
    }

    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class)->orderBy('sites.id');
    }

    /** Simpan venue (urut; yang pertama = venue utama) dan tempat event. */
    public function link(array $venueIds, array $siteIds): void
    {
        $this->venues()->sync(collect($venueIds)->values()->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]])->all());
        $this->sites()->sync($siteIds);
        $this->update(['venue_id' => $venueIds[0] ?? null]);
        $this->unsetRelation('venues')->unsetRelation('sites');
    }

    // Bentuk JSON yang dibaca aplikasi. venue_id = 0 berarti tanpa venue (bukan null).
    public function toArray(): array
    {
        $venueIds = $this->venues->pluck('id')->all();

        return array_merge($this->attributesToArray(), [
            'venue_id' => $venueIds[0] ?? 0,
            'venue_ids' => $venueIds,
            'site_ids' => $this->sites->pluck('id')->all(),
        ]);
    }
}
