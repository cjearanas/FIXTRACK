@extends('layouts.app')

@section('title', 'Tutorial')

@section('content')
@php
    $lang = request()->query('lang') === 'fil' ? 'fil' : 'en';
    $fil  = $lang === 'fil';
    $art  = $role === 'staff' ? ['s1','s2','s3','s4','s5'] : ['u1','u2','u3','u4','u5'];

    if ($role === 'staff') {
        $icons = ['bi-list-task', 'bi-hand-index-thumb', 'bi-tools', 'bi-camera', 'bi-patch-check'];
        if ($fil) {
            $intro = 'Maikling gabay para sa maintenance staff: paano kumuha ng gawain at paano ipaalam na tapos na ang trabaho.';
            $text = [
                ['Humanap ng gawain', 'Buksan ang <b>Maintenance Log</b> sa menu. Ang mga report na wala pang kumukuha ay bukas para sa iyo. I-click ang isang report para makita ang gusali, kuwarto, problema, paglalarawan at mga larawan.'],
                ['Hilingin na kunin ito', 'Sa bintana ng report, pindutin ang <b>Take this task</b>. Ito ay paghiling lamang. Magiging iyo ang gawain kapag inaprubahan ng admin, at makakatanggap ka ng notification.'],
                ['Gawin ang trabaho', 'Kapag naaprubahan na, lalabas ang gawain sa <b>Assigned Task</b>. Pumunta sa kuwarto at ayusin ang problema.'],
                ['Ipaalam na tapos na', 'Buksan ang gawain at pindutin ang <b>Mark as resolved</b>. Magsulat ng maikling remarks tungkol sa ginawa mo at mag-attach ng larawan o video ng natapos na trabaho.'],
                ['Hintayin ang admin', 'Titingnan ng admin ang iyong patunay. Kung tama, mamarkahan ang report bilang <b>Resolved</b>. Kung hindi, aabisuhan ka at maaari mo itong ipadala muli.'],
            ];
            $faq = [
                ['Pinindot ko ang Take this task pero wala ito sa Assigned Task.', 'Kailangan munang aprubahan ng admin ang iyong hiling. Makakatanggap ka ng notification kapag inaprubahan o tinanggihan ito. Maaari mong kanselahin ang nakabinbing hiling sa parehong bintana ng report.'],
                ['Maaari ba akong kumuha ng maraming gawain?', 'Oo, pero ang admin ang magpapasya kung sino ang makakakuha ng bawat gawain, kaya humiling lamang ng mga kaya mong gawin.'],
                ['Makikita ko ba kung sino ang nag-report?', 'Hindi. Ang admin lamang ang nakakakita ng pangalan ng nag-report. Makikita mo ang lokasyon, ang problema at ang mga larawan.'],
                ['Ano ang dapat kong i-upload na patunay?', 'Malinaw na larawan o video na nagpapakitang naayos na ang problema. Larawan at video lamang, at hindi lalampas sa limitasyon ng laki na nakasaad sa upload box.'],
                ['May numero sa pulang kampana.', 'Iyon ay notification, tulad ng naaprubahang hiling o tinanggihang patunay. I-click ang kampana para basahin ito.'],
            ];
        } else {
            $intro = 'A quick guide for maintenance staff: how to pick up a task and report that the work is finished.';
            $text = [
                ['Find a task', 'Open <b>Maintenance Log</b> in the menu. Reports that nobody has taken yet are open for you. Click a report to see the building, room, concern, description and photos.'],
                ['Ask to take it', 'In the report window, press <b>Take this task</b>. This only sends a request. The task becomes yours after the admin approves it, and you get a notification.'],
                ['Do the work', 'Once approved, the task appears under <b>Assigned Task</b>. Go to the room and fix the problem.'],
                ['Report that it is finished', 'Open the task and press <b>Mark as resolved</b>. Write short remarks about what you did and attach a photo or video of the finished work.'],
                ['Wait for the admin', 'The admin checks your proof. If it is correct, the report is marked <b>Resolved</b>. If not, you are told so and can send it again.'],
            ];
            $faq = [
                ['I pressed Take this task but it is not in Assigned Task.', 'The admin must approve your request first. You will get a notification when it is approved or rejected. You can cancel a pending request from the same report window.'],
                ['Can I take many tasks?', 'Yes, but the admin decides who gets each task, so only ask for the ones you can really do.'],
                ['Can I see who reported the problem?', 'No. Reporter names are only shown to the admin. You see the location, the concern and the photos.'],
                ['What should I upload as proof?', 'A clear photo or video that shows the problem fixed. Images and videos only, within the size limit shown in the upload box.'],
                ['The red bell shows a number.', 'That is a notification, like an approved request or a rejected proof. Click the bell to read it.'],
            ];
        }
    } else {
        $icons = ['bi-exclamation-circle', 'bi-building', 'bi-ui-checks', 'bi-pencil-square', 'bi-send-check'];
        if ($fil) {
            $intro = 'Maikling gabay para sa mga estudyante at guro: paano mag-report ng problema sa campus at sundan ang susunod na mangyayari.';
            $text = [
                ['Buksan ang Report an Issue', 'Piliin ang <b>Report an Issue</b> sa menu.'],
                ['Piliin ang gusali, palapag at kuwarto', 'Sa Step 1, piliin ang gusali. Sa Step 2, piliin ang palapag at pagkatapos ang kuwarto kung nasaan ang problema.'],
                ['Piliin ang problema', 'Piliin ang <b>Concern Type</b> (halimbawa, Electrical) at ang <b>Item</b> (halimbawa, Light / Bulb). Kung wala sa listahan ang item mo, piliin ang <b>Other</b> at i-type ito.'],
                ['Ilarawan at magdagdag ng larawan', 'Kailangang sagutan ang <b>Describe Your Concern</b>. Magdagdag ng kahit isang larawan o video para makita ng maintenance ang problema.'],
                ['I-submit at sundan ito', 'I-submit ang report, pagkatapos buksan ang <b>Maintenance Log</b> para masubaybayan ito. Ang status ay <b>Under Review</b>, tapos <b>In Progress</b>, tapos <b>Resolved</b>. Sasabihan ka ng kampana kapag nagbago ito.'],
            ];
            $faq = [
                ['May nag-report na ng parehong problema. Mag-report pa ba ako?', 'Oo, ayos lang. Pinagsasama ang mga report ng parehong problema sa iisang kuwarto, at nakakatulong ang mas maraming report para makita ng admin kung ano ang madalian. Nananatili ang sarili mong paglalarawan.'],
                ['Ano ang ibig sabihin ng mga status?', '<b>Under Review</b>: natanggap na, hinihintay ang admin. <b>In Progress</b>: may maintenance staff na gumagawa nito. <b>Resolved</b>: tapos na ang trabaho at kumpirmado na.'],
                ['Hindi ako makapag-submit.', 'Tiyaking nasagutan mo ang bawat hakbang, may paglalarawan, at may kahit isang larawan o video. Larawan at video lamang, at hindi lalampas sa nakasaad na limitasyon ng laki.'],
                ['Hindi ko makita ang kuwarto o gusali ko.', 'Maaaring naka-off ito o hindi pa naidaragdag. Piliin ang pinakamalapit na lugar at sabihin sa paglalarawan kung saan ito, o magtanong sa admin.'],
                ['Saan ko papalitan ang larawan o password ko?', 'I-click ang pangalan mo sa kanang itaas, pagkatapos ang <b>Account</b>.'],
            ];
        } else {
            $intro = 'A quick guide for students and faculty: how to report a campus problem and follow what happens next.';
            $text = [
                ['Open Report an Issue', 'Choose <b>Report an Issue</b> in the menu.'],
                ['Pick the building, floor and room', 'Step 1 is the building. Step 2 is the floor, then the room where the problem is.'],
                ['Choose the concern', 'Pick the <b>Concern Type</b> (for example Electrical) and the <b>Item</b> (for example Light / Bulb). If your item is not listed, choose <b>Other</b> and type it.'],
                ['Describe it and add a photo', '<b>Describe Your Concern</b> is required. Add at least one photo or video so maintenance can see the problem.'],
                ['Submit and follow it', 'Submit the report, then open <b>Maintenance Log</b> to follow it. Its status goes <b>Under Review</b>, then <b>In Progress</b>, then <b>Resolved</b>. The bell tells you when it changes.'],
            ];
            $faq = [
                ['Someone already reported the same problem. Should I report again?', 'Yes, it is fine. Reports of the same problem in the same room are grouped together, and more reports help the admin see what is urgent. Your own description is kept.'],
                ['What do the statuses mean?', '<b>Under Review</b>: received, waiting for the admin. <b>In Progress</b>: a maintenance staff member is working on it. <b>Resolved</b>: the work is done and confirmed.'],
                ['I cannot submit.', 'Check that you filled in every step, wrote a description, and attached at least one photo or video. Images and videos only, within the size limit shown.'],
                ['I cannot find my room or building.', 'It may be switched off or not added yet. Choose the nearest place and say where in the description, or ask the admin.'],
                ['Where do I change my picture or password?', 'Click your name at the top right, then <b>Account</b>.'],
            ];
        }
    }
    $heading = $fil ? 'Paano gamitin ang FixTrack' : 'How to use FixTrack';
    $stepWord = $fil ? 'Hakbang' : 'Step';
    $faqHead = $fil ? 'Mga madalas itanong' : 'FAQ (Frequently Asked Questions)';
