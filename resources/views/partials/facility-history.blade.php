{{-- "Recent changes": who edited the facilities / concern types and when. Needs $history (see FacilityLog::recent). --}}
<div class="card mt-3">
  <div class="card-header bg-dark text-white fw-semibold py-3"><i class="bi bi-clock-history me-2"></i>Recent changes</div>
  @if (count($history))
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th class="ps-3" style="width:170px">When</th><th style="width:230px">Changed by</th><th>What changed</th></tr></thead>
        <tbody>
          @foreach ($history as $h)
            <tr>
              <td class="ps-3 text-nowrap">{{ $h['when']->format('M j, Y g:i A') }}</td>
              <td>
                {{ $h['who'] }}
                @if ($h['office'])<span class="badge dept-badge dept-{{ strtolower($h['office']) }} ms-1">{{ $h['office'] }}</span>@endif
              </td>
              <td>{{ $h['what'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="card-body text-body-secondary">No changes recorded yet. From now on, every change shows here with the name of the admin who made it.</div>
  @endif
</div>
