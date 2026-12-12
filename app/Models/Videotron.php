<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Videotron extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['site_id' => 'integer', 'floor_id' => 'integer', 'x' => 'float', 'y' => 'float'];
}

