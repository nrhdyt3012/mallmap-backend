<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Site extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['lat' => 'float', 'lng' => 'float'];
}