/* FixTrack shared script: notification bell, confirmation popups, report details popup. */
var FX = window.FX || { csrf: '', urls: {} };

// Notification bell: refreshes every 15 seconds
(function () {
  var badge = document.getElementById('notifBadge'), list = document.getElementById('notifList');
  if (!badge || !list) return;
  var CSRF = FX.csrf;

  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

  function draw(data) {
    var n = data.unread || 0;
    badge.hidden = n === 0;
    badge.textContent = n > 99 ? '99+' : n;
    if (!data.items.length) {
      list.innerHTML = '<div class="text-center text-body-secondary small py-4"><i class="bi bi-bell-slash fs-4 d-block mb-1"></i>No notifications yet</div>';
      return;
    }
    list.innerHTML = data.items.map(function (it) {
      return '<a href="' + FX.urls.notifGo + it.id + '" class="d-flex gap-2 px-3 py-2 text-decoration-none border-bottom ' +
             (it.read ? 'text-body' : 'bg-primary-subtle text-body fw-semibold') + '">' +
             '<i class="bi bi-' + esc(it.icon) + ' fs-5 text-primary flex-shrink-0"></i>' +
             '<span class="flex-grow-1"><span class="d-block small">' + esc(it.text) + '</span>' +
             '<span class="text-body-secondary fw-normal" style="font-size:.72rem">' + esc(it.time) + '</span></span>' +
             (it.read ? '' : '<span class="rounded-circle bg-primary flex-shrink-0 mt-1" style="width:8px;height:8px"></span>') + '</a>';
    }).join('');
  }

  function load() {
    fetch(FX.urls.notifJson, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d) draw(d); })
      .catch(function () {});
  }

  document.getElementById('notifReadAll').addEventListener('click', function () {
    var fd = new FormData();
    fd.append('_token', CSRF); fd.append('action', 'read_all');
    fetch(FX.urls.notifReadAll, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': CSRF } }).then(load);
  });
  document.getElementById('notifBtn').addEventListener('show.bs.dropdown', load);

  load();
  setInterval(function () { if (!document.hidden) load(); }, FX.pollMs || 15000);
})();

// Shared "Are you sure?" popup. Returns a Promise that resolves true (confirmed) or false.
//   fxConfirm({ title, text, yes, no, icon })
// Any <form data-confirm="Message?"> is confirmed automatically before it submits
// (optional: data-confirm-title, data-confirm-yes).
window.fxConfirm = function (o) {
  o = o || {};
  if (!window.Swal) return Promise.resolve(window.confirm(o.text || o.title || 'Are you sure?'));
  return Swal.fire({
    icon: o.icon || 'warning',
    title: o.title || 'Are you sure?',
    text: o.html ? undefined : (o.text || ''),
    html: o.html || undefined,
    preConfirm: o.preConfirm || undefined,
    width: o.width || undefined,
    showCancelButton: !o.hideCancel,
    confirmButtonText: o.yes || 'Yes, confirm',
    cancelButtonText: o.no || 'Cancel',
    confirmButtonColor: '#3085d6',
    cancelButtonColor: '#d33',
    reverseButtons: false,
    focusCancel: true,
    target: document.querySelector('.modal.show') || document.body
  }).then(function (r) { return !!r.isConfirmed; });
};

document.addEventListener('submit', function (e) {
  var f = e.target;
  if (!f || !f.dataset || !f.dataset.confirm || f.dataset.confirmed === '1') return;
  e.preventDefault();
  window.fxConfirm({ title: f.dataset.confirmTitle, text: f.dataset.confirm, yes: f.dataset.confirmYes })
    .then(function (ok) { if (ok) { f.dataset.confirmed = '1'; f.submit(); } });
}, true);

