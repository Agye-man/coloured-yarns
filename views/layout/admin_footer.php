      </div> <!-- /admin-content -->
    </main>
  </div> <!-- /admin-layout -->

  <div id="toastContainer" class="toast-container"></div>
  <script>window.CY_FLASHES = <?= json_encode(take_flashes(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="<?= asset('js/validate.js') ?>"></script>
  <script src="<?= asset('js/main.js') ?>"></script>
  <?php clear_old(); ?>
  <?php require_once APP_ROOT . '/controllers/NotificationsController.php'; NotificationsController::runIfDue(true); /* bag reminders, back-in-stock emails */ ?>
</body>
</html>
