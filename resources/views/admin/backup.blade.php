@extends('layouts.app')

@section('title', 'Data backup and restore')

@section('content')

  @include('partials.flash')

  <div class="row g-3">

    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-dark text-white py-3 fw-semibold"><i class="bi bi-cloud-download me-2"></i>Back up</div>
        <div class="card-body">
          <p>Download a copy of all FixTrack data: accounts, reports and their history, buildings and facilities, concern types and notifications.</p>
          <p class="small"><i class="bi bi-shield-lock me-1"></i>The backup is <b>encrypted</b>. Nobody, including administrators, can open or read it. Only this FixTrack system can restore it.</p>
          <p class="small text-body-secondary">Photos and videos that people uploaded are files, not data, so they are not inside the backup. Keep the downloaded file somewhere safe, and back up regularly.</p>
          <a href="{{ route('admin.backup.download') }}" class="btn btn-primary"><i class="bi bi-download me-1"></i>Download backup now</a>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-dark text-white py-3 fw-semibold"><i class="bi bi-cloud-upload me-2"></i>Restore</div>
        <div class="card-body">
          <div class="alert alert-warning small">
            <b>Restoring replaces everything now in FixTrack</b> with the data in the backup file. Anything added after the backup was made is lost. A copy of the current data is saved first (listed below) in case you change your mind. You may be logged out afterwards.
          </div>
          <form method="post" action="{{ route('admin.backup.restore') }}" enctype="multipart/form-data"
                data-confirm="All current data will be replaced with the data in the backup file." data-confirm-yes="Yes, restore it">
            @csrf
            <div class="mb-3">
              <label class="form-label small fw-semibold" for="backupFile">Backup file (.fxbackup)</label>
              <input type="file" class="form-control" id="backupFile" name="backup" accept=".fxbackup" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold" for="confirmWord">Type <b>RESTORE</b> to confirm</label>
              <input type="text" class="form-control" id="confirmWord" name="confirm_word" autocomplete="off" required pattern="[Rr][Ee][Ss][Tt][Oo][Rr][Ee]" placeholder="RESTORE">
            </div>
            <button type="submit" class="btn btn-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore from this file</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header bg-dark text-white py-3 fw-semibold"><i class="bi bi-shield-check me-2"></i>Safety copies <span class="small fw-normal text-white-50">(encrypted too; made automatically before each restore, the last 5 are kept)</span></div>
        <div class="card-body">
          @forelse ($files as $f)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <div><i class="bi bi-file-earmark-code me-2"></i>{{ $f['name'] }}
                <span class="small text-body-secondary ms-2">{{ $f['at'] }} &middot; {{ number_format($f['size'] / 1024, 0) }} KB</span></div>
              <a href="{{ route('admin.backup.file', ['name' => $f['name']]) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-download me-1"></i>Download</a>
            </div>
          @empty
            <div class="text-body-secondary">None yet. One is made the first time you restore.</div>
          @endforelse
        </div>
      </div>
    </div>

  </div>
@endsection