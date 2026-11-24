<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FixTrack Analytics Report</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="{{ asset('css/fixtrack.css') }}?v={{ @filemtime(public_path('css/fixtrack.css')) ?: time() }}" rel="stylesheet">
  <style>
    @@page { size: A4; margin: 12mm; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { background: #e9ecef; color: #1a2433; font-size: 13px; }
    .sheet { background: #fff; max-width: 960px; margin: 1.25rem auto; padding: 2rem 2.25rem; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
    .rp-letterhead { display: block; width: 100%; max-width: 720px; height: auto; margin: 0 auto .6rem; }
    .rp-head { text-align: center; border-bottom: 2px solid #1a2433; padding-bottom: .75rem; margin-bottom: 1rem; }
    .rp-head .school { font-size: .85rem; color: #5b6b80; }
    .rp-head .title { font-size: 1.4rem; font-weight: 700; }
    .rp-meta td { padding: .1rem .75rem .1rem 0; vertical-align: top; }
    .rp-meta td:first-child { color: #5b6b80; white-space: nowrap; }
    .no-print-bar { max-width: 960px; margin: 1rem auto 0; display: flex; gap: .5rem; justify-content: space-between; align-items: center; }
    /* show every tab of the charts, one under the other, without the tab buttons */
    .an-pills { display: none !important; }
    .tab-content > .tab-pane { display: block !important; opacity: 1 !important; margin-bottom: 1.25rem; }
    .tab-content > .tab-pane:last-child { margin-bottom: 0; }
    .an-print-title { font-weight: 700; margin: 0 0 .5rem; padding-bottom: .25rem; border-bottom: 1px solid #c9d1dc; }
    #analytics .row > .col-lg-6, #analytics .row > .col-12 { flex: 0 0 100%; max-width: 100%; }
    .card { break-inside: avoid; page-break-inside: avoid; }
    .an-heat-wrap { overflow: visible; }
    @@media print {
      body { background: #fff; font-size: 11pt; }
      .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; }
      .no-print-bar { display: none !important; }
    }
  </style>
</head>
<body>

<div class="no-print-bar px-3">
  <a href="{{ route('dashboard') }}#analytics" class="btn btn-outline-secondary btn-sm">&larr; Back to Dashboard</a>
  <div class="btn-group btn-group-sm" role="group" aria-label="Date range">
    @foreach (\App\Services\Analytics::RANGES as $n => $label)
      <a href="{{ route('analytics.print', ['range' => $n]) }}" class="btn {{ $a['days'] === $n ? 'btn-dark' : 'btn-outline-dark' }}">{{ $label }}</a>
    @endforeach
  </div>
  <button type="button" class="btn btn-dark btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
</div>

<div class="sheet">
  <div class="rp-head">
    <img src="{{ asset('images/pcu-header.png') }}" alt="Philippine Christian University, Sampaloc I, Dasmariñas, Cavite" class="rp-letterhead">
    <div class="title">FixTrack Analytics Report</div>
  </div>

  <table class="rp-meta mb-3">
    <tr><td>Office</td><td>{{ $office }}</td></tr>
    <tr><td>Period</td><td>{{ $a['range'] }}</td></tr>
    <tr><td>Prepared by</td><td>{{ $me->fullName() }} (Administrator)</td></tr>
    <tr><td>Generated</td><td>{{ $generated }}</td></tr>
  </table>

  @include('partials.admin-analytics', ['a' => $a, 'print' => true])
</div>

</body>
</html>