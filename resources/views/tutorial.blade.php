@extends('layouts.app')

@section('title', 'Tutorial')

@section('content')
@php
    if ($role === 'staff') {
        $intro = 'A quick guide for maintenance staff: how to pick up a task and report that the work is finished.';
        $steps = [
            ['bi-list-task', 'Find a task', 'Open <b>Maintenance Log</b> in the menu. Reports that nobody has taken yet are open for you. Click a report to see the building, room, concern, description and photos.', 's1'],
            ['bi-hand-index-thumb', 'Ask to take it', 'In the report window, press <b>Take this task</b>. This only sends a request. The task becomes yours after the admin approves it, and you get a notification.', 's2'],
            ['bi-tools', 'Do the work', 'Once approved, the task appears under <b>Assigned Task</b>. Go to the room and fix the problem.', 's3'],
            ['bi-camera', 'Report that it is finished', 'Open the task and press <b>Mark as resolved</b>. Write short remarks about what you did and attach a photo or video of the finished work.', 's4'],
            ['bi-patch-check', 'Wait for the admin', 'The admin checks your proof. If it is correct, the report is marked <b>Resolved</b>. If not, you are told so and can send it again.', 's5'],
        ];
        $faq = [
            ['I pressed Take this task but it is not in Assigned Task.', 'The admin must approve your request first. You will get a notification when it is approved or rejected. You can cancel a pending request from the same report window.'],
            ['Can I take many tasks?', 'Yes, but the admin decides who gets each task, so only ask for the ones you can really do.'],
            ['Can I see who reported the problem?', 'No. Reporter names are only shown to the admin. You see the location, the concern and the photos.'],
            ['What should I upload as proof?', 'A clear photo or video that shows the problem fixed. Images and videos only, within the size limit shown in the upload box.'],
            ['The red bell shows a number.', 'That is a notification, like an approved request or a rejected proof. Click the bell to read it.'],
        ];
    } else {
        $intro = 'A quick guide for students and faculty: how to report a campus problem and follow what happens next.';
        $steps = [
            ['bi-exclamation-circle', 'Open Report an Issue', 'Choose <b>Report an Issue</b> in the menu.', 'u1'],
            ['bi-building', 'Pick the building, floor and room', 'Step 1 is the building. Step 2 is the floor, then the room where the problem is.', 'u2'],
            ['bi-ui-checks', 'Choose the concern', 'Pick the <b>Concern Type</b> (for example Electrical) and the <b>Item</b> (for example Light / Bulb). If your item is not listed, choose <b>Other</b> and type it.', 'u3'],
            ['bi-pencil-square', 'Describe it and add a photo', '<b>Describe Your Concern</b> is required. Add at least one photo or video so maintenance can see the problem.', 'u4'],
            ['bi-send-check', 'Submit and follow it', 'Submit the report, then open <b>Maintenance Log</b> to follow it. Its status goes <b>Under Review</b>, then <b>In Progress</b>, then <b>Resolved</b>. The bell tells you when it changes.', 'u5'],
        ];
        $faq = [
            ['Someone already reported the same problem. Should I report again?', 'Yes, it is fine. Reports of the same problem in the same room are grouped together, and more reports help the admin see what is urgent. Your own description is kept.'],
            ['What do the statuses mean?', '<b>Under Review</b>: received, waiting for the admin. <b>In Progress</b>: a maintenance staff member is working on it. <b>Resolved</b>: the work is done and confirmed.'],
            ['I cannot submit.', 'Check that you filled in every step, wrote a description, and attached at least one photo or video. Images and videos only, within the size limit shown.'],
            ['I cannot find my room or building.', 'It may be switched off or not added yet. Choose the nearest place and say where in the description, or ask the admin.'],
            ['Where do I change my picture or password?', 'Click your name at the top right, then <b>Account</b>.'],
        ];
    }
@endphp

<div class="card mb-3">
  <div class="card-header bg-dark text-white fw-semibold py-3"><i class="bi bi-journal-bookmark me-2"></i>How to use FixTrack</div>
  <div class="card-body">
    <p class="mb-0 text-body-secondary">{{ $intro }}</p>
  </div>
</div>

<div class="row g-3 mb-3">
  @foreach ($steps as $s)
    <div class="col-12 col-md-6 col-xl-4">
      <div class="card h-100 tut-step">
        @include('partials.tutorial-art', ['art' => $s[3], 'alt' => 'Step ' . $loop->iteration . ': ' . $s[1]])
        <div class="card-body">
          <div class="fw-semibold mb-1"><i class="bi {{ $s[0] }} me-1 text-primary"></i>Step {{ $loop->iteration }}: {{ $s[1] }}</div>
          <div class="small text-body-secondary">{!! $s[2] !!}</div>
        </div>
      </div>
    </div>
  @endforeach
</div>

<div class="card">
  <div class="card-header bg-dark text-white fw-semibold py-3">Common questions</div>
  <div class="accordion accordion-flush" id="tutFaq">
    @foreach ($faq as $q)
      <div class="accordion-item">
        <h2 class="accordion-header">
          <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $loop->index }}">{{ $q[0] }}</button>
        </h2>
        <div id="faq{{ $loop->index }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#tutFaq">
          <div class="accordion-body small text-body-secondary">{!! $q[1] !!}</div>
        </div>
      </div>
    @endforeach
  </div>
</div>
@endsection