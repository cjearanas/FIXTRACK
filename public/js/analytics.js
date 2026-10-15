// Tooltip for the admin analytics charts: hover or keyboard focus on any element with data-tip
(function () {
  var tip = document.getElementById('anTip');
  if (!tip) return;

  function place(x, y) {
    var w = tip.offsetWidth, h = tip.offsetHeight;
    var left = Math.min(Math.max(8, x - w / 2), window.innerWidth - w - 8);
    var top = y - h - 12;
    if (top < 8) top = y + 18;
    tip.style.left = left + 'px';
    tip.style.top = top + 'px';
  }
  function show(el, x, y) {
    tip.textContent = el.getAttribute('data-tip');
    tip.hidden = false;
    place(x, y);
  }
  function hide() { tip.hidden = true; }

  var root = document.getElementById('analytics');
  root.addEventListener('pointerover', function (e) {
    var el = e.target.closest('[data-tip]');
    if (el) show(el, e.clientX, e.clientY);
  });
  root.addEventListener('pointermove', function (e) {
    var el = e.target.closest('[data-tip]');
    if (el) show(el, e.clientX, e.clientY); else hide();
  });
  root.addEventListener('pointerleave', hide);
  root.addEventListener('focusin', function (e) {
    var el = e.target.closest('[data-tip]');
    if (!el) return;
    var r = el.getBoundingClientRect();
    show(el, r.left + r.width / 2, r.top);
  });
  root.addEventListener('focusout', hide);
  document.addEventListener('scroll', hide, true);
})();
