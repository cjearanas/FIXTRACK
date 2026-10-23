<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line of the audit trail of a report */
class ReportEvent extends Model
{
    protected $table = 'report_events';
    protected $guarded = [];
}
