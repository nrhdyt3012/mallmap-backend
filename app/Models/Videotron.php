<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Videotron extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['x' => 'float', 'y' => 'float'];
}

