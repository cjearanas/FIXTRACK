<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The audit trail: one row for everything that happens to a report (who, what, when)
        Schema::create('report_events', function (Blueprint $table) {
            $table->id();
            $table->string('report_code', 12)->index();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 120)->default('');
            $table->string('action', 30);
            $table->text('detail')->nullable();
            $table->timestamps();
        });

        // Reports that already exist get the history we can still work out from their own columns
        $name = function ($id) {
            $u = $id ? DB::table('users')->where('id', (int) $id)->first() : null;
            return $u ? trim($u->last_name . ', ' . $u->first_name, ' ,') : '';
        };
        $add = function ($code, $uid, $action, $detail, $date) use ($name) {
            DB::table('report_events')->insert([
                'report_code' => $code, 'actor_id' => $uid ?: null, 'actor_name' => $name($uid),
                'action' => $action, 'detail' => $detail,
                'created_at' => $date . ' 08:00:00', 'updated_at' => $date . ' 08:00:00',
            ]);
        };
        foreach (DB::table('reports')->orderBy('id')->get() as $r) {
            $reporters = json_decode((string) $r->reporters, true) ?: [];
            $add($r->code, $reporters[0] ?? null, 'filed',
                'Report filed: ' . $r->type . ' (' . $r->item . ') at ' . $r->location . '.', substr((string) $r->filed_on, 0, 10));
            if ((int) $r->count > 1) {
                $add($r->code, null, 'reported_again', 'Reported by ' . (int) $r->count . ' people in total (history before the audit trail was added).',
                    substr((string) ($r->last_reported_on ?: $r->filed_on), 0, 10));
            }
            if ($r->assigned_to && $r->assigned_on) {
                $add($r->code, null, 'assigned', 'Assigned to ' . $name($r->assigned_to) . '.', substr((string) $r->assigned_on, 0, 10));
            }
            if ($r->status === 'Resolved') {
                $add($r->code, null, 'resolved', 'Confirmed as resolved.' . ($r->remarks ? ' Remarks: ' . $r->remarks : ''),
                    substr((string) ($r->resolved_on ?: $r->filed_on), 0, 10));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_events');
    }
};
