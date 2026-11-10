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
    user: [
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
    ],
    staff: [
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
      { sel: null,
        t: { en: 'You are all set!', fil: 'Handa ka na!' },
        x: { en: 'Open Available Tasks to find your first job.',
             fil: 'Buksan ang Available Tasks para maghanap ng una mong gawain.' } }
    ]
  };

  var steps = T[cfg.role] || T.user;
  var i = 0, els = null, marked = false;

  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (html != null) { e.innerHTML = html; } return e; }

  function markSeen() {
    if (marked || !cfg.auto) { return; }
    marked = true;
    try {
      fetch(cfg.doneUrl, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    } catch (e) {}
  }

  function close() {
    markSeen();
    window.removeEventListener('resize', place);
    window.removeEventListener('scroll', place, true);
    document.removeEventListener('keydown', onKey);
    if (els) { els.block.remove(); els.hole.remove(); els.card.remove(); els = null; }
    document.body.classList.remove('fxt-on');
  }

  function onKey(e) {
    if (e.key === 'Escape') { close(); }
    else if (e.key === 'ArrowRight' || e.key === 'Enter') { go(1); }
    else if (e.key === 'ArrowLeft') { go(-1); }
  }

  function go(d) {
    var n = i + d;
    if (n < 0) { return; }
    if (n >= steps.length) { close(); return; }
    i = n; render();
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
    var dots = '';
    for (var k = 0; k < steps.length; k++) { dots += '<i class="' + (k === i ? 'on' : '') + '"></i>'; }
    els.card.innerHTML =
      '<div class="fxt-top"><span class="fxt-count">' + u.step + ' ' + (i + 1) + ' ' + u.of + ' ' + steps.length + '</span>' +
      '<span class="fxt-lang" role="group" aria-label="Language"><button type="button" data-l="en" class="' + (lang === 'en' ? 'on' : '') + '">EN</button><button type="button" data-l="fil" class="' + (lang === 'fil' ? 'on' : '') + '">FIL</button></span></div>' +
      '<h3 class="fxt-title">' + s.t[lang] + '</h3>' +
      '<p class="fxt-text">' + s.x[lang] + '</p>' +
      '<div class="fxt-dots">' + dots + '</div>' +
      '<div class="fxt-btns">' +
        (last ? '<span></span>' : '<button type="button" class="fxt-skip">' + u.skip + '</button>') +
        '<span>' + (i > 0 ? '<button type="button" class="fxt-back">' + u.back + '</button>' : '') +
        '<button type="button" class="fxt-next">' + (last ? u.done : u.next) + '</button></span>' +
      '</div>';
    els.card.querySelector('.fxt-next').onclick = function () { go(1); };
    var b = els.card.querySelector('.fxt-back'); if (b) { b.onclick = function () { go(-1); }; }
    var sk = els.card.querySelector('.fxt-skip'); if (sk) { sk.onclick = close; }
    Array.prototype.forEach.call(els.card.querySelectorAll('.fxt-lang button'), function (btn) {
      btn.onclick = function () { lang = btn.getAttribute('data-l'); try { localStorage.setItem(LANG_KEY, lang); } catch (e) {} render(); };
    });
    var t = target();
    if (t) { t.scrollIntoView({ block: 'center', behavior: 'auto' }); }
    place();
    els.card.querySelector('.fxt-next').focus({ preventScroll: true });
  }

  function place() {
    if (!els) { return; }
    var t = target(), card = els.card, hole = els.hole, pad = 6, vw = window.innerWidth, vh = window.innerHeight;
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
    i = 0;
    els = { block: el('div', 'fxt-block'), hole: el('div', 'fxt-hole'), card: el('div', 'fxt-card') };
    els.card.setAttribute('role', 'dialog'); els.card.setAttribute('aria-live', 'polite');
    document.body.appendChild(els.block); document.body.appendChild(els.hole); document.body.appendChild(els.card);
    document.body.classList.add('fxt-on');
    window.addEventListener('resize', place);
    window.addEventListener('scroll', place, true);
    document.addEventListener('keydown', onKey);
    render();
  }

  window.FxTour = { start: start };

  document.addEventListener('DOMContentLoaded', function () {
    if (cfg.replay) {
      try { history.replaceState(null, '', cfg.dashboard); } catch (e) {}
      start();
    } else if (cfg.auto) {
      setTimeout(start, 600);
    }
  });
})();
