/* Facilities > Concern types & items: fills the Add / Edit popup.
   Buttons carry: data-kind (type|item), data-id (0 = new), data-parent, data-name, data-department, data-dept-locked. */
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('concernModal');
  if (!modalEl) return;
  var $ = function (id) { return document.getElementById(id); };

  modalEl.addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    if (!b) return;
    var kind = b.dataset.kind, id = parseInt(b.dataset.id || '0', 10), editing = id > 0;
    $('cn-kind').value = kind;
    $('cn-id').value = id;
    $('cn-parent').value = b.dataset.parent || 0;
    $('concernModalTitle').textContent = (editing ? 'Edit ' : 'Add ') + (kind === 'type' ? 'concern type' : 'item');

    var many = kind === 'item' && !editing;           // adding items: one per line
    var one = $('cn-name'), list = $('cn-names');
    one.hidden = many; one.disabled = many;
    list.hidden = !many; list.disabled = !many;
    one.maxLength = kind === 'type' ? 40 : 50;
    (many ? list : one).value = editing ? (b.dataset.name || '') : '';
    $('cn-name-label').textContent = many ? 'Item names (one per line)' : (kind === 'type' ? 'Concern type name' : 'Item name');
    $('cn-name-help').textContent = kind === 'type' ? 'For example: Pest Control, Signage' : (many ? 'You can add one item or paste a whole list.' : 'For example: Projector');

    $('cn-dept-box').hidden = kind !== 'type';
    $('cn-department').value = b.dataset.department || 'GSO';
    var locked = b.dataset.deptLocked === '1';
    $('cn-department').disabled = kind !== 'type' || locked;
    $('cn-dept-help').textContent = locked
      ? 'This type already has reports, so who handles it can no longer be changed.'
      : "Reports of this type go to this department's administrator and staff.";
  });

  modalEl.addEventListener('shown.bs.modal', function () {
    ($('cn-names').hidden ? $('cn-name') : $('cn-names')).focus();
  });
});

/* Room picker (used by the "Rooms" popup of a type and by the Add / Edit item popup).
   Data: window.FX_SCOPE = { tree, types, items }.  initRoomPicker('rm') uses the ids rm-all, rm-sel, rm-note, rm-box, rm-search, rm-count, rm-tree. */
