/**
 * Barba 2026 — publications & events archive behavior.
 * Filter chips, keyword filter, year-rail scrollspy. All progressive
 * enhancement: without JS the pages are complete, anchored documents.
 */
(function () {
  'use strict';

  var chips = document.querySelectorAll('.chip[data-type]');
  var q = document.getElementById('archive-q');
  var items = document.querySelectorAll('[data-filterable]');
  var years = document.querySelectorAll('.year-section');
  var railLinks = document.querySelectorAll('.year-rail a');
  var count = document.getElementById('filter-count');
  var activeType = 'all';

  function apply() {
    var term = q ? q.value.trim().toLowerCase() : '';
    var shown = 0;
    items.forEach(function (it) {
      var okType = activeType === 'all' || it.dataset.type === activeType;
      var okTerm = !term || it.textContent.toLowerCase().indexOf(term) > -1;
      var show = okType && okTerm;
      it.hidden = !show;
      if (show) shown++;
    });
    years.forEach(function (y) {
      var any = y.querySelectorAll('[data-filterable]:not([hidden])').length > 0;
      y.hidden = !any;
      var link = document.querySelector('.year-rail a[href="#' + y.id + '"]');
      if (link) link.parentElement.hidden = !any;
    });
    if (count) {
      count.textContent = shown + (shown === 1 ? ' entry' : ' entries') +
        (activeType !== 'all' || term ? ' shown (filtered)' : ' shown');
    }
  }

  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      chips.forEach(function (x) { x.classList.remove('active'); });
      c.classList.add('active');
      activeType = c.dataset.type;
      apply();
    });
  });
  if (q) q.addEventListener('input', apply);

  if ('IntersectionObserver' in window && years.length) {
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (!e.isIntersecting) return;
        railLinks.forEach(function (l) {
          l.classList.toggle('active', l.getAttribute('href') === '#' + e.target.id);
        });
      });
    }, { rootMargin: '-20% 0px -70% 0px' });
    years.forEach(function (y) { spy.observe(y); });
  }

  if (items.length) apply();
})();
