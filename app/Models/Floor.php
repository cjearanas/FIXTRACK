<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Facilities: part of the campus layout (building → floor → room) */
class Floor extends Model
{
    protected $table = 'floors';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
