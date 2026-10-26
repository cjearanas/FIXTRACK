<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Rooms chosen for a concern item that is limited to certain rooms */
class ConcernItemRoom extends Model
{
    protected $table = 'concern_item_rooms';
    protected $guarded = [];
}
