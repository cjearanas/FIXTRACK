/* Facilities: fills the Add / Edit popup for a building, floor or room.
   Buttons carry: data-kind, data-id (0 = new), data-parent, data-name, data-photo (url, buildings only). */
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('facilityModal');
  if (!modalEl) return;
  var $ = function (id) { return document.getElementById(id); };
  var LABEL = { building: 'building', facility: 'facility', floor: 'floor', room: 'room' };
  var MAX   = { building: 60, facility: 60, floor: 40, room: 120 };
  var HELP  = {
    building: 'For example: Library Building',
    facility: 'For example: Canteen, Covered Court, Gymnasium, Parking Area',
    floor: 'For example: Ground Floor, 2nd Floor, Basement',
    room: 'For example: Room 101 (Library)'
  };

  modalEl.addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    if (!b) return;
    var kind = b.dataset.kind, id = parseInt(b.dataset.id || '0', 10), editing = id > 0;
    $('fac-kind').value = kind;
    $('fac-id').value = id;
    $('fac-parent').value = b.dataset.parent || 0;
    $('facilityModalTitle').textContent = (editing ? 'Edit ' : 'Add ') + LABEL[kind];

    // adding rooms: several at once, one per line; everything else is a single name
    var many = kind === 'room' && !editing;
    var one = $('fac-name'), list = $('fac-names');
    one.hidden = many; one.disabled = many;
    list.hidden = !many; list.disabled = !many;
    one.maxLength = MAX[kind];
    var field = many ? list : one;
    field.value = editing ? (b.dataset.name || '') : '';
    $('fac-name-label').textContent = many ? 'Room names (one per line)' : (LABEL[kind].charAt(0).toUpperCase() + LABEL[kind].slice(1) + ' name');
    $('fac-name-help').textContent = many ? 'You can add one room or paste a whole list.' : HELP[kind];

    var isFacRoom = kind === 'room' && b.dataset.fac === '1';
    if (kind === 'room') {
      $('facilityModalTitle').textContent = (editing ? 'Edit ' : 'Add ') + (isFacRoom ? 'area' : 'room');
      $('fac-name-label').textContent = isFacRoom ? (many ? 'Area names (one per line)' : 'Area name') : $('fac-name-label').textContent;
      if (isFacRoom) $('fac-name-help').textContent = many ? 'You can add one area or paste a whole list.' : 'For example: Court 1, Bleachers';
    }
    $('fac-room-hint').hidden = kind !== 'room' || isFacRoom;
    $('fac-rename-hint').hidden = !editing;

    $('fac-areas-box').hidden = kind !== 'facility';
    $('fac-areas').disabled = kind !== 'facility';
    $('fac-areas').value = '';
    var showPhoto = kind === 'building' || kind === 'facility';
    $('fac-photo-box').hidden = !showPhoto;
    $('fac-photo').value = '';
    $('fac-remove-photo').checked = false;
    var url = showPhoto && editing ? (b.dataset.photo || '') : '';
    $('fac-photo-current').hidden = !url;
    $('fac-photo-current').src = url;
    $('fac-photo-remove-box').hidden = !url;
  });

  modalEl.addEventListener('shown.bs.modal', function () {
    var f = $('fac-names').hidden ? $('fac-name') : $('fac-names');
    f.focus();
  });

  // check the picture before it is sent
  $('fac-photo').addEventListener('change', function () {
    var f = this.files[0];
    if (!f) return;
    var ok = /^image\/(jpeg|png|webp|gif)$/.test(f.type);
    if (!ok || f.size > 5 * 1024 * 1024) {
      this.value = '';
      if (window.Swal) Swal.fire({ icon: 'warning', title: 'Picture not accepted', text: ok ? 'The picture is larger than 5MB.' : 'Only JPG, PNG, WebP or GIF pictures are allowed.' });
    }
  });
});


