(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var header = document.querySelector('.em-site-header') || document.querySelector('.em-topbar');
    if (header) {
      var onScroll = function () {
        header.classList.toggle('is-scrolled', window.scrollY > 8);
      };
      onScroll();
      window.addEventListener('scroll', onScroll, { passive: true });
    }

    var main = document.querySelector('.em-gallery-main img');
    var thumbs = document.querySelectorAll('.em-gallery-thumbs button');
    if (main && thumbs.length) {
      thumbs.forEach(function (btn) {
        btn.addEventListener('click', function () {
          var img = btn.querySelector('img');
          if (!img) return;
          main.src = img.currentSrc || img.src;
          thumbs.forEach(function (b) { b.classList.remove('is-active'); });
          btn.classList.add('is-active');
        });
      });
    }
  });
})();
