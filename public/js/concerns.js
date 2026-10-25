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
    $('cn-item-hint').hidden = kind !== 'item' || editing;
  });

  modalEl.addEventListener('shown.bs.modal', function () {
    ($('cn-names').hidden ? $('cn-name') : $('cn-names')).focus();
  });
});

/* "Rooms" popup: choose the rooms a concern type is offered in. Data: window.FX_SCOPE = { tree, types }. */
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('roomsModal');
  if (!modalEl || !window.FX_SCOPE) return;
  var $ = function (id) { return document.getElementById(id); };
  var tree = window.FX_SCOPE.tree, types = window.FX_SCOPE.types;
  var treeEl = $('rm-tree');

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }
  function boxes(scope) { return Array.prototype.slice.call(scope.querySelectorAll('input.rm-room')); }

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
    $('rm-count').textContent = n + (n === 1 ? ' room chosen' : ' rooms chosen');
  }

  function build() {
    treeEl.textContent = '';
    tree.forEach(function (b) {
      var bd = el('details', 'mb-1'); bd.dataset.group = '1';
      var bs = el('summary', 'fw-semibold py-1');
      var bg = el('input', 'form-check-input rm-group me-2'); bg.type = 'checkbox';
      bg.addEventListener('click', function (e) { e.stopPropagation(); });
      bg.addEventListener('change', function () { boxes(bd).forEach(function (x) { if (!x.closest('.rm-hidden')) x.checked = bg.checked; }); syncAll(); });
      bs.appendChild(bg); bs.appendChild(document.createTextNode(b.name));
      bd.appendChild(bs);
      b.floors.forEach(function (f) {
        var fd = el('div', 'ms-4 mb-1'); fd.dataset.group = '1';
        var fh = el('label', 'fw-semibold small d-block');
        var fg = el('input', 'form-check-input rm-group me-2'); fg.type = 'checkbox';
        fg.addEventListener('change', function () { boxes(fd).forEach(function (x) { if (!x.closest('.rm-hidden')) x.checked = fg.checked; }); syncAll(); });
        fh.appendChild(fg); fh.appendChild(document.createTextNode(f.name));
        fd.appendChild(fh);
        var list = el('div', 'ms-4');
        f.rooms.forEach(function (r) {
          var row = el('label', 'form-check small d-block mb-0 rm-row');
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
  }
  build();

  function setMode() {
    var sel = $('rm-sel').checked;
    $('rm-picker').style.opacity = sel ? '' : '.45';
    treeEl.querySelectorAll('input').forEach(function (i) { i.disabled = !sel; });
    $('rm-search').disabled = !sel;
  }
  $('rm-all').addEventListener('change', setMode);
  $('rm-sel').addEventListener('change', setMode);

  // search: hide rooms that do not match, open the buildings that have a match
  $('rm-search').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    treeEl.querySelectorAll('.rm-row').forEach(function (r) { r.classList.toggle('rm-hidden', !!q && r.dataset.name.indexOf(q) === -1); r.hidden = !!q && r.dataset.name.indexOf(q) === -1; });
    treeEl.querySelectorAll('details').forEach(function (d) {
      var any = !q || d.querySelectorAll('.rm-row:not([hidden])').length > 0;
      d.hidden = !any; if (q && any) d.open = true;
    });
  });

  modalEl.addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget; if (!b) return;
    var t = types[b.dataset.type]; if (!t) return;
    $('rm-type').value = b.dataset.type;
    $('roomsModalTitle').textContent = 'Rooms for “' + t.name + '”';
    $('rm-search').value = '';
    treeEl.querySelectorAll('.rm-row').forEach(function (r) { r.hidden = false; r.classList.remove('rm-hidden'); });
    treeEl.querySelectorAll('details').forEach(function (d) { d.hidden = false; d.open = false; });
    var chosen = {}; (t.rooms || []).forEach(function (id) { chosen[id] = true; });
    boxes(treeEl).forEach(function (cb) { cb.checked = !!chosen[cb.value]; });
    $('rm-all').checked = t.scope !== 'selected'; $('rm-sel').checked = t.scope === 'selected';
    var builtin = ['Air Conditioning', 'Electrical', 'Furniture', 'Fire Safety', 'Cleaning', 'Device / Network', 'Leaking Pipe', 'Broken Window', 'Structure', 'Elevator'].indexOf(t.name) !== -1;
    $('rm-note').textContent = builtin
      ? 'This is a standard type, so ticking rooms can only hide it from the other rooms. It is still never offered where its usual rules say no.'
      : 'Ticked rooms get this type, including comfort rooms, stairs and hallways. Other rooms do not.';
    setMode(); syncAll();
  });
});