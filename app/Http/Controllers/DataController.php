<?php
namespace App\Http\Controllers;

use App\Models\{AdContent, AdSchedule, Category, Event, Floor, Site, Venue, Videotron};

class DataController extends Controller
{
    public function index()
    {
        return [
            'sites' => Site::orderBy('id')->get(),
            'floors' => Floor::orderBy('id')->get(),
            'categories' => Category::orderBy('id')->get(),
            'venues' => Venue::orderBy('id')->get(),
            'events' => Event::with(['venues', 'sites'])->orderBy('start_at')->get(),
            'videotrons' => Videotron::orderBy('id')->get(),
            'ad_contents' => AdContent::orderBy('id')->get(),
            'ad_schedules' => AdSchedule::orderBy('id')->get(),
        ];
    }
}
