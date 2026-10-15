// Maintenance Log (every role): one DataTable per tab (All, Under Review, In Progress, Resolved).
document.addEventListener('DOMContentLoaded', function () {
  var tables = [];
  document.querySelectorAll('.fx-log-table').forEach(function (el) {
    tables.push(window.fxDataTable(el, 'reports', {
      columnDefs: [{ targets: -1, visible: false }]      // hidden "Details" column: lets search find the descriptions
    }));
  });

  // Open the tab named in the URL hash (e.g. /maintenance-log#tab-progress from the dashboard)
  var hash = window.location.hash;
  if (hash) {
    var btn = document.querySelector('[data-bs-target="' + hash + '"]');
    if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
  }

  // ?q=... starts the search for you
  var q = new URLSearchParams(window.location.search).get('q');
  if (q) tables.forEach(function (t) { if (t) t.search(q).draw(); });
});