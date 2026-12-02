(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var topbar = document.querySelector('.em-topbar');
    if (!topbar) return;

    var onScroll = function () {
      topbar.classList.toggle('is-scrolled', window.scrollY > 8);
    };

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  });
})();
