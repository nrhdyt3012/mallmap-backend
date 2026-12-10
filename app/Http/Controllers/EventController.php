<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class EventController extends CrudController
{
    protected string $model = \App\Models\Event::class;
    protected array $with = ['venue'];

    protected function rules(): array { return [
        'venue_id' => 'required|exists:venues,id', 'title' => 'required|string|max:200',
        'description' => 'nullable|string', 'banner' => 'nullable|string|max:255',
        'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at']; }

    public function index(Request $r)
    {
        return \App\Models\Event::with('venue')
            ->when($r->site_id, fn ($q, $id) => $q->whereHas('venue.floor', fn ($f) => $f->where('site_id', $id)))
            ->when($r->boolean('upcoming'), fn ($q) => $q->where('end_at', '>=', now()))
            ->orderBy('start_at')->get();
    }
}