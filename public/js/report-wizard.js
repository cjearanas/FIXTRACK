/* Report an Issue wizard. Data comes from window.FX_REPORT (set by the page). */
(function () {
  const D = window.FX_REPORT;
  const campus = D.campus;
  const items  = D.items;
  const roomTypes = D.roomTypes;
  const itemOverrides = D.itemOverrides;
  const itemsFor = (k, t) => (itemOverrides[k] && itemOverrides[k][t]) || items[t] || [];   // k = building|floor|room
  const old    = D.old;

  const $ = id => document.getElementById(id);
  const building = $('building'), floor = $('floor'), room = $('room'), type = $('type'), item = $('item');
  const floorsOf = b => Object.keys(campus[b] || {});
  const roomsOf  = (b, f) => (campus[b] && campus[b][f]) || [];

  function fill(select, values, placeholder, selected) {
    select.innerHTML = '';
    select.add(new Option(placeholder, '', true, true));
    select.options[0].disabled = true;
    values.forEach(v => select.add(new Option(v, v, false, v === selected)));
    select.disabled = values.length === 0;
  }

  // "Other" concern type, or the "Other" item of a type: the person types the specific item
  const itemOther = $('item_other');
  function syncOther(isInitial) {
    const typeOther = type.value === 'Other';
    if (typeOther) { item.value = 'Other'; }
    $('itemLabel').hidden = typeOther;
    item.hidden = typeOther;
    item.parentElement.hidden = typeOther;
    const need = item.value === 'Other';
    $('itemOtherLabel').hidden = !need;
    $('itemOtherBox').hidden = !need;
    itemOther.required = need;
    // technology gets a technology example, every other type keeps the general one
    itemOther.placeholder = 'Type what you want to report (e.g. ' + (type.value === 'Device / Network' ? 'Projector' : 'Water dispenser') + ')';
    if (!need) itemOther.value = '';
  }
  function fillItems(sel) {
    fill(item, itemsFor(building.value + '|' + floor.value + '|' + room.value, type.value), 'Select an item', sel || '');
    syncOther();
  }

  // ---------- Wizard ----------
  let step = 1;
  const steps = document.querySelectorAll('.wiz-step');
  const tabs  = document.querySelectorAll('.wiz-tab');
  const prevBtn = $('prevBtn'), nextBtn = $('nextBtn'), submitBtn = $('submitBtn'), wizError = $('wizError');

  function valid(n) {
    if (n === 1) return !!building.value && !!campus[building.value];
    if (n === 2) return !!floor.value && !!room.value;
    return true;
  }
  function maxReachable() { return !valid(1) ? 1 : (!valid(2) ? 2 : 3); }

  function show(n) {
    step = n;
    wizError.textContent = '';
    steps.forEach(s => s.classList.toggle('active', Number(s.dataset.step) === n));
    tabs.forEach(t => {
      const k = Number(t.dataset.go);
      t.classList.toggle('active', k === n);
      t.classList.toggle('done', k < n);
      t.disabled = k > maxReachable();
    });
    prevBtn.disabled = n === 1;
    nextBtn.hidden = n === 3;
    submitBtn.hidden = n !== 3;
    if (n === 2) { $('chipBuilding').textContent = building.value; drawFloors(); }
    if (n === 3) {
      $('chipPlace').textContent = floorsOf(building.value).length === 1 ? building.value + ' · ' + room.value : building.value + ' · ' + floor.value + ' · ' + room.value;
      var placeKey = building.value + '|' + floor.value + '|' + room.value;
      if (!type.options.length || type.dataset.room !== placeKey) {
        type.dataset.room = placeKey;
        fill(type, (roomTypes[building.value + '|' + floor.value + '|' + room.value] || []), 'Select a concern type', old.room === room.value ? old.type : '');
        fillItems(old.room === room.value ? (old.type === 'Other' ? 'Other' : (old.item || '').replace(/^Other: .*/, 'Other')) : '');
        if (old.room === room.value && old.item_other) itemOther.value = old.item_other;
      }
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function next() {
    if (!valid(step)) {
      wizError.textContent = step === 1 ? 'Please choose a building to continue.' : 'Please choose a floor and a room to continue.';
      return;
    }
    show(step + 1);
  }
  nextBtn.addEventListener('click', next);
  prevBtn.addEventListener('click', () => show(step - 1));
  tabs.forEach(t => t.addEventListener('click', () => { const k = Number(t.dataset.go); if (k <= maxReachable()) show(k); }));

  // Step 1: building cards
  const cards = document.querySelectorAll('.bld-card');
  function markBuilding() { cards.forEach(c => c.classList.toggle('selected', c.dataset.building === building.value)); }
  cards.forEach(c => c.addEventListener('click', () => {
    if (building.value !== c.dataset.building) { building.value = c.dataset.building; floor.value = ''; room.value = ''; }
    markBuilding();                                        // only highlights it: one building at a time
    wizError.textContent = '';
    tabs.forEach(t => { t.disabled = Number(t.dataset.go) > maxReachable(); });
  }));                                                     // the Next button moves on to the floors

  // Step 2: floor + room buttons
  function choice(label, selected, onClick) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'choice' + (selected ? ' selected' : '');
    b.textContent = label;
    b.addEventListener('click', onClick);
    return b;
  }
  function drawFloors() {
    const box = $('floorChoices');
    box.innerHTML = '';
    // a facility (court, canteen...) has just one floor: pick it for the person and only ask for the area
    const only = floorsOf(building.value).length === 1 ? floorsOf(building.value)[0] : '';
    if (only && floor.value !== only) { floor.value = only; room.value = ''; }
    $('floorChoices').previousElementSibling && ($('floorChoices').previousElementSibling.hidden = !!only);
    box.hidden = !!only;
    floorsOf(building.value).forEach(f => box.appendChild(choice(f, f === floor.value, () => {
      if (floor.value !== f) { floor.value = f; room.value = ''; }
      wizError.textContent = '';
      drawFloors();
    })));
    drawRooms();
  }
  function drawRooms() {
    const box = $('roomChoices');
    box.innerHTML = '';
    $('roomWrap').hidden = !floor.value;
    if (!floor.value) return;
    roomsOf(building.value, floor.value).forEach(r => box.appendChild(choice(r, r === room.value, () => {
      room.value = r;
      wizError.textContent = '';
      drawRooms();
      tabs.forEach(t => { t.disabled = Number(t.dataset.go) > maxReachable(); });
    })));
  }

  // Step 3: concern type depends on the room, item on the concern type
  type.addEventListener('change', () => fillItems(''));
  item.addEventListener('change', () => syncOther());

  // ---------- File upload (images / videos only, size limit set by the server) ----------
  const MAX_MB = (window.FX && window.FX.uploadMaxMb) || 50;
  const MAX = MAX_MB * 1024 * 1024;
  const dz = $('dropzone'), input = $('files'), list = $('fileList'), errBox = $('fileError');
  let selected = [];
  const form = $('reportForm');

  form.addEventListener('submit', function (e) {
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    if (step !== 3) { next(); return; }                    // Enter key on an earlier step just moves on

    let msg = '';
    if (!type.value) { msg = 'Please choose a concern type.'; type.focus(); }
    else if (!item.value) { msg = 'Please choose an item.'; item.focus(); }
    else if (item.value === 'Other' && !itemOther.value.trim()) { msg = 'Please type the specific item you are reporting.'; itemOther.focus(); }
    else if (!$('description').value.trim()) { msg = 'Please describe your concern.'; $('description').classList.add('is-invalid'); $('description').focus(); }
    if (msg) { wizError.textContent = msg; return; }
    if (selected.length === 0) {
      dz.classList.add('is-invalid');
      errBox.textContent = 'Please attach at least one photo or video of the problem.';
      dz.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    const place = room.value + ', ' + floor.value + ', ' + building.value;
    if (multi) {
      const typeTxt = type.value;
      const itemTxt = item.value === 'Other' ? itemOther.value.trim() : item.value;
      const dupe = queue.some(q => q.building === building.value && q.floor === floor.value && q.room === room.value && q.type === type.value && q.itemTxt === itemTxt);
      if (dupe) { wizError.textContent = 'This problem is already in your list.'; return; }
      window.fxConfirm({
        text: 'Are you sure you want to report ' + place + '? (' + typeTxt + ' - ' + itemTxt + ')',
        yes: 'Yes, add it to my list'
      }).then(function (ok) {
        if (!ok) return;
        queue.push({
          building: building.value, floor: floor.value, room: room.value, type: type.value, item: item.value,
          item_other: itemOther.value.trim(), itemTxt: itemTxt, description: $('description').value.trim(), files: selected.slice()
        });
        resetForNext();
        drawReceipt();
      });
      return;
    }
    if (document.body.classList.contains('fxt-on')) return;   // the tutorial is only practice: never send anything
    window.fxConfirm({
      text: 'Your report for ' + building.value + ', ' + floor.value + ', ' + room.value + ' will be sent to the maintenance team.',
      yes: 'Yes, submit it'
    }).then(function (ok) { if (ok) { form.dataset.confirmed = '1'; form.submit(); } });
  });

  $('description').addEventListener('input', function () {
    if (this.value.trim()) { this.classList.remove('is-invalid'); if (wizError.textContent === 'Please describe your concern.') wizError.textContent = ''; }
  });

  $('browseBtn').addEventListener('click', () => input.click());
  input.addEventListener('change', () => { addFiles(input.files); });

  ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('dragover'); }));
  ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.remove('dragover'); }));
  dz.addEventListener('drop', e => addFiles(e.dataTransfer.files));

  function addFiles(fileList) {
    const problems = [];
    Array.from(fileList).forEach(f => {
      if (!/^(image|video)\//.test(f.type)) { problems.push('"' + f.name + '" is not an image or video.'); return; }
      if (f.size > MAX)                     { problems.push('"' + f.name + '" is larger than ' + MAX_MB + 'MB.'); return; }
      if (!selected.some(s => s.name === f.name && s.size === f.size)) selected.push(f);
    });
    errBox.innerHTML = problems.map(p => p.replace(/</g, '&lt;')).join('<br>');
    if (selected.length) dz.classList.remove('is-invalid');
    sync();
  }

  // Keep the real <input> in sync so the files are submitted with the form
  function sync() {
    const dt = new DataTransfer();
    selected.forEach(f => dt.items.add(f));
    input.files = dt.files;
    render();
  }

  function render() {
    list.innerHTML = '';
    selected.forEach((f, i) => {
      const li = document.createElement('li');
      li.className = 'list-group-item d-flex align-items-center gap-3';

      let thumb;
      if (f.type.startsWith('image/')) {
        thumb = document.createElement('img');
        thumb.src = URL.createObjectURL(f);
        thumb.className = 'file-thumb';
      } else {
        thumb = document.createElement('i');
        thumb.className = 'bi bi-camera-video fs-3 text-secondary';
      }

      const name = document.createElement('span');
      name.className = 'flex-grow-1 text-truncate';
      name.textContent = f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB)';

      const rm = document.createElement('button');
      rm.type = 'button';
      rm.className = 'btn-close';
      rm.setAttribute('aria-label', 'Remove');
      rm.addEventListener('click', () => { selected.splice(i, 1); sync(); });

      li.append(thumb, name, rm);
      list.appendChild(li);
    });
  }


  // ---------- Multiple problems: the list ("receipt") ----------
  let multi = false;
  const queue = [];
  const toggle = $('multiToggle'), receipt = $('receipt'), layout = $('repLayout');
  const sendAll = $('sendAllBtn'), rList = $('receiptList'), rErr = $('receiptError');
  const submitHtml = submitBtn.innerHTML;
  const esc = t => String(t).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  function setMulti(on) {
    multi = on;
    layout.classList.toggle('multi', on);
    receipt.hidden = !on;
    submitBtn.innerHTML = on ? 'Add to list <i class="bi bi-plus-circle ms-1"></i>' : submitHtml;
    drawReceipt();
  }
  toggle.addEventListener('change', () => {
    if (!toggle.checked && queue.length) {
      toggle.checked = true;
      wizError.textContent = 'Remove or submit the reports in your list first.';
      return;
    }
    setMulti(toggle.checked);
  });

  function drawReceipt(errors) {
    errors = errors || {};
    rList.innerHTML = '';
    queue.forEach((q, i) => {
      const li = document.createElement('li');
      if (errors[i]) li.className = 'bad';
      li.innerHTML = '<span class="r-place">' + (i + 1) + '. ' + esc(q.room) + '</span>' +
        '<span class="r-meta d-block">' + esc(q.floor) + ' · ' + esc(q.building) + '</span>' +
        '<span class="r-meta d-block">' + esc(q.type) + ' - ' + esc(q.itemTxt) + '</span>' +
        '<span class="r-desc">' + esc(q.description) + '</span>' +
        '<span class="r-meta small"><i class="bi bi-paperclip"></i> ' + q.files.length + ' file' + (q.files.length === 1 ? '' : 's') + '</span>' +
        (errors[i] ? '<span class="r-err">' + errors[i].map(esc).join('<br>') + '</span>' : '');
      const del = document.createElement('button');
      del.type = 'button';
      del.className = 'r-del';
      del.title = 'Remove this report';
      del.innerHTML = '<i class="bi bi-x-circle-fill"></i>';
      del.addEventListener('click', () => {
        window.fxConfirm({ text: 'Remove the report for ' + q.room + ', ' + q.floor + ', ' + q.building + ' from your list?', yes: 'Yes, remove it' })
          .then(ok => { if (ok) { queue.splice(i, 1); rErr.textContent = ''; drawReceipt(); } });
      });
      li.appendChild(del);
      rList.appendChild(li);
    });
    $('receiptCount').textContent = queue.length;
    $('receiptEmpty').hidden = queue.length > 0;
    sendAll.disabled = queue.length === 0;
    sendAll.innerHTML = 'Submit ' + queue.length + ' report' + (queue.length === 1 ? '' : 's') + ' <i class="bi bi-send ms-1"></i>';
  }

  function resetForNext() {
    building.value = ''; floor.value = ''; room.value = '';
    Object.keys(old).forEach(k => { old[k] = ''; });
    type.dataset.room = '';
    type.innerHTML = ''; item.innerHTML = '';
    itemOther.value = '';
    $('description').value = '';
    selected = []; sync();
    errBox.textContent = '';
    markBuilding();
    show(1);
  }

  sendAll.addEventListener('click', () => {
    if (!queue.length || document.body.classList.contains('fxt-on')) return;   // tutorial: practice only
    const n = queue.length;
    window.fxConfirm({
      text: 'Send ' + n + ' report' + (n === 1 ? '' : 's') + ' to the maintenance team?',
      yes: 'Yes, submit ' + (n === 1 ? 'it' : 'all')
    }).then(ok => {
      if (!ok) return;
      const fd = new FormData();
      fd.append('_token', form.querySelector('input[name=_token]').value);
      queue.forEach((q, i) => {
        ['building', 'floor', 'room', 'type', 'item', 'item_other', 'description'].forEach(k => fd.append('reports[' + i + '][' + k + ']', q[k]));
        q.files.forEach(f => fd.append('reports[' + i + '][files][]', f));
      });
      sendAll.disabled = true;
      sendAll.textContent = 'Sending...';
      rErr.textContent = '';
      fetch(form.dataset.manyUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(r => r.json().catch(() => ({ ok: false, general: 'The server could not take your reports (they may be too large). Try fewer or smaller files.' })))
        .then(j => {
          if (j.ok) { queue.length = 0; window.onbeforeunload = null; window.location = j.redirect; return; }
          drawReceipt(j.errors || {});
          rErr.textContent = j.general || (j.errors ? 'Fix the reports marked in red (remove them and add them again).' : 'Something went wrong. Please try again.');
        })
        .catch(() => { drawReceipt(); rErr.textContent = 'Could not reach the server. Please try again.'; });
    });
  });

  window.addEventListener('beforeunload', e => { if (queue.length && !window.FX_NO_UNLOAD_GUARD) { e.preventDefault(); e.returnValue = ''; } });

  // ---------- Start ----------
  if (!campus[building.value]) { building.value = ''; floor.value = ''; room.value = ''; }
  else if (!roomsOf(building.value, floor.value).includes(room.value)) { room.value = ''; if (!campus[building.value][floor.value]) floor.value = ''; }
  markBuilding();
  show(D.hasErrors ? maxReachable() : 1);
})();