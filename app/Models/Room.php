<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Facilities: part of the campus layout (building → floor → room) */
class Room extends Model
{
    protected $table = 'rooms';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