/* Disable needs a note: asks for the reason, then sends the form with it. */
document.addEventListener('submit', function (e) {
  var f = e.target;
  if (!f || !f.hasAttribute || !f.hasAttribute('data-note-prompt')) return;
  e.preventDefault();
  var send = function (note) {
    var h = document.createElement('input');
    h.type = 'hidden'; h.name = 'note'; h.value = note;
    f.appendChild(h);
    f.submit();
  };
  if (!window.Swal) { var n = window.prompt(f.getAttribute('data-note-prompt') + '\n\nWrite a note:'); if (n && n.trim()) send(n.trim()); return; }
  Swal.fire({
    title: 'Disable this?',
    text: f.getAttribute('data-note-prompt'),
    input: 'textarea',
    inputLabel: 'Note (required): why are you disabling it?',
    inputPlaceholder: 'For example: under repair until December',
    inputAttributes: { maxlength: 200 },
    showCancelButton: true,
    confirmButtonText: 'Disable',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#c2650a',
    preConfirm: function (v) {
      if (!v || !v.trim()) { Swal.showValidationMessage('Please write a note.'); return false; }
      return v.trim();
    }
  }).then(function (r) { if (r.isConfirmed) send(r.value); });
}, true);

/* Click a disabled building / floor / room to see when, by whom and why it was disabled. */
document.addEventListener('click', function (e) {
  var row = e.target.closest && e.target.closest('.fx-dis-row');
  if (!row || e.target.closest('a, button, form, input')) return;
  var d; try { d = JSON.parse(row.getAttribute('data-dis') || 'null'); } catch (x) { d = null; }
  var m = document.getElementById('disModal');
  if (!d || !m || !window.bootstrap) return;
  var set = function (id, v) { document.getElementById(id).textContent = v; };
  var kinds = { building: 'Building', floor: 'Floor', room: 'Room' };
  set('disModalTitle', (kinds[d.kind] || 'Item') + ' disabled');
  set('disWhat', kinds[d.kind] || '');
  set('disName', d.name || '');
  set('disWhere', d.where || '');
  document.getElementById('disWhere').hidden = document.getElementById('disWhereT').hidden = !d.where;
  set('disAt', d.at || 'Not recorded (disabled before the log existed)');
  set('disBy', d.by || 'Not recorded');
  set('disNote', d.note || 'No note was written.');
  set('disReports', d.reports ? d.reports + (d.reports === 1 ? ' report is kept' : ' reports are kept') : 'None');
  bootstrap.Modal.getOrCreateInstance(m).show();
});


/* Click an active building to see its details and latest changes. */
document.addEventListener('click', function (e) {
  var row = e.target.closest && e.target.closest('.fx-act-row');
  if (!row || e.target.closest('a, button, form, input')) return;
  var d; try { d = JSON.parse(row.getAttribute('data-act') || 'null'); } catch (x) { d = null; }
  var m = document.getElementById('actModal');
  if (!d || !m || !window.bootstrap) return;
  var set = function (id, v) { document.getElementById(id).textContent = v; };
  set('actModalTitle', d.name);
  set('actName', d.name);
  set('actFloors', d.floors);
  set('actRooms', d.rooms);
  document.getElementById('actFloors').hidden = document.getElementById('actFloorsT').hidden = !!d.fac;
  set('actRoomsT', d.fac ? 'Areas' : 'Rooms');
  set('actOpenText', d.fac ? 'Open areas' : 'Open floors & rooms');
  set('actReports', d.reports ? d.reports + (d.reports === 1 ? ' report' : ' reports') + ' so far' : 'None yet');
  var ul = document.getElementById('actChanges');
  ul.innerHTML = '';
  (d.changes || []).forEach(function (c) {
    var li = document.createElement('li');
    li.className = 'mb-2';
    var t = document.createElement('div'); t.className = 'text-body-secondary'; t.textContent = c.when + ' - ' + c.who;
    var w = document.createElement('div'); w.textContent = c.what;
    li.appendChild(t); li.appendChild(w); ul.appendChild(li);
  });
  if (!(d.changes || []).length) { var n = document.createElement('li'); n.className = 'text-body-secondary'; n.textContent = 'No changes recorded yet.'; ul.appendChild(n); }
  document.getElementById('actOpen').href = d.url;
  bootstrap.Modal.getOrCreateInstance(m).show();
});