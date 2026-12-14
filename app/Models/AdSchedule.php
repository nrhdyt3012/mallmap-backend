<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdSchedule extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['daily_target' => 'integer'];
}