  </main><!-- /page-content -->
</div><!-- /main-wrap -->
</div><!-- /app-layout -->

<!-- TOAST NOTIFICATION -->
<div id="toast" class="toast"></div>

<!-- MODAL -->
<div id="modalOverlay" class="modal-overlay" onclick="closeModal(event)">
  <div class="modal" id="modalBox" onclick="event.stopPropagation()"></div>
</div>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script>
  // Each page defines pageInit() — called after DOM + JS ready
  document.addEventListener('DOMContentLoaded', function() {
    if (typeof pageInit === 'function') pageInit();
    checkBillAlerts();
  });
</script>
</body>
</html>
