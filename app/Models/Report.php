<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'files'           => 'array',   // photos/videos the reporters attached
            'reporters'       => 'array',   // ids of the users who reported this issue
            'notes'           => 'array',   // extra descriptions added by later reporters
            'resolve_request' => 'array',   // staff said the work is finished, admin must confirm
            'proof'           => 'array',   // proof of work kept after the admin confirms
            'count'           => 'integer',
            'filed_on'        => 'date',
            'last_reported_on' => 'date',
            'assigned_on'     => 'date',
            'resolved_on'     => 'date',
            'sent_back_on'    => 'date',
        ];
    }
}
