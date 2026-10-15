// Open the tab named in the URL hash (e.g. /maintenance-log#tab-progress from the dashboard)
document.addEventListener('DOMContentLoaded', function () {
    var hash = window.location.hash;
    if (!hash) return;
    var btn = document.querySelector('[data-bs-target="' + hash + '"]');
    if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
});

// Live search across all tabs
(function () {
  var input = document.getElementById('logSearch');
  var info  = document.getElementById('searchInfo');
  var rows  = Array.prototype.slice.call(document.querySelectorAll('.report-row'));

  rows.forEach(function (r) {
    var d = {};
    try { d = JSON.parse(r.dataset.report); } catch (e) {}
    r._hay = (r.textContent + ' ' + (d.descriptions || []).join(' ')).toLowerCase().replace(/\s+/g, ' ');
  });

  function run() {
    var terms = input.value.toLowerCase().split(/\s+/).filter(Boolean);

    rows.forEach(function (r) {
      var ok = terms.every(function (t) { return r._hay.indexOf(t) !== -1; });
      r.classList.toggle('d-none', !ok);
    });

    document.querySelectorAll('.tab-pane').forEach(function (pane) {
      var n = pane.querySelectorAll('.report-row:not(.d-none)').length;
      var badge = document.querySelector('[data-bs-target="#' + pane.id + '"] .badge');
      if (badge) badge.textContent = n;
      var empty = pane.querySelector('.search-empty');
      if (empty) empty.hidden = !(terms.length && n === 0);
    });

    var firstPane = document.querySelector('.tab-pane');
    var all = firstPane ? firstPane.querySelectorAll('.report-row').length : 0;
    var shown = firstPane ? firstPane.querySelectorAll('.report-row:not(.d-none)').length : 0;
    info.textContent = terms.length ? shown + ' of ' + all + ' reports match' : '';
    info.hidden = !terms.length;

    if (window.fitReportLists) window.fitReportLists();
  }

  input.addEventListener('input', run);

  // Allow links like maintenance-log.php?q=assigned+to+you
  var q = new URLSearchParams(window.location.search).get('q');
  if (q) { input.value = q; run(); }
})();