@endphp

<div class="card mb-3">
  <div class="card-header bg-dark text-white fw-semibold py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="bi bi-journal-bookmark me-2"></i>{{ $heading }}</span>
    <div class="btn-group btn-group-sm" role="group" aria-label="Language">
      <a href="{{ route('tutorial') }}" class="btn {{ $fil ? 'btn-outline-light' : 'btn-light' }}" @if(!$fil) aria-current="true" @endif>English</a>
      <a href="{{ route('tutorial', ['lang' => 'fil']) }}" class="btn {{ $fil ? 'btn-light' : 'btn-outline-light' }}" @if($fil) aria-current="true" @endif>Filipino</a>
    </div>
  </div>
  <div class="card-body">
    <p class="mb-0 text-body-secondary">{{ $intro }}</p>
  </div>
</div>

<div class="row g-3 mb-3">
  @foreach ($text as $i => $s)
    <div class="col-12 col-md-6 col-xl-4">
      <div class="card h-100 tut-step">
        @include('partials.tutorial-art', ['art' => $art[$i], 'alt' => $stepWord . ' ' . ($i + 1) . ': ' . $s[0]])
        <div class="card-body">
          <div class="fw-semibold mb-1"><i class="bi {{ $icons[$i] }} me-1 text-primary"></i>{{ $stepWord }} {{ $i + 1 }}: {{ $s[0] }}</div>
          <div class="small text-body-secondary">{!! $s[1] !!}</div>
        </div>
      </div>
    </div>
  @endforeach
</div>

<div class="card">
  <div class="card-header bg-dark text-white fw-semibold py-3">{{ $faqHead }}</div>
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