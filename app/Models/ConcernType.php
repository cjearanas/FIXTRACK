<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Concern types and their items, managed on the Facilities page */
class ConcernType extends Model
{
    protected $table = 'concern_types';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
