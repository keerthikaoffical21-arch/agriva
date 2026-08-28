<?php
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container" style="padding: 6rem 1.5rem; text-align: center;">
  <div style="font-size: 5rem; font-weight: 900; color: var(--color-danger); margin-bottom: 1rem;">403</div>
  <h2 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.75rem;">Access Denied</h2>
  <p style="color: var(--color-text-muted); max-width: 500px; margin: 0 auto 2rem auto;">
    <?= htmlspecialchars($message ?? 'You do not have the required role or staff permissions to access this area.') ?>
  </p>
  <a href="/" class="btn btn-primary btn-lg">Return to Homepage</a>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
