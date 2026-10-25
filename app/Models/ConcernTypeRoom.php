<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Rooms chosen for a concern type that is limited to certain rooms */
class ConcernTypeRoom extends Model
{
    protected $table = 'concern_type_rooms';
    protected $guarded = [];
}
