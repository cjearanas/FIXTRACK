// Shared DataTables setup: sortable headers, search box (top right), "Showing 1 to 10 of N", numbered pages.
// If the DataTables files cannot load (offline), the table simply stays a normal table.
window.fxDataTable = function (el, noun, extra) {
  if (!el) return null;
  if (!window.DataTable) {                       // library did not load: say so instead of silently showing a plain table
    if (window.console) console.warn('DataTables did not load (check the internet connection).');
    if (!document.getElementById('fxDtWarn')) {
      var w = document.createElement('div');
      w.id = 'fxDtWarn';
      w.className = 'alert alert-warning small m-3 mb-0';
      w.textContent = 'Search, sorting and page numbers could not load. Check your internet connection, then press Ctrl+F5.';
      el.parentNode.insertBefore(w, el);
    }
    return null;
  }
  var opts = {
    pagingType: 'full_numbers',
    pageLength: 10,
    lengthMenu: [10, 25, 50, 100],
    order: [],                       // keep the order the server sent unless the user clicks a heading
    autoWidth: false,
    scrollX: true,                   // wide tables scroll sideways on a phone
    layout: { topStart: 'pageLength', topEnd: 'search', bottomStart: 'info', bottomEnd: 'paging' },
    language: {
      search: 'Search:',
      lengthMenu: '_MENU_ per page',
      info: 'Showing _START_ to _END_ of _TOTAL_ ' + noun,
      infoEmpty: 'Showing 0 to 0 of 0 ' + noun,
      infoFiltered: '(filtered from _MAX_ total)',
      emptyTable: 'No ' + noun + ' yet.',
      zeroRecords: 'No matching ' + noun + ' found.'
    }
  };
  for (var k in (extra || {})) { opts[k] = extra[k]; }
  return new window.DataTable(el, opts);
};

// Tables inside hidden tabs / modals are measured when they become visible
document.addEventListener('shown.bs.tab', function () {
  if (window.DataTable) window.DataTable.tables({ visible: true, api: true }).columns.adjust();
});