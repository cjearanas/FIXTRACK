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
