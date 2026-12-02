(function ($) {
  'use strict';
  window.emCore = window.emCore || {};
  $(function () {
    $('[data-em-dismiss]').on('click', function () {
      $(this).closest('.em-notice').slideUp(150);
    });
  });
})(jQuery);
