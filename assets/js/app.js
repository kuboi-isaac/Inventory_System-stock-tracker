/* ============================================================
   StockTrack Inventory - Frontend scripts
   ============================================================ */

(function () {
  'use strict';

  // Mobile sidebar toggle
  var sidebar = document.getElementById('sidebar');
  var toggle = document.getElementById('sidebarToggle');

  if (sidebar && toggle) {
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });

    document.addEventListener('click', function (event) {
      if (sidebar.classList.contains('open') &&
          !sidebar.contains(event.target) &&
          !toggle.contains(event.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Auto-dismiss flash messages
  var alerts = document.querySelectorAll('.flash-container .alert');
  alerts.forEach(function (alert) {
    setTimeout(function () {
      alert.style.opacity = '0';
      alert.style.transition = 'opacity 0.4s';
      setTimeout(function () {
        if (alert.parentNode) {
          alert.parentNode.removeChild(alert);
        }
      }, 400);
    }, 4500);
  });
})();
