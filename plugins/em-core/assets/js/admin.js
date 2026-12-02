(function ($) {
  'use strict';
  $(function () {
    $('.em-confirm').on('click', function (e) {
      if (!window.confirm($(this).data('confirm') || 'آیا مطمئن هستید؟')) {
        e.preventDefault();
      }
    });
  });
})(jQuery);
