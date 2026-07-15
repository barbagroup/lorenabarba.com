/**
 * Barba 2026 — home feed behavior.
 * 1. Masonry via grid row-span calculation (keeps DOM order; no library).
 * 2. Reveal animation: one-time rise-and-settle as cards enter the viewport.
 * 3. "Load more": fetches the next paged URL and appends its cards.
 * Without JS the grid renders as equal-row CSS grid with normal pagination.
 */
(function () {
  'use strict';

  var grid = document.getElementById('grid');
  if (!grid) return;

  var ROW = 8; // must match grid-auto-rows in style.css
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- masonry ----------
  function gap() {
    return parseFloat(getComputedStyle(grid).rowGap) || 24;
  }

  function placeCard(card) {
    card.style.gridRowEnd = 'auto';
    var h = card.getBoundingClientRect().height;
    card.style.gridRowEnd = 'span ' + Math.max(1, Math.ceil((h + gap()) / (ROW + gap())));
  }

  function layout() {
    grid.querySelectorAll('.card').forEach(placeCard);
  }

  // Re-layout when images load and on resize.
  function watchImages(scope) {
    scope.querySelectorAll('img').forEach(function (img) {
      if (!img.complete) img.addEventListener('load', layout, { once: true });
    });
  }

  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(layout, 120);
  });

  // ---------- reveal ----------
  var revealObserver = null;
  if (!reduceMotion && 'IntersectionObserver' in window) {
    var stagger = 0;
    revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        el.style.transitionDelay = (stagger % 6) * 60 + 'ms'; // stagger within a batch, capped
        stagger++;
        el.classList.add('revealed');
        revealObserver.unobserve(el);
        el.addEventListener('transitionend', function () {
          el.style.transitionDelay = '';
          stagger = 0;
        }, { once: true });
      });
    }, { rootMargin: '0px 0px -8% 0px' });
  }

  function observeReveals(scope) {
    if (!revealObserver) {
      scope.querySelectorAll('.card:not(.revealed)').forEach(function (el) { el.classList.add('revealed'); });
      return;
    }
    scope.querySelectorAll('.card:not(.revealed)').forEach(function (el) { revealObserver.observe(el); });
  }

  // ---------- load more ----------
  var button = document.querySelector('.load-more');
  if (button) {
    button.addEventListener('click', function () {
      var next = button.dataset.next;
      if (!next) return;
      button.disabled = true;
      button.textContent = 'Loading…';

      fetch(next)
        .then(function (r) { return r.text(); })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var cards = doc.querySelectorAll('#grid .card');
          cards.forEach(function (c) {
            var imported = document.importNode(c, true);
            grid.appendChild(imported);
            placeCard(imported);
          });
          watchImages(grid);
          layout();
          observeReveals(grid);

          var page = parseInt(button.dataset.page, 10) + 1;
          var max = parseInt(button.dataset.max, 10);
          button.dataset.page = page;
          if (page >= max) {
            button.textContent = 'You have reached the beginning';
            button.disabled = true;
            button.dataset.next = '';
          } else {
            button.dataset.next = next.replace(/\/page\/\d+/, '/page/' + (page + 1));
            button.textContent = 'Load more';
            button.disabled = false;
          }
        })
        .catch(function () {
          // On failure, fall back to plain navigation.
          window.location.href = next;
        });
    });
  }

  // ---------- init ----------
  try {
    grid.classList.add('masonry-ready');
    layout();
    watchImages(grid);
    observeReveals(grid);
    window.addEventListener('load', layout);
  } catch (err) {
    // Any failure: drop back to the plain-grid fallback rather than a broken layout.
    grid.classList.remove('masonry-ready');
    if (window.console) console.error('barba masonry disabled:', err);
  }
})();
