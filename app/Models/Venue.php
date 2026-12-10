<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venue extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['x' => 'float', 'y' => 'float'];
    public function floor() { return $this->belongsTo(Floor::class); }
}