function initRoomPicker(p) {
  var $ = function (id) { return document.getElementById(p + '-' + id); };
  var treeEl = $('tree');
  if (!treeEl || !window.FX_SCOPE) return null;
  var tree = window.FX_SCOPE.tree;

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }
  function boxes(scope) { return Array.prototype.slice.call(scope.querySelectorAll('input.rm-room')); }
  // hide / show with style.display (the Bootstrap "d-block" class would beat the hidden attribute)
  function setOff(node, off) { node.style.display = off ? 'none' : ''; }
  function isOff(node) { return node.style.display === 'none'; }

  // a group checkbox shows ticked / half-ticked / empty from the rooms below it
  function syncGroup(group) {
    var all = boxes(group), on = all.filter(function (b) { return b.checked; }).length;
    var g = group.querySelector('input.rm-group');
    if (!g) return;
    g.checked = all.length > 0 && on === all.length;
    g.indeterminate = on > 0 && on < all.length;
  }
  function syncAll() {
    treeEl.querySelectorAll('[data-group]').forEach(syncGroup);
    var n = boxes(treeEl).filter(function (b) { return b.checked; }).length;
    $('count').textContent = n + (n === 1 ? ' room chosen' : ' rooms chosen');
  }

  tree.forEach(function (b) {
    var bd = el('details', 'mb-1'); bd.dataset.group = '1';
    var bs = el('summary', 'fw-semibold py-1');
    var bg = el('input', 'form-check-input rm-group me-2'); bg.type = 'checkbox';
    bg.addEventListener('click', function (e) { e.stopPropagation(); });
    bg.addEventListener('change', function () { boxes(bd).forEach(function (x) { if (!isOff(x.closest('.rm-row'))) x.checked = bg.checked; }); syncAll(); });
    bs.appendChild(bg); bs.appendChild(document.createTextNode(b.name));
    bd.appendChild(bs);
    b.floors.forEach(function (f) {
      var fd = el('div', 'ms-4 mb-1'); fd.dataset.group = '1'; fd.dataset.floor = '1';
      var fh = el('label', 'fw-semibold small d-block');
      var fg = el('input', 'form-check-input rm-group me-2'); fg.type = 'checkbox';
      fg.addEventListener('change', function () { boxes(fd).forEach(function (x) { if (!isOff(x.closest('.rm-row'))) x.checked = fg.checked; }); syncAll(); });
      fh.appendChild(fg); fh.appendChild(document.createTextNode(f.name));
      fd.appendChild(fh);
      var list = el('div', 'ms-4');
      f.rooms.forEach(function (r) {
        var row = el('label', 'form-check small mb-0 rm-row');
        row.dataset.name = (b.name + ' ' + f.name + ' ' + r.name).toLowerCase();
        var cb = el('input', 'form-check-input rm-room'); cb.type = 'checkbox'; cb.name = 'rooms[]'; cb.value = r.id;
        cb.addEventListener('change', syncAll);
        row.appendChild(cb);
        row.appendChild(document.createTextNode(' ' + r.name + (r.on ? '' : ' (disabled)')));
        list.appendChild(row);
      });
      fd.appendChild(list);
      bd.appendChild(fd);
    });
    treeEl.appendChild(bd);
  });

  function setMode() {
    var sel = $('sel').checked;
    $('box').style.opacity = sel ? '' : '.45';
    treeEl.querySelectorAll('input').forEach(function (i) { i.disabled = !sel; });   // unticked/disabled boxes are not sent
    $('search').disabled = !sel;
  }
  $('all').addEventListener('change', setMode);
  $('sel').addEventListener('change', setMode);

  // search: hide rooms that do not match (and the floors / buildings left empty), open the buildings that have a match
  function filter(q) {
    treeEl.querySelectorAll('.rm-row').forEach(function (r) { setOff(r, !!q && r.dataset.name.indexOf(q) === -1); });
    treeEl.querySelectorAll('[data-floor]').forEach(function (fd) {
      setOff(fd, !!q && !Array.prototype.some.call(fd.querySelectorAll('.rm-row'), function (r) { return !isOff(r); }));
    });
    treeEl.querySelectorAll('details').forEach(function (d) {
      var any = !q || Array.prototype.some.call(d.querySelectorAll('.rm-row'), function (r) { return !isOff(r); });
      setOff(d, !any); if (q && any) d.open = true;
    });
  }
  $('search').addEventListener('input', function () { filter(this.value.trim().toLowerCase()); });
  $('search').addEventListener('search', function () { filter(this.value.trim().toLowerCase()); });   // the little x of a search box

  return {
    // scope: 'all' | 'selected', ids: chosen room ids
    set: function (scope, ids) {
      $('search').value = '';
      filter('');
      treeEl.querySelectorAll('details').forEach(function (d) { d.open = false; });
      var chosen = {}; (ids || []).forEach(function (id) { chosen[id] = true; });
      boxes(treeEl).forEach(function (cb) { cb.checked = !!chosen[cb.value]; });
      $('all').checked = scope !== 'selected'; $('sel').checked = scope === 'selected';
      setMode(); syncAll();
    },
    note: function (text) { $('note').textContent = text; }
  };
}

/* "Rooms" popup of a concern type */
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('roomsModal');
  if (!modalEl || !window.FX_SCOPE) return;
  var picker = initRoomPicker('rm');
  var types = window.FX_SCOPE.types;
  var BUILTIN = ['Air Conditioning', 'Electrical', 'Furniture', 'Fire Safety', 'Cleaning', 'Device / Network', 'Leaking Pipe', 'Broken Window', 'Structure', 'Elevator'];

  modalEl.addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget; if (!b) return;
    var t = types[b.dataset.type]; if (!t) return;
    document.getElementById('rm-type').value = b.dataset.type;
    document.getElementById('roomsModalTitle').textContent = 'Rooms for \u201c' + t.name + '\u201d';
    picker.note(BUILTIN.indexOf(t.name) !== -1
      ? 'This is a standard type, so ticking rooms can only hide it from the other rooms. It is still never offered where its usual rules say no.'
      : 'Ticked rooms get this type, including comfort rooms, stairs and hallways. Other rooms do not.');
    picker.set(t.scope, t.rooms);
  });
});

/* Rooms part of the Add / Edit item popup */
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('concernModal');
  if (!modalEl || !window.FX_SCOPE || !document.getElementById('ip-tree')) return;
  var picker = initRoomPicker('ip');
  var items = window.FX_SCOPE.items || {};
  modalEl.addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget; if (!b) return;
    var isItem = b.dataset.kind === 'item';
    document.getElementById('cn-item-rooms').hidden = !isItem;
    if (!isItem) return;
    var it = items[b.dataset.id] || { scope: 'all', rooms: [] };
    picker.note(b.dataset.builtin === '1'
      ? 'This is a standard item, so ticking rooms can only hide it from the other rooms. It is still never offered where its usual rules say no.'
      : 'The item is offered only in the ticked rooms (where its concern type is offered).');
    picker.set(it.scope, it.rooms);
  });
});