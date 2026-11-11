{{-- Issued Report: reports that are still Under Review, shown as cards --}}
@php $underReview = $reports->filter(fn($r) => $r->status === 'Under Review')->values(); @endphp
<div class="card mt-4" data-tour="issued">
  <div class="card-header bg-dark text-white fw-semibold py-3">Issued Report <span class="small fw-normal text-white-50">· Under Review</span></div>
  <div class="card-body issued-scroll">
    @if ($underReview->isEmpty())
      <div class="text-body-secondary">No reports under review.</div>
    @else
      <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        @foreach ($underReview as $report)
          @include('partials.report-card', ['r' => $report])
        @endforeach
      </div>
    @endif
  </div>
</div>