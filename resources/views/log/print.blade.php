<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FixTrack Maintenance Report</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    @@page { size: A4; margin: 14mm; }
    body { background: #e9ecef; color: #1a2433; font-size: 13px; }
    .sheet { background: #fff; max-width: 960px; margin: 1.25rem auto; padding: 2rem 2.25rem; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
    .rp-head { text-align: center; border-bottom: 2px solid #1a2433; padding-bottom: .75rem; margin-bottom: 1rem; }
    .rp-head .school { font-size: 1rem; font-weight: 700; letter-spacing: .02em; }
    .rp-head .title { font-size: 1.25rem; font-weight: 700; margin-top: .15rem; }
    .rp-meta td { padding: .1rem .75rem .1rem 0; vertical-align: top; }
    .rp-meta td:first-child { color: #5b6b80; white-space: nowrap; }
    .rp-sum { display: flex; gap: .75rem; margin: 1rem 0; }
    .rp-sum div { flex: 1; border: 1px solid #cfd6df; border-radius: 4px; padding: .4rem .6rem; text-align: center; }
    .rp-sum b { display: block; font-size: 1.35rem; line-height: 1.2; }
    .rp-sum div.rate b { color: #1f6f43; }
    .bars { margin-bottom: .5rem; }
    .bar-row { display: flex; align-items: center; gap: .5rem; margin: .18rem 0; font-size: 12px; break-inside: avoid; }
    .bar-row .lbl { width: 170px; flex: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .bar-row .lbl small { color: #5b6b80; }
    .bar-row .track { flex: 1; background: #eef1f5; height: 14px; border-radius: 3px; }
    .bar-row .fill { height: 100%; background: #1c4aa0; border-radius: 3px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .bar-row .fill.top { background: #e8730c; }
    .bar-row .fill.ok { background: #1f8a4c; }
    .bar-row .num { width: 64px; flex: none; text-align: right; font-weight: 600; }
    .an-cols2 { display: flex; gap: 1.5rem; }
    .an-cols2 > div { flex: 1; min-width: 0; }
    h3.rp-h3 { font-size: .9rem; font-weight: 700; margin: .9rem 0 .35rem; }
    table.rp { width: 100%; border-collapse: collapse; font-size: 12px; }
    table.rp th, table.rp td { border: 1px solid #aab3bf; padding: .3rem .45rem; vertical-align: top; }
    table.rp thead th { background: #eef1f5; text-align: left; }
    table.rp td:first-child { white-space: nowrap; }
    h2.rp-h { font-size: 1rem; font-weight: 700; margin: 1.5rem 0 .5rem; }
    .trail { margin-bottom: 1rem; break-inside: avoid; page-break-inside: avoid; }
    .trail-title { font-weight: 700; margin-bottom: .25rem; }
    .trail-title span { font-weight: 400; color: #5b6b80; }
    .trail table th:nth-child(1) { width: 130px; } .trail table th:nth-child(2) { width: 120px; } .trail table th:nth-child(3) { width: 150px; }
    .sign { display: flex; gap: 3rem; margin-top: 2.5rem; break-inside: avoid; }
    .sign div { flex: 1; border-top: 1px solid #1a2433; padding-top: .25rem; text-align: center; }
    .no-print-bar { max-width: 960px; margin: 1rem auto 0; display: flex; gap: .5rem; justify-content: space-between; align-items: center; }
    @@media print {
      body { background: #fff; font-size: 11pt; }
      .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; }
      .no-print-bar { display: none !important; }
      table.rp { font-size: 9.5pt; }
      thead { display: table-header-group; }
      tr { break-inside: avoid; page-break-inside: avoid; }
    }
  </style>
</head>
<body>

@php
    $fmtDate = fn($d) => $d ? date('M j, Y', strtotime((string) $d)) : '';
    $range = $filters['from'] || $filters['to']
        ? ($filters['from'] ? $fmtDate($filters['from']) : 'the beginning') . ' to ' . ($filters['to'] ? $fmtDate($filters['to']) : 'today')
        : 'All dates';
@endphp

<div class="no-print-bar px-3">
  <a href="{{ route('log') }}" class="btn btn-outline-secondary btn-sm">&larr; Back to Maintenance Log</a>
  <button type="button" class="btn btn-dark btn-sm" onclick="window.print()">Print</button>
</div>

<div class="sheet">
  <div class="rp-head">
    <div class="school">Philippine Christian University – Dasmariñas</div>
    <div class="title">FixTrack Maintenance Report</div>
  </div>

  <table class="rp-meta">
    <tr><td>Office</td><td>{{ $office }}</td></tr>
    <tr><td>Status</td><td>{{ $filters['status'] ?? 'All statuses' }}</td></tr>
    <tr><td>Filed</td><td>{{ $range }}</td></tr>
    <tr><td>Prepared by</td><td>{{ $me->fullName() }} (Administrator)</td></tr>
    <tr><td>Generated</td><td>{{ $generated }}</td></tr>
  </table>

  <div class="rp-sum">
    <div><b>{{ $reports->count() }}</b>Total reports</div>
    <div><b>{{ $counts['Under Review'] }}</b>Under Review</div>
    <div><b>{{ $counts['In Progress'] }}</b>In Progress</div>
    <div><b>{{ $counts['Resolved'] }}</b>Resolved</div>
    <div class="rate"><b>{{ $completion }}%</b>Completion rate</div>
  </div>

  <h2 class="rp-h">Analytics</h2>
  @if ($reports->count() > 0)
    @php $dMax = max(1, max(array_column($daily, 'n') ?: [1])); @endphp
    <h3 class="rp-h3">Concerns per {{ $byMonth ? 'month' : 'day' }}</h3>
    <div class="bars">
      @foreach ($daily as $d)
        <div class="bar-row"><span class="lbl">{{ $d['label'] }}</span><span class="track"><span class="fill {{ $d['n'] === $dMax ? 'top' : '' }}" style="display:block;width: {{ round($d['n'] / $dMax * 100) }}%"></span></span><span class="num">{{ $d['n'] }}</span></div>
      @endforeach
    </div>

    <div class="an-cols2">
      @foreach ([['Most reported rooms', $topRooms], ['Most reported items', $topItems], ['Concern types', $topTypes]] as [$title, $list])
        @php $mx = max(1, $list ? $list[0]['n'] : 1); @endphp
        <div>
          <h3 class="rp-h3">{{ $title }}</h3>
          @foreach ($list as $row)
            <div class="bar-row" style="flex-wrap:wrap;gap:.1rem .5rem">
              <span class="lbl" style="width:100%">{{ $row['label'] }} <small>{{ $row['sub'] }}</small></span>
              <span class="track"><span class="fill {{ $row['n'] === $mx ? 'top' : '' }}" style="display:block;width: {{ round($row['n'] / $mx * 100) }}%"></span></span><span class="num" style="width:34px">{{ $row['n'] }}</span>
            </div>
          @endforeach
        </div>
      @endforeach
    </div>
  @else
    <p class="text-secondary">No reports match these filters.</p>
  @endif

  <h2 class="rp-h">Maintenance staff performance</h2>
  @if (count($staffRows) > 0)
    <p class="text-secondary mb-2">Completion rate = tasks completed (Resolved) divided by tasks assigned, among the reports in this printout. Overall: {{ $doneTotal }} of {{ array_sum(array_column($staffRows, 'assigned')) }} assigned tasks completed ({{ $staffCompletion }}%).</p>
    <table class="rp">
      <thead><tr><th>Staff member</th><th>Tasks assigned</th><th>Tasks completed</th><th>Still open</th><th>Completion rate</th></tr></thead>
      <tbody>
        @foreach ($staffRows as $sr)
          <tr>
            <td>{{ $sr['name'] }}</td>
            <td>{{ $sr['assigned'] }}</td>
            <td>{{ $sr['done'] }}</td>
            <td>{{ $sr['open'] }}</td>
            <td style="min-width:150px"><div class="bar-row" style="margin:0"><span class="track"><span class="fill ok" style="display:block;width: {{ $sr['rate'] }}%"></span></span><span class="num" style="width:40px">{{ $sr['rate'] }}%</span></div></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @else
    <p class="text-secondary">No maintenance staff member is assigned to the reports in this printout.</p>
  @endif

  <h2 class="rp-h">Reports</h2>
  <table class="rp">
    <thead>
      <tr><th>ID</th><th>Concern</th><th>Location</th><th>Reports</th><th>Status</th><th>Assigned to</th><th>Filed</th><th>Resolved</th></tr>
    </thead>
    <tbody>
      @forelse ($reports as $r)
        <tr>
          <td>{{ $r->code }}</td>
          <td>{{ $r->type }}<br><span class="text-secondary">{{ $r->item }}</span></td>
          <td>{{ $r->room }}<br><span class="text-secondary">{{ $r->floor }}, {{ $r->building }}</span></td>
          <td>{{ (int) $r->count }}</td>
          <td>{{ $r->status }}</td>
          <td>{{ $assignees[$r->code] ?: '–' }}</td>
          <td>{{ $fmtDate($r->filed_on) }}</td>
          <td>{{ $r->resolved_on ? $fmtDate($r->resolved_on) : '–' }}</td>
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-secondary py-3">No reports match these filters.</td></tr>
      @endforelse
    </tbody>
  </table>

  @if ($audit && $reports->count() > 0)
    <h2 class="rp-h">Audit trail</h2>
    <p class="text-secondary mb-2">Everything that happened to each report, oldest first.</p>
    @foreach ($reports as $r)
      <div class="trail">
        <div class="trail-title">{{ $r->code }} <span>· {{ $r->type }} ({{ $r->item }}) · {{ $r->room }}</span></div>
        <table class="rp">
          <thead><tr><th>Date and time</th><th>Action</th><th>Done by</th><th>Details</th></tr></thead>
          <tbody>
            @forelse ($events[$r->code] ?? [] as $e)
              <tr>
                <td>{{ date('M j, Y g:i A', strtotime((string) $e->created_at)) }}</td>
                <td>{{ \App\Services\AuditLog::label((string) $e->action) }}</td>
                <td>{{ $e->actor_name ?: '–' }}</td>
                <td>{{ $e->detail }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-secondary">No history recorded.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endforeach
  @endif

  <div class="sign">
    <div>Prepared by<br><strong>{{ $me->fullName() }}</strong></div>
    <div>Noted by</div>
  </div>
</div>

</body>
</html>