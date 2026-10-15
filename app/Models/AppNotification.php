<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line in the notification bell. */
class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }
}
