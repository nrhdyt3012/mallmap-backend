<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\LocalDates;

class Event extends Model {
    use LocalDates;
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime'];
    public function venue() { return $this->belongsTo(Venue::class); }
}
