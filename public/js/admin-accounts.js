/* Admin: add / edit account popup + the accounts table. Data comes from window.FX_ACCOUNTS. */
document.addEventListener('DOMContentLoaded', function () {
  var accounts = window.FX_ACCOUNTS.accounts;
  var old      = window.FX_ACCOUNTS.old;
  var modalEl  = document.getElementById('accountModal');
  var $ = function (id) { return document.getElementById(id); };
  var fields = ['last_name', 'first_name', 'mi', 'email', 'school_id', 'department', 'contact', 'role'];

  function setPasswordVisible(show) {
    $('f-password').type = show ? 'text' : 'password';
    $('f-password-toggle').firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
  }
  $('f-password-toggle').addEventListener('click', function () {
    setPasswordVisible($('f-password').type === 'password');
  });

  // Show or clear the "what is wrong" box at the top of the popup
  function showErrors(list) {
    var box = $('f-errors'), ul = $('f-errors-list');
    ul.innerHTML = '';
    (list || []).forEach(function (m) {
      var li = document.createElement('li');
      li.textContent = m;
      ul.appendChild(li);
    });
    box.hidden = !(list && list.length);
  }

  function fill(a) {
    var editing = a && a.id > 0;
    $('accountModalTitle').textContent = editing ? 'Edit account' : 'Add account';
    $('f-id').value = editing ? a.id : 0;
    fields.forEach(function (k) {
      var el = $('f-' + k);
      if (!el) return;                                  // not every page has every field
      if (k === 'department') {                         // an account may still have an older department
        el.querySelectorAll('option[data-old]').forEach(function (o) { o.remove(); });
        if (a && a.department && !Array.prototype.some.call(el.options, function (o) { return o.value === a.department; })) {
          var o = new Option(a.department + ' (old)', a.department);
          o.dataset.old = '1';
          el.add(o);
        }
      }
      el.value = a && a[k] !== undefined ? a[k] : (k === 'role' ? el.options[0].value : '');
    });
    // profile picture: show the current one (if any); a new file or the remove tick is optional
    $('f-avatar').value = '';
    $('f-remove_avatar').checked = false;
    var cur = $('f-avatar-current');
    var url = editing && a.avatar_url ? a.avatar_url : '';
    cur.hidden = !url;
    cur.src = url || '';
    $('f-avatar-remove-box').hidden = !url;
    $('f-password').value = '';
    setPasswordVisible(false);
    $('f-password').required = !editing;
    $('f-password-label').textContent = editing ? 'New password (leave blank to keep the current one)' : 'Password';
  }

  // check the picture before it is sent
  $('f-avatar').addEventListener('change', function () {
    var f = this.files[0];
    if (!f) return;
    var okType = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'].indexOf(f.type) !== -1;
    if (!okType || f.size > 5 * 1024 * 1024) {
      showErrors([!okType ? 'Only JPG, PNG, WebP or GIF pictures are allowed.' : 'The picture is larger than 5MB.']);
      this.value = '';
    } else {
      showErrors([]);
    }
  });

  // Save only once: a double click (or pressing Enter twice) sends the form a single time
  var saveForm = modalEl.querySelector('form');
  var saveBtn = saveForm.querySelector('button[type="submit"]');
  var saveLabel = saveBtn.innerHTML;
  var saving = false;
  function resetSaving() {
    saving = false;
    saveBtn.disabled = false;
    saveBtn.innerHTML = saveLabel;
  }
  saveForm.addEventListener('submit', function (e) {
    if (saving) { e.preventDefault(); return; }          // already on its way
    saving = true;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Saving...';
  });
  window.addEventListener('pageshow', resetSaving);      // coming back with the Back button

  modalEl.addEventListener('show.bs.modal', function (ev) {
    resetSaving();
    var btn = ev.relatedTarget;
    if (btn && btn.dataset.id) { showErrors([]); fill(accounts[btn.dataset.id]); }
    else if (!btn && old) fill(old);        // reopened after a validation error: keep the messages from the server
    else { showErrors([]); fill(null); }
  });
  if (old) bootstrap.Modal.getOrCreateInstance(modalEl).show();

  // Table: sorting, search, paging (DataTables). The last column (buttons) is not sortable or searchable.
  window.fxDataTable($('acctTable'), 'accounts', { columnDefs: [{ targets: -1, orderable: false, searchable: false }] });
});