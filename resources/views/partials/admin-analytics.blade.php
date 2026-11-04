{{-- Admin analytics: concerns per day, most reported facilities, heatmaps. $a comes from App\Services\Analytics::build() --}}
@php
    $top  = $a['maxDay'] < 4 ? 4 : (int) (ceil($a['maxDay'] / 4) * 4);
    $step = $a['days'] <= 7 ? 1 : ($a['days'] <= 30 ? 5 : 15);
    $last = count($a['daily']) - 1;
    $plural = fn(int $n, string $w, ?string $many = null) => $n . ' ' . ($n === 1 ? $w : ($many ?? $w . 's'));
@endphp

<section id="analytics" class="mt-4">

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="h5 fw-semibold mb-0"><i class="bi bi-graph-up-arrow me-2"></i>Analytics</h2>
    <div class="btn-group btn-group-sm" role="group" aria-label="Date range">
      @foreach (\App\Services\Analytics::RANGES as $n => $label)
        <a href="{{ route('dashboard', ['range' => $n]) }}#analytics"
           class="btn {{ $a['days'] === $n ? 'btn-dark' : 'btn-outline-dark' }}"
           @if ($a['days'] === $n) aria-current="true" @endif>{{ $label }}</a>
      @endforeach
    </div>
  </div>

  {{-- headline numbers --}}
  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
      <div class="an-kpi"><div class="an-kpi-num">{{ $a['total'] }}</div><div class="an-kpi-lbl">Concerns reported</div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="an-kpi"><div class="an-kpi-num">{{ $a['average'] }}</div><div class="an-kpi-lbl">Average per day</div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="an-kpi">
        <div class="an-kpi-num">{{ $a['peak'] ? $a['peak']['n'] : '–' }}</div>
        <div class="an-kpi-lbl">Busiest day{{ $a['peak'] ? ' · ' . $a['peak']['date']->format('M j') : '' }}</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="an-kpi"><div class="an-kpi-num an-kpi-text">{{ $a['topType'] ?? '–' }}</div><div class="an-kpi-lbl">Most common concern</div></div>
    </div>
  </div>

  <div class="row g-3">

    {{-- concerns per day --}}
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-dark text-white fw-semibold py-3">Concerns per day</div>
        <div class="card-body">
          <div class="an-daily" role="img"
               aria-label="Concerns filed per day, {{ $a['range'] }}. Total {{ $a['total'] }}, busiest day {{ $a['peak'] ? $a['peak']['n'] . ' on ' . $a['peak']['date']->format('M j') : 'none' }}.">
            <div class="an-yaxis">
              @for ($i = 4; $i >= 0; $i--)
                <span style="bottom: {{ $i * 25 }}%">{{ $top / 4 * $i }}</span>
              @endfor
            </div>
            <div class="an-plot">
              @for ($i = 0; $i <= 4; $i++)
                <div class="an-gridline" style="bottom: {{ $i * 25 }}%"></div>
              @endfor
              <div class="an-cols">
                @foreach ($a['daily'] as $i => $d)
                  <div class="an-col" tabindex="0"
                       data-tip="{{ $d['date']->format('D, M j') }}: {{ $plural($d['n'], 'concern') }}">
                    @if ($d['n'] > 0)
                      <div class="an-bar" style="height: {{ round($d['n'] / $top * 100, 2) }}%"></div>
                    @endif
                    @if (($last - $i) % $step === 0)
                      <span class="an-xlabel">{{ $d['date']->format($a['days'] <= 7 ? 'D j' : 'M j') }}</span>
                    @endif
                  </div>
                @endforeach
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- most reported facilities --}}
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-dark text-white fw-semibold py-3 d-flex justify-content-between align-items-center">
          <span>Frequently reported</span>
          <ul class="nav nav-pills an-pills" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#an-rooms" type="button" role="tab">Rooms</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#an-items" type="button" role="tab">Items</button></li>
          </ul>
        </div>
        <div class="card-body tab-content">
          @foreach (['rooms' => $a['rooms'], 'items' => $a['items']] as $key => $list)
            @php
                $noun   = $key === 'rooms' ? 'rooms' : 'items';
                $list   = array_values($list);
                $total  = max(1, (int) $a['total']);
                $max    = $list ? $list[0]['n'] : 0;
                $leaders = array_values(array_filter($list, fn($x) => $x['n'] === $max));
                $tied   = count($leaders) > 1;
                $share  = fn(int $n) => round($n / $total * 100);
                $top3   = array_sum(array_column(array_slice($list, 0, 3), 'n'));
                // the up-and-down scale: whole numbers, at most 5 steps
                $stepSize = 1;
                foreach ([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000] as $try) { $stepSize = $try; if (ceil($max / $try) <= 5) break; }
                $segments = max(1, (int) ceil($max / $stepSize));
                $scaleTop = $segments * $stepSize;
            @endphp
            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="an-{{ $key }}" role="tabpanel">
              @if ($list)
                <div class="an-top" role="img"
                     aria-label="Most reported {{ $noun }}, {{ $a['range'] }}. {{ $leaders[0]['label'] }} has the most with {{ $plural($max, 'report') }}.">
                  <div class="an-top-axis">Number of reports</div>
                  <div class="an-top-chart">
                    <div class="an-yaxis">
                      @for ($i = $segments; $i >= 0; $i--)
                        <span style="bottom: {{ round($i / $segments * 100, 2) }}%">{{ $i * $stepSize }}</span>
                      @endfor
                    </div>
                    <div class="an-plot">
                      @for ($i = 0; $i <= $segments; $i++)
                        <div class="an-gridline" style="bottom: {{ round($i / $segments * 100, 2) }}%"></div>
                      @endfor
                      <div class="an-cols">
                        @foreach ($list as $row)
                          <div class="an-col {{ $row['n'] === $max ? 'is-top' : '' }}" tabindex="0"
                               data-tip="{{ $row['label'] }} ({{ $row['sub'] }}): {{ $plural($row['n'], 'report') }}, {{ $share($row['n']) }}% of all reports, {{ $plural($row['people'], 'person', 'people') }} reported">
                            <div class="an-bar" style="height: {{ round($row['n'] / $scaleTop * 100, 2) }}%"><span class="an-val">{{ $row['n'] }}</span></div>
                          </div>
                        @endforeach
                      </div>
                    </div>
                  </div>
                  <div class="an-top-labels">
                    @foreach ($list as $row)
                      <span class="{{ $row['n'] === $max ? 'is-top' : '' }}" title="{{ $row['label'] }} ({{ $row['sub'] }})">{{ $row['label'] }}</span>
                    @endforeach
                  </div>
                  <div class="an-key"><span><i style="background: var(--an-hot)"></i>Most reported</span><span><i style="background: var(--an-bar)"></i>Others</span></div>
                </div>

                <div class="an-insight">
                  <b>INSIGHT</b>
                  @if ($tied)
                    {{ count($leaders) }} {{ $noun }} are tied for the most reports, {{ $plural($max, 'report') }} each.
                  @else
                    <strong>{{ $leaders[0]['label'] }}</strong> ({{ $leaders[0]['sub'] }}) is reported the most: {{ $plural($max, 'report') }}, {{ $share($max) }}% of all.
                  @endif
                  @if (count($list) >= 3) The top 3 {{ $noun }} make up {{ $share($top3) }}% of all reports. @endif
                </div>
              @else
                <div class="text-body-secondary">No reports in this period.</div>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </div>

    {{-- heatmaps --}}
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-dark text-white fw-semibold py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
          <span>Heatmap</span>
          <ul class="nav nav-pills an-pills" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#an-heat-place" type="button" role="tab">Rooms × Items</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#an-heat-time" type="button" role="tab">Months × Weeks</button></li>
          </ul>
        </div>
        <div class="card-body tab-content">

          {{-- rooms x items --}}
          <div class="tab-pane fade show active" id="an-heat-place" role="tabpanel">
            <p class="small text-body-secondary mb-2">Which items break down in which rooms ({{ $a['range'] }}, the busiest rooms and most reported items). Darker means more reports.</p>
            @if (count($a['heatRooms']) === 0)
              <div class="text-body-secondary">No reports in this period.</div>
            @else
              <div class="an-heat-wrap">
                <table class="an-heat">
                  <thead>
                    <tr>
                      <th></th>
                      @foreach ($a['heatItems'] as $in) <th scope="col">{{ $in }}</th> @endforeach
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($a['heatRooms'] as $hr)
                      <tr>
                        <th scope="row" title="{{ $hr['sub'] }}">{{ $hr['label'] }}<span class="an-heat-sub">{{ $hr['sub'] }}</span></th>
                        @foreach ($a['heatItems'] as $in)
                          @php $v = $a['place'][$hr['key']][$in]; [$bg, $fg] = \App\Services\Analytics::cell($v, $a['placeMax']); @endphp
                          <td tabindex="0" style="background: {{ $bg }}; color: {{ $fg }}"
                              data-tip="{{ $hr['label'] }} · {{ $in }}: {{ $plural($v, 'report') }}">{{ $v ?: '' }}</td>
                        @endforeach
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
          </div>

          {{-- months x weeks --}}
          <div class="tab-pane fade" id="an-heat-time" role="tabpanel">
            <p class="small text-body-secondary mb-2">When concerns are filed over the last 6 months. Week 1 is days 1 to 7 of the month, week 5 is day 29 onward. Darker means more reports.</p>
            <div class="an-heat-wrap">
              <table class="an-heat an-heat-time">
                <thead>
                  <tr>
                    <th></th>
                    @foreach (range(1, 5) as $w) <th scope="col">Week {{ $w }}</th> @endforeach
                  </tr>
                </thead>
                <tbody>
                  @foreach ($a['months'] as $key => $m)
                    <tr>
                      <th scope="row">{{ $m['label'] }}</th>
                      @foreach (range(1, 5) as $w)
                        @php $rng = $a['weekRanges'][$key][$w]; @endphp
                        @if ($rng === null)
                          <td class="an-heat-na" aria-hidden="true"></td>
                        @else
                          @php $v = $a['time'][$key][$w]; [$bg, $fg] = \App\Services\Analytics::cell($v, $a['timeMax']); @endphp
                          <td tabindex="0" style="background: {{ $bg }}; color: {{ $fg }}"
                              data-tip="{{ $m['label'] }}, week {{ $w }} ({{ $rng }}): {{ $plural($v, 'report') }}">{{ $v ?: '' }}</td>
                        @endif
                      @endforeach
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>

          <div class="an-legend mt-3" aria-hidden="true">
            <span>Fewer</span>
            @foreach (\App\Services\Analytics::ramp() as $c) <i style="background: {{ $c }}"></i> @endforeach
            <span>More</span>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>

<div id="anTip" class="an-tip" role="tooltip" hidden></div>

@push('scripts')
  <script src="{{ asset('js/analytics.js') }}"></script>
@endpush