(function () {
  var modal = document.getElementById('reportModal');
  if (!modal) return;
  var $ = function (id) { return document.getElementById(id); };
  var DIR = FX.urls.uploads;

  // ----- Lightbox: enlarge photos / videos, with next / previous when there are several -----
  var lb = document.getElementById('fxLightbox'), lbBody = document.getElementById('fxLightboxBody');
  var lbPrev = lb.querySelector('.lb-prev'), lbNext = lb.querySelector('.lb-next'), lbCount = document.getElementById('fxLbCount');
  var lbList = [], lbIdx = 0, currentFiles = [];

  function drawLightbox() {
    var file = lbList[lbIdx];
    lbBody.innerHTML = '';                                  // also stops a playing video
    var el = document.createElement(file.kind === 'video' ? 'video' : 'img');
    if (file.kind === 'video') { el.controls = true; el.autoplay = true; } else { el.alt = file.name; }
    el.src = DIR + encodeURIComponent(file.file);
    el.addEventListener('click', function (e) { e.stopPropagation(); });
    lbBody.appendChild(el);
    var many = lbList.length > 1;
    lbPrev.hidden = lbNext.hidden = lbCount.hidden = !many;
    lbCount.textContent = (lbIdx + 1) + ' / ' + lbList.length;
  }
  function openLightbox(list, index) {
    if (!list || !list.length) return;
    lbList = list;
    lbIdx = Math.max(0, Math.min(index || 0, list.length - 1));
    drawLightbox();
    lb.classList.add('open');
  }
  function stepLightbox(by) {
    if (lbList.length < 2) return;
    lbIdx = (lbIdx + by + lbList.length) % lbList.length;
    drawLightbox();
  }
  function closeLightbox() { lb.classList.remove('open'); lbBody.innerHTML = ''; }

  lb.addEventListener('click', closeLightbox);                // click the dark background to close
  lbPrev.addEventListener('click', function (e) { e.stopPropagation(); stepLightbox(-1); });
  lbNext.addEventListener('click', function (e) { e.stopPropagation(); stepLightbox(1); });
  document.addEventListener('keydown', function (e) {
    if (!lb.classList.contains('open')) return;
    if (e.key === 'Escape') { e.stopPropagation(); closeLightbox(); }
    else if (e.key === 'ArrowLeft') { e.preventDefault(); stepLightbox(-1); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); stepLightbox(1); }
  }, true);
  var touchX = null;                                          // swipe left / right on a phone
  lb.addEventListener('touchstart', function (e) { touchX = e.changedTouches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', function (e) {
    if (touchX === null) return;
    var dx = e.changedTouches[0].clientX - touchX;
    touchX = null;
    if (Math.abs(dx) > 50) stepLightbox(dx < 0 ? 1 : -1);
  }, { passive: true });
  modal.addEventListener('hidden.bs.modal', closeLightbox);

  function showMedia(file) {
    var box = $('rm-media');
    box.innerHTML = '';
    if (!file) {
      var ph = document.createElement('div');
      ph.innerHTML = '<i class="bi bi-image fs-1 d-block"></i><span class="small">No photo or video attached</span>';
      box.appendChild(ph);
      return;
    }
    var el;
    if (file.kind === 'video') {
      el = document.createElement('video');
      el.controls = true;
    } else {
      el = document.createElement('img');
      el.alt = file.name;
      el.title = 'Click to enlarge';
      el.addEventListener('click', function () { openLightbox(currentFiles, Math.max(0, currentFiles.indexOf(file))); });
    }
    el.src = DIR + encodeURIComponent(file.file);
    box.appendChild(el);
  }

  // Show the description that belongs to the selected photo (its own report), not all of them together.
  // Descriptions that no photo carries (a report filed without a photo) are listed separately underneath.
  function showDesc(file) {
    var d = currentD, box = $('rm-desc'), label = $('rm-desc-label');
    if (!d) return;
    var files = d.files || [];
    var tagged = files.some(function (f) { return f && f.text; });
    var own = (file && file.text) ? file.text : '';
    var texts = own ? [own] : (d.descriptions || []);

    // descriptions not carried by any photo (match each photo text once)
    var rest = (d.descriptions || []).slice();
    if (tagged) {
      files.forEach(function (f) {
        var k = f && f.text ? rest.indexOf(f.text) : -1;
        if (k > -1) rest.splice(k, 1);
      });
    } else {
      rest = [];
    }

    box.innerHTML = '';
    texts.forEach(function (t) {
      var p = document.createElement('div');
      p.textContent = t;
      box.appendChild(p);
    });
    if (own && rest.length) {
      var h = document.createElement('div');
      h.className = 'small text-body-secondary mt-2';
      h.textContent = 'Other reports without a photo:';
      box.appendChild(h);
      rest.forEach(function (t) {
        var p = document.createElement('div');
        p.className = 'small';
        p.textContent = t;
        box.appendChild(p);
      });
    }
    if (label) {
      var i = files.indexOf(file);
      label.textContent = (own && files.length > 1 && i > -1) ? 'Description (photo ' + (i + 1) + ' of ' + files.length + ')' : 'Description';
    }
    $('rm-desc-wrap').hidden = texts.length === 0;

    var by = $('rm-by');                                   // admin only: show who filed the selected photo
    if (by) {
      var names = (file && file.by) ? [file.by] : (d.reporters || []);
      by.textContent = names.join(', ');
      $('rm-by-wrap').hidden = names.length === 0;
    }
  }

  function fillThumbs(files) {
    var wrap = $('rm-thumbs');
    wrap.innerHTML = '';
    if (files.length < 2) return;
    files.forEach(function (f, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.title = f.name;
      if (i === 0) b.className = 'active';
      if (f.kind === 'video') {
        b.innerHTML = '<i class="bi bi-camera-video"></i>';
      } else {
        var im = document.createElement('img');
        im.src = DIR + encodeURIComponent(f.file);
        im.alt = f.name;
        b.appendChild(im);
      }
      b.addEventListener('click', function () {
        wrap.querySelectorAll('button').forEach(function (x) { x.classList.remove('active'); });
        b.classList.add('active');
        showMedia(f);
        showDesc(f);
      });
      wrap.appendChild(b);
    });
  }

  modal.addEventListener('show.bs.modal', function (ev) {
    var d = JSON.parse(ev.relatedTarget.dataset.report);

    $('rm-code').textContent     = d.code;
    $('rm-type').textContent     = d.type;
    $('rm-location').textContent = d.location;
    $('rm-filed').textContent    = d.filed;

    $('rm-item').textContent = d.item;
    $('rm-item-wrap').hidden = !d.item;

    var st = $('rm-status');
    st.textContent = d.status;
    st.className = 'rm-pill rm-pill-' + d.badge;

    $('rm-count').textContent = d.count + ' reports of this issue';
    $('rm-count-wrap').hidden = d.count < 2;

    $('rm-desc').innerHTML = '';
    d.descriptions.forEach(function (t) {
      var p = document.createElement('div');
      p.textContent = t;
      $('rm-desc').appendChild(p);
    });
    $('rm-desc-wrap').hidden = d.descriptions.length === 0;

    var by = $('rm-by');                                   // admin only
    if (by) {
      by.textContent = (d.reporters || []).join(', ');
      $('rm-by-wrap').hidden = !(d.reporters && d.reporters.length);
    }
    $('rm-assigned').textContent = d.assigned;
    $('rm-assigned-wrap').hidden = !d.assigned;

    currentD = d;
    var cf = $('rm-confirm');
    if (cf) cf.hidden = true;
    renderWorkflow(d);

    var manage = $('rm-manage');                           // admin / maintenance staff only
    if (manage) {
      manage.hidden = !d.canUpdate;
      $('rm-code-input').value = d.code;
      var as = $('rm-assign-select');
      if (as) {
        // A staff member who already holds the maximum number of unresolved jobs cannot be picked,
        // unless this report is already one of theirs.
        var max = parseInt(as.dataset.max, 10);
        Array.prototype.forEach.call(as.options, function (o) {
          if (!o.value) return;
          var full = parseInt(o.dataset.jobs, 10) >= max && Number(o.value) !== d.assignedId;
          var wrongDept = o.dataset.dept !== d.dept;               // ICTC handles technology, GSO the rest
          o.hidden = wrongDept && Number(o.value) !== d.assignedId;
          o.disabled = o.dataset.active !== '1' || full || wrongDept;
        });
        as.value = d.assignedId ? String(d.assignedId) : '';
        renderPicker();
        if ($('rm-dept')) $('rm-dept').textContent = '(' + d.dept + ' staff only)';
      }
      refreshSave();
    }

    // Proof of work (photos/videos of the finished job)
    var pv = $('rm-proof-view'), pl = $('rm-proof-links');
    pl.innerHTML = '';
    (d.proof || []).forEach(function (f, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'rm-proof-item';
      b.title = f.name + ' (click to enlarge)';
      if (f.kind === 'video') {
        b.innerHTML = '<i class="bi bi-play-circle-fill"></i><span class="tag">video</span>';
      } else {
        var im = document.createElement('img');
        im.src = DIR + encodeURIComponent(f.file);
        im.alt = f.name;
        b.appendChild(im);
      }
      b.addEventListener('click', function () { openLightbox(d.proof, i); });   // opens bigger; the main photo above stays as it is
      pl.appendChild(b);
    });
    pv.hidden = !(d.proof && d.proof.length);
    $('rm-remarks-text').textContent = d.remarks || '';
    $('rm-remarks-view').hidden = !d.remarks;

    currentFiles = d.files || [];
    showMedia(d.files[0]);
    fillThumbs(d.files);
    showDesc(d.files[0]);
  });

  // Stop any playing video when the popup closes
  modal.addEventListener('hidden.bs.modal', function () { $('rm-media').innerHTML = ''; });


  // ----- Confirmation + task workflow (admin / maintenance staff) -----
  var currentD = null, confirmFn = null;

  function ask(message, fn, yes) {
    window.fxConfirm({ text: message, yes: yes }).then(function (ok) { if (ok) fn(); });
  }

  function sendAction(action) {
    $('rm-act-code').value = currentD.code;
    $('rm-act-action').value = action;
    $('rm-action-form').submit();
  }

  // "Mark as resolved" opens one popup that asks for remarks + a photo/video, then confirms.
  function resolveDialog() {
    var code = currentD.code;
    var html =
      '<p class="small text-body-secondary mb-2">The admin has to confirm it before it is closed.</p>' +
      '<textarea id="sw-remarks" class="form-control mb-2" rows="3" maxlength="1000" placeholder="Remarks: what was done to fix the problem?"></textarea>' +
      '<div class="text-start small fw-semibold mb-1">Photo or video of the finished work</div>' +
      '<input type="file" id="sw-proof" class="form-control" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime">' +
      '<div class="text-start form-text">Images or videos only, up to ' + (FX.uploadMaxMb || 50) + 'MB each.</div>';
    window.fxConfirm({
      title: 'Mark ' + code + ' as resolved?',
      html: html,
      yes: 'Yes, mark as resolved',
      preConfirm: function () {
        var rem = document.getElementById('sw-remarks').value.trim();
        var fs  = document.getElementById('sw-proof').files, msg = '';
        if (!rem) msg = 'Please write your remarks about the work done.';
        else if (!fs.length) msg = 'Please add a photo or video of the finished work.';
        for (var i = 0; i < fs.length && !msg; i++) {
          if (!/^(image|video)\//.test(fs[i].type)) msg = '"' + fs[i].name + '" is not an image or video.';
          else if (fs[i].size > (FX.uploadMaxMb || 50) * 1024 * 1024) msg = '"' + fs[i].name + '" is larger than ' + (FX.uploadMaxMb || 50) + 'MB.';
        }
        if (msg) { Swal.showValidationMessage(msg); return false; }
        $('rm-remarks').value = rem;
        $('rm-proof').files = fs;                       // hand the chosen files to the real form
        return true;
      }
    }).then(function (ok) { if (ok) sendAction('request_resolve'); });
  }

  function wfButton(label, cls, message, action, precheck, custom) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'btn btn-sm ' + cls;
    b.textContent = label;
    b.addEventListener('click', function () {
      if (custom) { custom(); return; }
      if (precheck && !precheck()) return;
      ask(message, function () { sendAction(action); });
    });
    $('rm-wf-buttons').appendChild(b);
  }

  function renderWorkflow(d) {
    var box = $('rm-workflow');
    if (!box) return;
    var text = '';
    $('rm-wf-buttons').innerHTML = '';
    $('rm-proof-wrap').hidden = true;

    if (d.viewer === 'staff') {
      if (d.mine && d.status !== 'Resolved') {
        if (d.resolvePending) {
          text = 'You marked this task as resolved. Waiting for the admin to confirm.';
        } else {
          text = d.sentBack
            ? 'The admin sent this task back. Please check it, then mark it as resolved again.'
            : 'Finished the work? Mark it as resolved and the admin will confirm it.';
          $('rm-proof').value = '';
          $('rm-remarks').value = '';
          wfButton('Mark as resolved', 'btn-success', '', 'request_resolve', null, resolveDialog);
        }
      } else if (d.canTake) {
        text = 'This task is open. You can ask to take it, and the admin will confirm.';
        wfButton('Take this task', 'btn-primary', 'Ask to take ' + d.code + '? It only becomes yours after the admin approves it.', 'take');
      } else if (d.atLimit) {
        text = 'You already have ' + d.maxJobs + ' unresolved jobs. Resolve one of them before taking another task.';
      } else if (d.requestedByMe) {
        text = 'You asked to take this task. Waiting for the admin to approve.';
        wfButton('Cancel request', 'btn-outline-secondary', 'Cancel your request for ' + d.code + '?', 'cancel_request');
      } else if (d.hasRequest && !d.assigned) {
        text = 'Another staff member already asked to take this task.';
      }
    } else if (d.viewer === 'admin') {
      if (d.resolvePending) {
        text = d.resolveBy + ' marked this task as resolved. Please check the work, then confirm.';
        wfButton('Confirm resolved', 'btn-success', 'Confirm that ' + d.code + ' is resolved? It will be closed.', 'confirm_resolved');
        wfButton('Send back', 'btn-outline-danger', 'Send ' + d.code + ' back to ' + d.resolveBy + '? It stays In Progress.', 'reject_resolved');
      } else if (d.hasRequest) {
        text = d.requestName + ' asked to take this task.';
        wfButton('Approve', 'btn-success', 'Approve ' + d.requestName + ' for ' + d.code + '? The task will be assigned to them and set to In Progress.', 'approve_request');
        wfButton('Reject', 'btn-outline-danger', 'Reject the request from ' + d.requestName + ' for ' + d.code + '?', 'reject_request');
      }
    }
    box.hidden = text === '';
    $('rm-wf-text').textContent = text;
  }

  // One button: it moves the report to the next status (Under Review > In Progress > Resolved).
  // When a different staff member is picked, the button becomes "Save assignment" instead.
    var saveBtn = $('rm-save');

  function assignChanged() {
    var sel = $('rm-assign-select');
    return !!(sel && currentD && sel.value !== String(currentD.assignedId || ''));
  }
  function refreshSave() {
    if (!saveBtn || !currentD) return;
    var sel = $('rm-assign-select');
    var note = $('rm-wait-note');
    var text = '';
    var changed = assignChanged();

    if (changed && sel.value !== '') {                       // picked a staff member
      saveBtn.hidden = false;
      saveBtn.textContent = currentD.status === 'Under Review' ? 'Assign & start work' : 'Save assignment';
      $('rm-status-input').value = currentD.status;
    } else if (changed) {                                    // chose "Unassigned"
      saveBtn.hidden = false;
      saveBtn.textContent = 'Remove assignment';
      $('rm-status-input').value = 'Under Review';           // no one assigned, so it goes back to review
    } else {
      saveBtn.hidden = true;                                 // starting work needs a staff member, resolving needs the staff's submission
      if (currentD.status === 'Under Review') {
        var eligible = 0;
        if (sel) Array.prototype.forEach.call(sel.options, function (o) { if (o.value && !o.disabled) eligible++; });
        text = eligible
          ? 'Choose a maintenance staff member above. The task moves to In Progress once it is assigned.'
          : 'No available ' + currentD.dept + ' staff right now. Add or enable one under Maintenance Staff, or wait until someone has room for another job.';
      } else if (currentD.status === 'In Progress') {
        text = currentD.resolvePending
          ? 'The maintenance staff submitted the work. Use "Confirm resolved" above to review it.'
          : 'Waiting for the maintenance staff to submit the finished work. You can confirm it once they do.';
      }
    }
    if (note) { note.textContent = text; note.hidden = text === ''; }
  }
  if ($('rm-assign-select')) $('rm-assign-select').addEventListener('change', refreshSave);

  // ----- Staff picker with profile pictures (the native <select> cannot show pictures) -----
  function pickAvatar(o) {
    var url = o && o.dataset.avatar;
    if (url) {
      var img = document.createElement('img');
      img.src = url; img.alt = '';
      img.className = 'rm-pick-av';
      return img;
    }
    var s = document.createElement('span');
    s.className = 'rm-pick-av rm-pick-ini';
    if (o && o.value) s.textContent = o.dataset.initials || '';
    else s.innerHTML = '<i class="bi bi-person-dash"></i>';
    return s;
  }
  function pickLabel(o) {
    var box = document.createElement('span');
    box.className = 'rm-pick-text';
    var name = document.createElement('span');
    name.className = 'rm-pick-name';
    name.textContent = o.value ? (o.dataset.name || o.textContent.trim()) : 'Unassigned';
    box.appendChild(name);
    if (o.value) {
      var max = parseInt($('rm-assign-select').dataset.max, 10);
      var jobs = parseInt(o.dataset.jobs, 10) || 0;
      var sub = document.createElement('span');
      sub.className = 'rm-pick-sub';
      sub.textContent = jobs + '/' + max + ' jobs' + (jobs >= max ? ', full' : '') + (o.dataset.active === '1' ? '' : ', disabled');
      box.appendChild(sub);
    }
    return box;
  }
  function closePicker() {
    var list = $('rm-pick-list'), btn = $('rm-pick-btn');
    if (list) list.hidden = true;
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }
  function renderPicker() {
    var sel = $('rm-assign-select'), pk = $('rm-assign-picker'), btn = $('rm-pick-btn'), list = $('rm-pick-list');
    if (!sel || !pk || !btn || !list) return;
    sel.classList.add('d-none');                              // the picker replaces the plain select
    pk.hidden = false;
    closePicker();

    var cur = sel.options[sel.selectedIndex];
    btn.innerHTML = '';
    btn.appendChild(pickAvatar(cur));
    btn.appendChild(pickLabel(cur));

    list.innerHTML = '';
    Array.prototype.forEach.call(sel.options, function (o) {
      if (o.hidden) return;                                    // another department's staff
      var row = document.createElement('button');
      row.type = 'button';
      row.setAttribute('role', 'option');
      row.className = 'rm-pick-item' + (o.value === sel.value ? ' is-selected' : '') + (o.disabled ? ' is-disabled' : '');
      row.disabled = !!o.disabled;
      row.appendChild(pickAvatar(o));
      row.appendChild(pickLabel(o));
      row.addEventListener('click', function () {
        sel.value = o.value;
        sel.dispatchEvent(new Event('change'));
        renderPicker();
      });
      list.appendChild(row);
    });
  }
  if ($('rm-pick-btn')) {
    $('rm-pick-btn').addEventListener('click', function () {
      var list = $('rm-pick-list');
      list.hidden = !list.hidden;
      this.setAttribute('aria-expanded', list.hidden ? 'false' : 'true');
    });
  }

  if (saveBtn) {
    saveBtn.addEventListener('click', function () {
      var form = $('rm-manage');
      var sel = $('rm-assign-select');
      var msg, yes;
      if (assignChanged()) {
        msg = sel.value === ''
          ? 'Remove the current assignment from ' + currentD.code + '?'
          : 'Assign ' + currentD.code + ' to ' + sel.options[sel.selectedIndex].text.trim() + '? The task goes to them right away and is set to In Progress.';
        yes = sel.value === '' ? 'Yes, remove it' : 'Yes, assign it';
      } else {
        msg = 'Save the change to ' + currentD.code + '?';
        yes = 'Yes, save it';
      }
      ask(msg, function () { form.submit(); }, yes);
    });
  }

  // Keyboard access: Enter / Space opens the focused row
  document.addEventListener('keydown', function (e) {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.classList && e.target.classList.contains('report-row')) {
      e.preventDefault();
      e.target.click();
    }
  });
})();

// Limit each .report-scroll list to data-visible rows; the rest scrolls.
(function () {
  function fit() {
    document.querySelectorAll('.report-scroll[data-visible]').forEach(function (box) {
      var n = parseInt(box.dataset.visible, 10) || 4;
      var rows = Array.prototype.filter.call(box.querySelectorAll('.report-row'), function (r) { return r.offsetParent !== null; });
      if (box.offsetParent === null) return;               // hidden tab, measured when shown
      if (rows.length <= n) { box.style.maxHeight = 'none'; return; }
      var h = 0;
      for (var i = 0; i < n; i++) h += rows[i].offsetHeight;
      box.style.maxHeight = h + 'px';
    });
  }
  window.fitReportLists = fit;
  window.addEventListener('load', fit);
  window.addEventListener('resize', fit);
  document.addEventListener('shown.bs.tab', fit);          // re-measure when a tab opens
})();