<?php function render_toasts(Session $session): void {
    $msgs = $session->getMessages();
    if (empty($msgs)) return;
?>
<div id="toast-container">
  <?php foreach ($msgs as $msg): ?>
    <div class="toast-notification toast-<?= htmlspecialchars($msg['type']) ?>">
      <?= htmlspecialchars($msg['text']) ?>
    </div>
  <?php endforeach; ?>
</div>
<script>
  setTimeout(() => document.querySelectorAll('.toast-notification').forEach(t => t.remove()), 4000);
</script>
<?php } ?>