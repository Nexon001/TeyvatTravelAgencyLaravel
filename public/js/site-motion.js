(function () {
  'use strict';
  if (!('IntersectionObserver' in window) || !window.matchMedia) return;
  var preference = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (preference.matches) return;
  var elements = Array.prototype.slice.call(document.querySelectorAll(
    'main .section-head-row, main .trip-card, main .media-card, main .notes-card, main .quote-card'
  )).filter(function (el) {
    return el.getBoundingClientRect().top > window.innerHeight + 24;
  });
  if (!elements.length) return;
  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      var el = entry.target;
      observer.unobserve(el);
      el.classList.remove('motion-pending');
      el.classList.add('motion-enter');
      el.addEventListener('animationend', function () {
        el.classList.remove('motion-enter');
      }, { once: true });
    });
  }, { threshold: 0.08 });
  elements.forEach(function (el) {
    el.classList.add('motion-pending');
    observer.observe(el);
  });
  function reset(event) {
    if (!event.matches) return;
    observer.disconnect();
    elements.forEach(function (el) { el.classList.remove('motion-pending', 'motion-enter'); });
  }
  if (preference.addEventListener) preference.addEventListener('change', reset);
  // Keyboard focus should always reveal a card immediately.
  document.addEventListener('focusin', function (event) {
    var pending = event.target.closest('.motion-pending');
    if (pending) {
      observer.unobserve(pending);
      pending.classList.remove('motion-pending');
    }
  });
})();
