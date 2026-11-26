/* FixTrack welcome tour: a step-by-step spotlight on the real dashboard (like a first-time app walkthrough).
   Starts by itself once per account (FX_TOUR.auto), and again from the account menu → "Repeat tutorial" (?tour=1). */
(function () {
  'use strict';
  var cfg = window.FX_TOUR;
  if (!cfg) { return; }

  var LANG_KEY = 'fxTourLang';
  var lang = 'en';
  try { lang = localStorage.getItem(LANG_KEY) === 'fil' ? 'fil' : 'en'; } catch (e) {}

  var UI = {
    en: { next: 'Next', back: 'Back', done: 'Got it!', skip: 'Skip', step: 'Step', of: 'of' },
    fil: { next: 'Susunod', back: 'Bumalik', done: 'Sige!', skip: 'Laktawan', step: 'Hakbang', of: 'sa' }
  };

  var T = {
    user: { dashboard: [
      { sel: null,
        t: { en: 'Welcome to FixTrack!', fil: 'Maligayang pagdating sa FixTrack!' },
        x: { en: 'Report a broken or damaged facility on campus and follow it until it is fixed. This short tour shows you around.',
             fil: 'Mag-report ng sirang pasilidad sa campus at subaybayan ito hanggang maayos. Ipapakita ng maikling tour na ito ang mga bahagi ng app.' } },
      { sel: '[data-tour="report"]',
        t: { en: 'Report an Issue', fil: 'Report an Issue' },
        x: { en: 'Start here. Pick the building, floor and room, choose the concern, describe the problem (required) and add a photo or video.',
             fil: 'Dito magsimula. Piliin ang gusali, palapag at kuwarto, piliin ang problema, ilarawan ito (kailangan) at magdagdag ng larawan o video.' } },
      { sel: '[data-tour="log"]',
        t: { en: 'Maintenance Log', fil: 'Maintenance Log' },
        x: { en: 'See all your reports and what happens to them: Under Review, then In Progress, then Resolved.',
             fil: 'Makikita rito ang lahat ng report mo at ang nangyayari sa mga ito: Under Review, tapos In Progress, tapos Resolved.' } },
      { sel: '[data-tour="issued"]',
        t: { en: 'Issued Report', fil: 'Issued Report' },
        x: { en: 'Your open reports are listed here. Click one to see its details and photos.',
             fil: 'Nakalista rito ang mga bukas mong report. I-click ang isa para makita ang detalye at mga larawan.' } },
      { sel: '#notifBtn',
        t: { en: 'Notifications', fil: 'Mga Notification' },
        x: { en: 'The bell tells you when the status of your report changes. A red number means something new.',
             fil: 'Sinasabi ng kampana kapag nagbago ang status ng report mo. Ang pulang numero ay may bago.' } },
      { sel: '#acctMenu',
        t: { en: 'Your account', fil: 'Iyong account' },
        x: { en: 'Change your picture or password here, or log out. You can play this tour again anytime from this menu: Repeat tutorial.',
             fil: 'Dito mo mapapalitan ang larawan o password, o mag-log out. Maaari mong ulitin ang tour na ito anumang oras sa menu na ito: Repeat tutorial.' } },
      { sel: null,
        t: { en: 'You are all set!', fil: 'Handa ka na!' },
        x: { en: 'Tap Report an Issue whenever something on campus needs fixing.',
             fil: 'Pindutin ang Report an Issue tuwing may kailangang ayusin sa campus.' } }
    ], report: [
      { sel: '#wizHead',
        t: { en: 'Three easy steps', fil: 'Tatlong madaling hakbang' },
        x: { en: 'A report has three steps: the building, the floor and room, then the details of the problem. The bar shows where you are. Let us try it together.',
             fil: 'May tatlong hakbang ang report: ang gusali, ang palapag at kuwarto, at ang detalye ng problema. Ipinapakita ng bar kung nasaan ka. Subukan natin ito nang sabay.' } },
      { sel: '.multi-switch', free: true, fork: true,
        t: { en: 'Report multiple problems', fil: 'Mag-report ng maraming problema' },
        x: { en: 'Have more than one problem to report? Click this switch and the tour will teach you how to report several at once. Only have one? Just press Next.',
             fil: 'Higit sa isa ang ire-report? I-click ang switch na ito at ituturo ng tour kung paano mag-report ng marami nang sabay. Isa lang? Pindutin lang ang Next.' },
        h: { en: 'Click the switch to learn multiple reports, or press Next for a single report.', fil: 'I-click ang switch para matutunan ang maraming report, o pindutin ang Next para sa isang report.' } },
      { sel: '.bld-grid', act: true, u: 'building',
        t: { en: 'Step 1: Choose the building', fil: 'Hakbang 1: Piliin ang gusali' },
        x: { en: 'Tap the building where the problem is.', fil: 'Pindutin ang gusali kung nasaan ang problema.' },
        h: { en: 'Tap a building to continue.', fil: 'Pumili ng gusali para magpatuloy.' } },
      { sel: '#nextBtn', act: true, u: 'step2',
        t: { en: 'Press Next', fil: 'Pindutin ang Next' },
        x: { en: 'Press Next to go to the floor and room. Previous takes you back if you want to change something.',
             fil: 'Pindutin ang Next para pumunta sa palapag at kuwarto. Ibabalik ka ng Previous kung may gusto kang baguhin.' },
        h: { en: 'Press the Next button.', fil: 'Pindutin ang Next button.' } },
      { sel: '#floorChoices', act: true, u: 'floor',
        t: { en: 'Step 2: Choose the floor', fil: 'Hakbang 2: Piliin ang palapag' },
        x: { en: 'Tap the floor where the problem is.', fil: 'Pindutin ang palapag kung nasaan ang problema.' },
        h: { en: 'Tap a floor to continue.', fil: 'Pumili ng palapag para magpatuloy.' } },
      { sel: '#roomChoices', act: true, u: 'room',
        t: { en: 'Choose the room', fil: 'Piliin ang kuwarto' },
        x: { en: 'Now tap the room.', fil: 'Ngayon, pindutin ang kuwarto.' },
        h: { en: 'Tap a room to continue.', fil: 'Pumili ng kuwarto para magpatuloy.' } },
      { sel: '#nextBtn', act: true, u: 'step3',
        t: { en: 'Press Next', fil: 'Pindutin ang Next' },
        x: { en: 'Press Next to describe the problem.', fil: 'Pindutin ang Next para ilarawan ang problema.' },
        h: { en: 'Press the Next button.', fil: 'Pindutin ang Next button.' } },
      { sel: '#type', act: true, u: 'type',
        t: { en: 'Step 3: Concern Type', fil: 'Hakbang 3: Concern Type' },
        x: { en: 'Choose the kind of problem, for example Electrical or Plumbing.', fil: 'Piliin ang uri ng problema, halimbawa Electrical o Plumbing.' },
        h: { en: 'Choose a Concern Type.', fil: 'Pumili ng Concern Type.' } },
      { sel: '#item', act: true, u: 'item',
        t: { en: 'Choose the item', fil: 'Piliin ang item' },
        x: { en: 'Choose what is broken, for example Light / Bulb. If it is not listed, choose Other and type it.', fil: 'Piliin kung ano ang sira, halimbawa Light / Bulb. Kung wala sa listahan, piliin ang Other at i-type ito.' },
        h: { en: 'Choose an Item.', fil: 'Pumili ng Item.' } },
      { sel: '#description', act: true, u: 'description',
        t: { en: 'Describe Your Concern', fil: 'Ilarawan ang problema' },
        x: { en: 'Tell us what is wrong. This is required, so the report cannot be sent without it.', fil: 'Sabihin kung ano ang problema. Kailangan ito, kaya hindi maipapadala ang report kung wala ito.' },
        h: { en: 'Type a short description.', fil: 'Mag-type ng maikling paglalarawan.' } },
      { sel: '#dropzone', act: true, u: 'files',
        t: { en: 'Add a photo or video', fil: 'Magdagdag ng larawan o video' },
        x: { en: 'Press Browse Files and pick at least one photo or video so maintenance can see the problem.', fil: 'Pindutin ang Browse Files at pumili ng kahit isang larawan o video para makita ng maintenance ang problema.' },
        h: { en: 'Add a photo or video.', fil: 'Magdagdag ng larawan o video.' } },
      { sel: '#submitBtn',
        t: { en: 'Submit Report', fil: 'Submit Report' },
        x: { en: 'This sends your report to the admin. Only press it if you really have a problem to report. You can leave this page without sending. You are notified when the status changes.',
             fil: 'Ipinapadala nito ang report sa admin. Pindutin lamang kung totoong may problema kang iuulat. Maaari kang umalis sa pahinang ito nang hindi nagpapadala. Aabisuhan ka kapag nagbago ang status.' } }
    ], log: [
      { sel: '[data-tour="log-head"]',
        t: { en: 'Your reports', fil: 'Mga report mo' },
        x: { en: 'This is the list of every report you have filed and where it stands.',
             fil: 'Ito ang listahan ng lahat ng report na ginawa mo at kung nasaan na ang mga ito.' } },
      { sel: '[data-tour="log-tabs"]',
        t: { en: 'Filter by status', fil: 'I-filter ayon sa status' },
        x: { en: 'Use the tabs to see only Under Review, In Progress or Resolved reports.',
             fil: 'Gamitin ang mga tab para makita lamang ang mga report na Under Review, In Progress o Resolved.' } },
      { sel: '[data-tour="log-table"]',
        t: { en: 'Open a report', fil: 'Buksan ang report' },
        x: { en: 'Click any row to see its photos, details and history. You can also search and sort the table.',
             fil: 'I-click ang kahit anong hanay para makita ang mga larawan, detalye at kasaysayan nito. Maaari ka ring mag-search at mag-sort sa talaan.' } },
      { sel: null,
        t: { en: 'What the statuses mean', fil: 'Ibig sabihin ng mga status' },
        x: { en: 'Under Review: received, waiting for the admin. In Progress: maintenance is working on it. Resolved: done and confirmed.',
             fil: 'Under Review: natanggap na, hinihintay ang admin. In Progress: ginagawa na ng maintenance. Resolved: tapos na at kumpirmado.' } }
    ] },
    staff: { dashboard: [
      { sel: null,
        t: { en: 'Welcome to FixTrack!', fil: 'Maligayang pagdating sa FixTrack!' },
        x: { en: 'Here you pick up repair tasks and report when the work is done. This short tour shows you around.',
             fil: 'Dito ka kukuha ng mga gawain sa pag-aayos at mag-uulat kapag tapos na. Ipapakita ng maikling tour na ito ang mga bahagi ng app.' } },
      { sel: '[data-tour="available"]',
        t: { en: 'Available Tasks', fil: 'Available Tasks' },
        x: { en: 'Reports nobody has taken yet. Open one and press Take this task. This sends a request, and the admin approves it.',
             fil: 'Mga report na wala pang kumukuha. Buksan ang isa at pindutin ang Take this task. Hiling lang ito, at aaprubahan ito ng admin.' } },
      { sel: '[data-tour="assigned"]',
        t: { en: 'Assigned Task', fil: 'Assigned Task' },
        x: { en: 'Your approved tasks appear here. Go to the room and fix the problem, then open the task and press Mark as resolved with remarks and a photo of the finished work.',
             fil: 'Dito lalabas ang mga naaprubahan mong gawain. Pumunta sa kuwarto at ayusin ang problema, tapos buksan ang gawain at pindutin ang Mark as resolved kasama ang remarks at larawan ng natapos na trabaho.' } },
      { sel: '[data-tour="log"]',
        t: { en: 'Maintenance Log', fil: 'Maintenance Log' },
        x: { en: 'All reports for your office and their status.',
             fil: 'Lahat ng report para sa opisina mo at ang status ng mga ito.' } },
      { sel: '#notifBtn',
        t: { en: 'Notifications', fil: 'Mga Notification' },
        x: { en: 'You are told here when a request is approved or rejected, and when your proof is accepted or sent back.',
             fil: 'Dito ka aabisuhan kapag naaprubahan o tinanggihan ang hiling mo, at kapag tinanggap o ibinalik ang patunay mo.' } },
      { sel: '#acctMenu',
        t: { en: 'Your account', fil: 'Iyong account' },
        x: { en: 'Change your picture or password here, or log out. You can play this tour again anytime from this menu: Repeat tutorial.',
             fil: 'Dito mo mapapalitan ang larawan o password, o mag-log out. Maaari mong ulitin ang tour na ito anumang oras sa menu na ito: Repeat tutorial.' } },
      { sel: '[data-tour="available"]', free: true, nav: true,
        t: { en: 'Try it: Available Tasks', fil: 'Subukan: Available Tasks' },
        x: { en: 'Click this box and the tour will continue there with a practice task. You will take it, finish it and mark it as resolved. Nothing is saved.',
             fil: 'I-click ang kahon na ito at magpapatuloy ang tour doon na may pagsasanay na gawain. Kukunin mo ito, tatapusin at mamarkahan bilang resolved. Walang mase-save.' },
        h: { en: 'Click Available Tasks to practice, or press Next to skip.', fil: 'I-click ang Available Tasks para magsanay, o pindutin ang Next para lumaktaw.' } },
      { sel: null,
        t: { en: 'You are all set!', fil: 'Handa ka na!' },
        x: { en: 'Open Available Tasks to find your first job.',
             fil: 'Buksan ang Available Tasks para maghanap ng una mong gawain.' } }
    ], log: [
      { sel: '[data-tour="log-head"]',
        t: { en: 'Available and Assigned tasks', fil: 'Available at Assigned na gawain' },
        x: { en: 'Available Tasks are reports nobody has taken yet. Assigned Task shows only the jobs that are yours. Let us practice with a sample task. It is only practice, so nothing is saved.',
             fil: 'Ang Available Tasks ay mga report na wala pang kumukuha. Ang Assigned Task ay ang mga gawaing sa iyo lamang. Magsanay tayo sa isang halimbawang gawain. Pagsasanay lang ito, kaya walang mase-save.' } },
      { sel: '[data-tour="log-tabs"]',
        t: { en: 'Filter by status', fil: 'I-filter ayon sa status' },
        x: { en: 'Use the tabs to see only Under Review, In Progress or Resolved reports.',
             fil: 'Gamitin ang mga tab para makita lamang ang mga report na Under Review, In Progress o Resolved.' } },
      { sel: '#fxPractice .fxp-row', act: true, u: 'pOpen', enter: function () { P.set('closed'); },
        t: { en: 'Step 1: Open a task', fil: 'Hakbang 1: Buksan ang gawain' },
        x: { en: 'This sample task is open and nobody has taken it. Click it to see its details, just like a real task in the list.',
             fil: 'Bukas ang halimbawang gawain at wala pang kumukuha. I-click ito para makita ang detalye, tulad ng totoong gawain sa listahan.' },
        h: { en: 'Click the task to open it.', fil: 'I-click ang gawain para buksan.' } },
      { sel: '#fxp-take', act: true, u: 'pTake', enter: function () { P.set('open'); },
        t: { en: 'Step 2: Take this task', fil: 'Hakbang 2: Kunin ang gawain' },
        x: { en: 'Press Take this task, then confirm. This only sends a request. The task becomes yours after the admin approves it.',
             fil: 'Pindutin ang Take this task, tapos i-confirm. Hiling lang ito. Magiging iyo ang gawain kapag inaprubahan ng admin.' },
        h: { en: 'Press Take this task, then confirm.', fil: 'Pindutin ang Take this task, tapos i-confirm.' } },
      { sel: '#fxPractice', enter: function () { P.set('requested'); },
        t: { en: 'Waiting for the admin', fil: 'Hinihintay ang admin' },
        x: { en: 'Your request goes to the admin. When it is approved, the task moves to Assigned Task and becomes In Progress. You get a notification either way. Press Next to see the approved task.',
             fil: 'Napupunta sa admin ang hiling mo. Kapag naaprubahan, lilipat ang gawain sa Assigned Task at magiging In Progress. May notification ka sa alinmang kaso. Pindutin ang Next para makita ang naaprubahang gawain.' } },
      { sel: '#fxp-resolve', act: true, u: 'pResolve', enter: function () { P.set('assigned'); },
        t: { en: 'Step 3: Mark as resolved', fil: 'Hakbang 3: Markahan bilang resolved' },
        x: { en: 'This task is now in your Assigned Task. After you fix the problem, press Mark as resolved, write your remarks, add a photo or video of the finished work, and confirm.',
             fil: 'Nasa Assigned Task mo na ang gawain. Pagkatapos mong ayusin ang problema, pindutin ang Mark as resolved, isulat ang remarks, magdagdag ng larawan o video ng natapos na trabaho, at i-confirm.' },
        h: { en: 'Press Mark as resolved and fill in the popup.', fil: 'Pindutin ang Mark as resolved at punan ang popup.' } },
      { sel: '#fxPractice', enter: function () { P.set('pending'); },
        t: { en: 'The admin confirms', fil: 'Kukumpirmahin ng admin' },
        x: { en: 'The admin checks your proof. If it is good, the task becomes Resolved. If not, it is sent back to you with a note so you can fix it and mark it resolved again.',
             fil: 'Susuriin ng admin ang patunay mo. Kung maayos, magiging Resolved ang gawain. Kung hindi, ibabalik ito sa iyo na may tala para maayos mo at maimarkahan ulit na resolved.' } }
    ] }
  };

  // shown instead of the single-report steps when the person turns on "Report multiple problems"
  var MULTI = [
    { sel: '.bld-grid', act: true, u: 'building',
      t: { en: 'Report 1: Choose the building', fil: 'Report 1: Piliin ang gusali' },
      x: { en: 'Multiple reports mode is on. You will fill in one report at a time. Start by tapping the building of your first problem.',
           fil: 'Naka-on na ang maraming report. Isa-isa mong pupunan ang mga report. Magsimula sa pagpili ng gusali ng unang problema.' },
      h: { en: 'Tap a building to continue.', fil: 'Pumili ng gusali para magpatuloy.' } },
    { sel: '#nextBtn', act: true, u: 'step2',
      t: { en: 'Press Next', fil: 'Pindutin ang Next' },
      x: { en: 'Press Next to choose the floor and room.', fil: 'Pindutin ang Next para piliin ang palapag at kuwarto.' },
      h: { en: 'Press the Next button.', fil: 'Pindutin ang Next button.' } },
    { sel: '#floorChoices', act: true, u: 'floor',
      t: { en: 'Choose the floor', fil: 'Piliin ang palapag' },
      x: { en: 'Tap the floor where the problem is.', fil: 'Pindutin ang palapag kung nasaan ang problema.' },
      h: { en: 'Tap a floor to continue.', fil: 'Pumili ng palapag para magpatuloy.' } },
    { sel: '#roomChoices', act: true, u: 'room',
      t: { en: 'Choose the room', fil: 'Piliin ang kuwarto' },
      x: { en: 'Now tap the room.', fil: 'Ngayon, pindutin ang kuwarto.' },
      h: { en: 'Tap a room to continue.', fil: 'Pumili ng kuwarto para magpatuloy.' } },
    { sel: '#nextBtn', act: true, u: 'step3',
      t: { en: 'Press Next', fil: 'Pindutin ang Next' },
      x: { en: 'Press Next to describe the problem.', fil: 'Pindutin ang Next para ilarawan ang problema.' },
      h: { en: 'Press the Next button.', fil: 'Pindutin ang Next button.' } },
    { sel: '#type', act: true, u: 'type',
      t: { en: 'Concern Type', fil: 'Concern Type' },
      x: { en: 'Choose the kind of problem, for example Electrical or Plumbing.', fil: 'Piliin ang uri ng problema, halimbawa Electrical o Plumbing.' },
      h: { en: 'Choose a Concern Type.', fil: 'Pumili ng Concern Type.' } },
    { sel: '#item', act: true, u: 'item',
      t: { en: 'Choose the item', fil: 'Piliin ang item' },
      x: { en: 'Choose what is broken. If it is not listed, choose Other and type it.', fil: 'Piliin kung ano ang sira. Kung wala sa listahan, piliin ang Other at i-type ito.' },
      h: { en: 'Choose an Item.', fil: 'Pumili ng Item.' } },
    { sel: '#description', act: true, u: 'description',
      t: { en: 'Describe Your Concern', fil: 'Ilarawan ang problema' },
      x: { en: 'Tell us what is wrong. This is required.', fil: 'Sabihin kung ano ang problema. Kailangan ito.' },
      h: { en: 'Type a short description.', fil: 'Mag-type ng maikling paglalarawan.' } },
    { sel: '#dropzone', act: true, u: 'files',
      t: { en: 'Add a photo or video', fil: 'Magdagdag ng larawan o video' },
      x: { en: 'Every report needs at least one photo or video. Press Browse Files and pick one.', fil: 'Bawat report ay kailangan ng kahit isang larawan o video. Pindutin ang Browse Files at pumili.' },
      h: { en: 'Add a photo or video.', fil: 'Magdagdag ng larawan o video.' } },
    { sel: '#submitBtn', act: true, u: 'queued',
      t: { en: 'Add it to your list', fil: 'Idagdag sa listahan' },
      x: { en: 'In this mode the button says Add to list instead of Submit. It asks \u201cAre you sure you want to report this room?\u201d. Confirm it and this report goes into your list. Nothing is sent yet.',
           fil: 'Sa mode na ito, \u201cAdd to list\u201d ang nakalagay sa button sa halip na Submit. Itatanong nito ang \u201cSigurado ka bang i-report ang kuwartong ito?\u201d. I-confirm ito at mapupunta ang report sa listahan mo. Wala pang naipapadala.' },
      h: { en: 'Press Add to list, then confirm.', fil: 'Pindutin ang Add to list, tapos i-confirm.' } },
    { sel: '#receipt',
      t: { en: 'Your list (the receipt)', fil: 'Ang listahan mo (resibo)' },
      x: { en: 'Every report you add appears here with its room, concern and number of files. Press the red \u2715 to remove one. The form went back to step 1 so you can add your next problem the same way. You can add up to 10.',
           fil: 'Lahat ng idinagdag mong report ay lalabas dito kasama ang kuwarto, concern at bilang ng files. Pindutin ang pulang \u2715 para alisin ang isa. Bumalik ang form sa hakbang 1 para maidagdag mo ang susunod na problema sa parehong paraan. Hanggang 10 ang puwede.' } },
    { sel: '#sendAllBtn',
      t: { en: 'Submit all your reports', fil: 'Ipadala ang lahat ng report' },
      x: { en: 'When your list is complete, press this button. It asks one more time, then sends all the reports together. Only press it if you really have problems to report. You can leave this page without sending.',
           fil: 'Kapag kumpleto na ang listahan, pindutin ang button na ito. Magtatanong ito muli, tapos ipapadala ang lahat ng report nang sabay. Pindutin lang ito kung may talagang problema kang ire-report. Puwede kang umalis sa page na ito nang hindi nagpapadala.' } }
  ];

  function $v(sel) { var e = document.querySelector(sel); return e ? String(e.value || '').trim() : ''; }
  var U = {
    building:    function () { return $v('#building') !== ''; },
    step2:       function () { return !!document.querySelector('.wiz-step[data-step="2"].active'); },
    floor:       function () { return $v('#floor') !== ''; },
    room:        function () { return $v('#room') !== ''; },
    step3:       function () { return !!document.querySelector('.wiz-step[data-step="3"].active'); },
    type:        function () { return $v('#type') !== ''; },
    item:        function () { var e = document.querySelector('#item'); return !e || e.hidden || $v('#item') !== ''; },
    description: function () { return $v('#description') !== ''; },
    queued:      function () { var c = document.getElementById('receiptCount'); return !!c && parseInt(c.textContent, 10) > 0; },
    files:       function () { return document.querySelectorAll('#fileList li').length > 0; },
    pOpen:       function () { return P.state !== 'closed'; },
    pTake:       function () { return P.state === 'requested' || P.state === 'assigned' || P.state === 'pending'; },
    pResolve:    function () { return P.state === 'pending'; }
  };

  // ---- practice task for the maintenance staff tour (never sent to the server) ----
  var P = {
    state: 'closed', box: null,
    build: function () {
      if (P.box || cfg.role !== 'staff' || cfg.page !== 'log') { return; }
      var anchor = document.querySelector('[data-tour="log-head"]');
      var card = anchor && anchor.closest('.card');
      if (!card) { return; }
      var d = document.createElement('div');
      d.id = 'fxPractice'; d.className = 'card border-warning mb-3';
      d.innerHTML =
        '<div class="card-header bg-warning-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">' +
          '<span class="fw-semibold"><i class="bi bi-mortarboard me-1"></i>Practice task</span>' +
          '<span class="badge text-bg-warning">Practice only: nothing is saved</span></div>' +
        '<div class="card-body">' +
          '<div class="fxp-row d-flex flex-wrap gap-3 align-items-center border rounded p-2" role="button" tabindex="0" style="cursor:pointer">' +
            '<code>PRACTICE-001</code><span>Room 201, Main Building</span><span>Electrical &middot; Light / Bulb</span>' +
            '<span class="badge text-bg-warning ms-auto" id="fxp-badge">Under Review</span></div>' +
          '<div id="fxp-detail" hidden class="mt-3">' +
            '<p class="mb-2"><strong>Problem:</strong> The light in this room does not turn on.</p>' +
            '<div class="alert alert-info py-2 mb-2" id="fxp-text"></div>' +
            '<div id="fxp-btns" class="d-flex flex-wrap gap-2"></div></div></div>';
      card.parentNode.insertBefore(d, card);
      P.box = d;
      d.querySelector('.fxp-row').addEventListener('click', function () { if (P.state === 'closed') { P.set('open'); } });
      d.querySelector('.fxp-row').addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && P.state === 'closed') { e.preventDefault(); P.set('open'); } });
    },
    destroy: function () { if (P.box) { P.box.remove(); P.box = null; } P.state = 'closed'; },
    btn: function (id, label, cls, fn) {
      var b = document.createElement('button');
      b.type = 'button'; b.id = id; b.className = 'btn btn-sm ' + cls; b.textContent = label;
      if (fn) { b.addEventListener('click', fn); } else { b.disabled = true; }
      document.getElementById('fxp-btns').appendChild(b);
    },
    set: function (st) {
      if (!P.box) { return; }
      P.state = st;
      var det = document.getElementById('fxp-detail'), txt = document.getElementById('fxp-text'), badge = document.getElementById('fxp-badge');
      document.getElementById('fxp-btns').innerHTML = '';
      det.hidden = st === 'closed';
      badge.textContent = (st === 'assigned' || st === 'pending') ? 'In Progress' : 'Under Review';
      badge.className = 'badge ms-auto ' + ((st === 'assigned' || st === 'pending') ? 'text-bg-primary' : 'text-bg-warning');
      if (st === 'open') {
        txt.textContent = 'This task is open. You can ask to take it, and the admin will confirm.';
        P.btn('fxp-take', 'Take this task', 'btn-primary', P.take);
      } else if (st === 'requested') {
        txt.textContent = 'You asked to take this task. Waiting for the admin to approve.';
        P.btn('fxp-cancel', 'Cancel request', 'btn-outline-secondary');
      } else if (st === 'assigned') {
        txt.textContent = 'Finished the work? Mark it as resolved and the admin will confirm it.';
        P.btn('fxp-resolve', 'Mark as resolved', 'btn-success', P.resolve);
      } else if (st === 'pending') {
        txt.textContent = 'You marked this task as resolved. Waiting for the admin to confirm.';
      }
    },
    take: function () {
      var q = window.fxConfirm ? window.fxConfirm({ text: 'Ask to take PRACTICE-001? It only becomes yours after the admin approves it.' }) : Promise.resolve(true);
      q.then(function (ok) { if (ok) { P.set('requested'); } });
    },
    resolve: function () {
      var html =
        '<p class="small text-body-secondary mb-2">The admin has to confirm it before it is closed.</p>' +
        '<textarea id="sw-remarks" class="form-control mb-2" rows="3" maxlength="1000" placeholder="Remarks: what was done to fix the problem?"></textarea>' +
        '<div class="text-start small fw-semibold mb-1">Photo or video of the finished work</div>' +
        '<input type="file" id="sw-proof" class="form-control" multiple accept="image/*,video/*">';
      var q = window.fxConfirm ? window.fxConfirm({
        title: 'Mark PRACTICE-001 as resolved?', html: html, yes: 'Yes, mark as resolved',
        preConfirm: function () {
          var rem = document.getElementById('sw-remarks').value.trim(), fs = document.getElementById('sw-proof').files, msg = '';
          if (!rem) { msg = 'Please write your remarks about the work done.'; }
          else if (!fs.length) { msg = 'Please add a photo or video of the finished work.'; }
          if (msg) { Swal.showValidationMessage(msg); return false; }
          return true;
        }
      }) : Promise.resolve(true);
      q.then(function (ok) { if (ok) { P.set('pending'); } });
    }
  };

  var steps = (T[cfg.role] || T.user)[cfg.page];
  if (!steps) { return; }
  var base = steps;
  // the multiple-reports switch picks which steps come after it
  function branch(multi) {
    var f = 0;
    for (var k = 0; k < base.length; k++) { if (base[k].fork) { f = k; } }
    steps = base.slice(0, f + 1).concat(multi ? MULTI : base.slice(f + 1));
  }
  document.addEventListener('change', function (e) {
    if (!els || !e.target || e.target.id !== 'multiToggle' || !steps[i] || !steps[i].fork) { return; }
    branch(e.target.checked);
    render();
    if (e.target.checked) { setTimeout(function () { if (els && steps[i] && steps[i].fork) { go(1); } }, 500); }
  });
  var i = 0, els = null, marked = false, poll = null, wasMet = false;

  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (html != null) { e.innerHTML = html; } return e; }

  function markSeen() {
    if (marked || !cfg.auto) { return; }
    marked = true;
    try {
      fetch(cfg.doneUrl, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'page=' + encodeURIComponent(cfg.page) });
    } catch (e) {}
  }

  function close() {
    markSeen();
    clearInterval(poll); poll = null;
    window.removeEventListener('resize', place);
    window.removeEventListener('scroll', place, true);
    document.removeEventListener('keydown', onKey);
    if (els) { els.block.remove(); els.hole.remove(); els.card.remove(); els = null; }
    P.destroy();
    document.body.classList.remove('fxt-on');
  }

  // the demo reached its last step: say so in a popup. On Report an Issue nothing was sent, so start the person on a clean form
  var END = {
    report:    { en: ['You\u2019re now ready for your first report!', 'That was only practice, so nothing was sent. You can now report a real problem.', 'Start my report'],
                 fil: ['Handa ka na para sa una mong report!', 'Pagsasanay lang iyon, walang naipadala. Maaari ka nang mag-report ng totoong problema.', 'Simulan ang report ko'] },
    dashboard: { en: ['You\u2019re all set!', 'You now know your way around the dashboard. You can repeat this tour anytime from the account menu.', 'Got it'],
                 fil: ['Handa ka na!', 'Alam mo na ang pasikot-sikot ng dashboard. Puwede mong ulitin ang tour na ito anumang oras sa account menu.', 'Sige'] },
    log:       { en: ['You\u2019re all set!', 'You now know how to follow your reports in the Maintenance Log. You can repeat this tour anytime from the account menu.', 'Got it'],
                 fil: ['Handa ka na!', 'Alam mo na kung paano subaybayan ang mga report sa Maintenance Log. Puwede mong ulitin ang tour na ito anumang oras sa account menu.', 'Sige'] }
  };
  // the maintenance staff account has its own wording
  var END_STAFF = {
    dashboard: { en: ['You\u2019re all set!', 'You now know where to find your assigned tasks and the available ones. You can repeat this tour anytime from the account menu.', 'Got it'],
                 fil: ['Handa ka na!', 'Alam mo na kung saan makikita ang mga naka-assign sa iyo at ang mga available na gawain. Puwede mong ulitin ang tour na ito anumang oras sa account menu.', 'Sige'] },
    log:       { en: ['You\u2019re now ready for your first task!', 'That was only practice, so nothing was saved. Open Available Tasks and take a real task. You can repeat this tour anytime from the account menu.', 'Got it'],
                 fil: ['Handa ka na para sa una mong gawain!', 'Pagsasanay lang iyon, kaya walang na-save. Buksan ang Available Tasks at kumuha ng totoong gawain. Puwede mong ulitin ang tour na ito anumang oras sa account menu.', 'Sige'] }
  };
  function finish() {
    close();
    var e = (cfg.role === 'staff' && END_STAFF[cfg.page]) || END[cfg.page];
    if (!e) { return; }
    var isReport = cfg.page === 'report';
    if (isReport) { window.FX_NO_UNLOAD_GUARD = true; }
    var after = function () { if (isReport) { window.location.href = window.location.pathname; } };
    var m = e[lang === 'fil' ? 'fil' : 'en'];
    if (window.Swal) {
      Swal.fire({ icon: 'success', title: m[0], text: m[1], confirmButtonText: m[2], confirmButtonColor: '#1c4aa0', allowOutsideClick: !isReport }).then(after);
    } else { window.alert(m[0] + '\n\n' + m[1]); after(); }
  }

  function onKey(e) {
    var tg = e.target && e.target.tagName;
    if (e.key !== 'Escape' && (tg === 'INPUT' || tg === 'TEXTAREA' || tg === 'SELECT')) { return; }   // typing is not tour navigation
    if (e.key === 'Escape') { close(); }
    else if (e.key === 'ArrowRight' || e.key === 'Enter') { go(1); }
    else if (e.key === 'ArrowLeft') { go(-1); }
  }

  function go(d) {
    var n = i + d;
    if (n < 0) { return; }
    if (d > 0 && steps[i].act && !met()) { return; }
    if (n >= steps.length) { finish(); return; }
    i = n; render();
  }

  function met() { var u = steps[i].u; return !u || !U[u] || U[u](); }

  // an interactive step moves on by itself once the person has done what it asks
  function watch() {
    if (!els) { return; }
    var s = steps[i];
    var pop = !!document.querySelector('.swal2-container');          // a confirm popup is open: stay out of its way
    els.card.style.visibility = pop ? 'hidden' : '';
    els.hole.style.visibility = pop ? 'hidden' : '';
    if (s.act) {
      var ok = met(), nx = els.card.querySelector('.fxt-next');
      if (nx) { nx.disabled = !ok; nx.classList.toggle('fxt-wait', !ok); }
      if (ok && !wasMet) { wasMet = true; setTimeout(function () { if (els && steps[i] === s && i < steps.length - 1) { go(1); } }, 450); }
      wasMet = ok || wasMet;
    }
    place();
  }

  function target() {
    var s = steps[i];
    if (!s.sel) { return null; }
    var t = document.querySelector(s.sel);
    if (!t) { return null; }
    var r = t.getBoundingClientRect();
    return (r.width > 0 && r.height > 0) ? t : null;
  }

  function render() {
    var s = steps[i], u = UI[lang], last = i === steps.length - 1;
    if (s.enter) { s.enter(); }
    var dots = '';
    for (var k = 0; k < steps.length; k++) { dots += '<i class="' + (k === i ? 'on' : '') + '"></i>'; }
    els.card.innerHTML =
      '<div class="fxt-top"><span class="fxt-count">' + u.step + ' ' + (i + 1) + ' ' + u.of + ' ' + steps.length + '</span>' +
      '<span class="fxt-lang" role="group" aria-label="Language"><button type="button" data-l="en" class="' + (lang === 'en' ? 'on' : '') + '">EN</button><button type="button" data-l="fil" class="' + (lang === 'fil' ? 'on' : '') + '">FIL</button></span></div>' +
      '<h3 class="fxt-title">' + s.t[lang] + '</h3>' +
      '<p class="fxt-text">' + s.x[lang] + '</p>' +
      ((s.act || s.free) && s.h ? '<p class="fxt-hint"><i class="bi bi-hand-index-thumb"></i> ' + s.h[lang] + '</p>' : '') +
      '<div class="fxt-dots">' + dots + '</div>' +
      '<div class="fxt-btns">' +
        (last ? '<span></span>' : '<button type="button" class="fxt-skip">' + u.skip + '</button>') +
        '<span>' + (i > 0 ? '<button type="button" class="fxt-back">' + u.back + '</button>' : '') +
        '<button type="button" class="fxt-next">' + (last ? u.done : u.next) + '</button></span>' +
      '</div>';
    els.card.querySelector('.fxt-next').onclick = function () { go(1); };
    var b = els.card.querySelector('.fxt-back'); if (b) { b.onclick = function () { go(-1); }; }
    var sk = els.card.querySelector('.fxt-skip'); if (sk) { sk.onclick = function () { close(); }; }
    Array.prototype.forEach.call(els.card.querySelectorAll('.fxt-lang button'), function (btn) {
      btn.onclick = function () { lang = btn.getAttribute('data-l'); try { localStorage.setItem(LANG_KEY, lang); } catch (e) {} render(); };
    });
    wasMet = s.act ? met() : true;
    var t = target();
    if (t) {
      if (t.getBoundingClientRect().height > window.innerHeight * 0.55) { t.scrollIntoView({ block: 'start', behavior: 'auto' }); window.scrollBy(0, -90); }
      else { t.scrollIntoView({ block: 'center', behavior: 'auto' }); }
    }
    watch();
    els.card.querySelector('.fxt-next').focus({ preventScroll: true });
  }

  function place() {
    if (!els) { return; }
    var t = target(), card = els.card, hole = els.hole, pad = 6, vw = window.innerWidth, vh = window.innerHeight;
    var act = !!(steps[i].act || steps[i].free);
    els.block.style.display = act ? 'none' : '';          // interactive steps let the person click the real page
    hole.classList.toggle('fxt-soft', act);
    if (!t) {
      hole.style.cssText = 'left:50%;top:50%;width:0;height:0';
      hole.classList.add('fxt-none');
      card.style.left = Math.max(12, (vw - card.offsetWidth) / 2) + 'px';
      card.style.top = Math.max(12, (vh - card.offsetHeight) / 2) + 'px';
      return;
    }
    hole.classList.remove('fxt-none');
    var r = t.getBoundingClientRect();
    hole.style.left = (r.left - pad) + 'px'; hole.style.top = (r.top - pad) + 'px';
    hole.style.width = (r.width + pad * 2) + 'px'; hole.style.height = (r.height + pad * 2) + 'px';
    var cw = card.offsetWidth, ch = card.offsetHeight, gap = 14;
    if (r.height > vh * 0.55) {                             // a very tall target: keep the card in a corner of the screen
      card.style.left = Math.max(12, vw - cw - 12) + 'px'; card.style.top = Math.max(8, vh - ch - 12) + 'px';
      return;
    }
    var below = vh - r.bottom, above = r.top;
    var top = below >= ch + gap + pad || below >= above ? r.bottom + pad + gap : r.top - pad - gap - ch;
    if (top + ch > vh - 8) { top = Math.max(8, vh - ch - 8); }
    if (top < 8) { top = 8; }
    var left = r.left + r.width / 2 - cw / 2;
    left = Math.min(Math.max(12, left), vw - cw - 12);
    card.style.left = left + 'px'; card.style.top = top + 'px';
  }

  function start() {
    if (els) { return; }
    steps = base; i = 0;
    P.build();
    els = { block: el('div', 'fxt-block'), hole: el('div', 'fxt-hole'), card: el('div', 'fxt-card') };
    els.card.setAttribute('role', 'dialog'); els.card.setAttribute('aria-live', 'polite');
    document.body.appendChild(els.block); document.body.appendChild(els.hole); document.body.appendChild(els.card);
    document.body.classList.add('fxt-on');
    window.addEventListener('resize', place);
    window.addEventListener('scroll', place, true);
    document.addEventListener('keydown', onKey);
    poll = setInterval(watch, 300);
    render();
  }

  // a step marked nav: clicking the real link carries the tour to the next page
  document.addEventListener('click', function (e) {
    if (!els || !steps[i] || !steps[i].nav || !e.target.closest) { return; }
    var a = e.target.closest(steps[i].sel);
    if (!a || !a.href) { return; }
    e.preventDefault();
    var u = new URL(a.href, location.href); u.searchParams.set('tour', '1');
    location.href = u.toString();
  }, true);

  window.FxTour = { start: start };

  document.addEventListener('DOMContentLoaded', function () {
    // account menu → "Repeat tutorial": replay the demo of the page you are on
    var rep = document.getElementById('repeatTour');
    if (rep) {
      rep.addEventListener('click', function (e) {
        e.preventDefault();
        try { var tg = document.getElementById('acctMenu'); var dd = window.bootstrap && bootstrap.Dropdown.getInstance(tg); if (dd) { dd.hide(); } } catch (x) {}
        start();
      });
    }
    if (cfg.replay) {
      try { var q = new URLSearchParams(location.search); q.delete('tour'); history.replaceState(null, '', location.pathname + (q.toString() ? '?' + q.toString() : '')); } catch (e) {}
      setTimeout(start, 300);
    } else if (cfg.auto) {
      setTimeout(start, 700);
    }
  });
})();