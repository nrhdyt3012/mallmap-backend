<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Floor extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public function venues() { return $this->hasMany(Venue::class); }
}
