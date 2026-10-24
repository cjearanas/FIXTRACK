<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Facilities: part of the campus layout (building → floor → room) */
class Building extends Model
{
    protected $table = 'buildings';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
