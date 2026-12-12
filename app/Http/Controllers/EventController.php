<?php

namespace App\Http\Controllers;

use App\Models\{Event, Venue};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventController extends CrudController
{
    protected string $model = Event::class;
    protected array $with = ['venues', 'sites'];

    protected function rules(): array { return [
        'title' => 'required|string|max:200',
        'description' => 'nullable|string',
        'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at']; }

    public function index(Request $r)
    {
        return Event::with($this->with)
            ->when($r->site_id, fn ($q, $id) => $q->whereHas('sites', fn ($s) => $s->whereKey($id)))
            ->when($r->boolean('upcoming'), fn ($q) => $q->where('end_at', '>=', now()))
            ->orderBy('start_at')->get();
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        [$venueIds, $siteIds] = $this->links($r, null);

        $event = DB::transaction(function () use ($data, $venueIds, $siteIds) {
            $event = Event::create($data);
            $event->link($venueIds, $siteIds);
            return $event;
        });

        return response()->json($event->load($this->with), 201);
    }

    public function update(Request $r, $id)
    {
        $event = Event::findOrFail($id);
        $data = $this->validated($r, true);
        [$venueIds, $siteIds] = $this->links($r, $event);

        DB::transaction(function () use ($event, $data, $venueIds, $siteIds) {
            $event->update($data);
            $event->link($venueIds, $siteIds);
        });

        return $event->load($this->with);
    }

    /** Venue dan tempat dari permintaan. Menerima juga klien lama yang hanya mengirim venue_id. */
    private function links(Request $r, ?Event $current): array
    {
        $r->validate([
            'venue_id' => 'nullable|integer',
            'venue_ids' => 'array', 'venue_ids.*' => 'integer|distinct|exists:venues,id',
            'site_ids' => 'array', 'site_ids.*' => 'integer|distinct|exists:sites,id',
        ]);

        $venueIds = array_map('intval', $r->input('venue_ids', []));
        if (!$venueIds && (int) $r->input('venue_id') > 0) {
            $r->validate(['venue_id' => 'exists:venues,id']);
            $venueIds = [(int) $r->input('venue_id')];
        } elseif ($current && !$r->has('venue_ids') && !$r->has('venue_id')) {
            $venueIds = $current->venues->pluck('id')->all();
        }

        $venueSites = Venue::with('floor')->findMany($venueIds)->pluck('floor.site_id')->unique()->values()->all();

        $siteIds = array_map('intval', $r->input('site_ids', []));
        if (!$r->has('site_ids')) {
            // tidak dikirim: ikuti tempat dari venue, atau biarkan yang sudah ada
            $siteIds = $venueSites ?: ($current?->sites->pluck('id')->all() ?? []);
        }

        if (!$siteIds) {
            throw ValidationException::withMessages(['site_ids' => 'Pilih tempat atau situs terlebih dahulu.']);
        }
        if (array_diff($venueSites, $siteIds)) {
            throw ValidationException::withMessages(['venue_ids' => 'Ada venue yang bukan bagian dari tempat yang dipilih.']);
        }

        return [$venueIds, $siteIds];
    }
}
