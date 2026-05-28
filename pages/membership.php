<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';
require_once __DIR__ . '/../templates/toasts.php';

$session = new Session();
if (!$session->isLoggedIn()) {
    $session->addMessage('error', 'Please log in to manage your membership.');
    header('Location: login.php'); exit;
}

$user_id = $session->getId();

$plans = $db->query("SELECT * FROM membership_plans ORDER BY price ASC")->fetchAll();

$stmt = $db->prepare("
    SELECT um.plan_id, um.started_at, mp.name, mp.price
    FROM user_memberships um
    JOIN membership_plans mp ON um.plan_id = mp.id
    WHERE um.user_id = :uid
");
$stmt->execute([':uid' => $user_id]);
$current = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $session->getCsrfToken()) {
        $session->addMessage('error', 'Invalid request.');
        header('Location: membership.php'); exit;
    }

    $plan_id = (int)($_POST['plan_id'] ?? 0);

    $check = $db->prepare("SELECT id, name FROM membership_plans WHERE id = :id");
    $check->execute([':id' => $plan_id]);
    $plan = $check->fetch();

    if (!$plan) {
        $session->addMessage('error', 'Invalid plan.');
        header('Location: membership.php'); exit;
    }

    $upsert = $db->prepare("
        INSERT INTO user_memberships (user_id, plan_id, started_at)
        VALUES (:uid, :pid, CURRENT_TIMESTAMP)
        ON CONFLICT(user_id) DO UPDATE SET plan_id = :pid2, started_at = CURRENT_TIMESTAMP
    ");
    $upsert->execute([':uid' => $user_id, ':pid' => $plan_id, ':pid2' => $plan_id]);

    $session->addMessage('success', 'Membership updated to ' . $plan['name'] . '!');
    header('Location: membership.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Membership Plans — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/profile.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
  <link href="../css/membership.css" rel="stylesheet">
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, '', '../'); ?>
  <main>
    <section class="membership-section">
      <div class="container">
        <div class="membership-header">
          <a href="profile.php" class="back-link">← Back to profile</a>
          <h1 class="page-title">Membership Plans</h1>
          <p class="page-subtitle">Choose the plan that fits your training goals.</p>
        </div>

        <?php if ($current): ?>
        <div class="current-plan-banner">
          <span class="current-plan-label">Current plan</span>
          <strong><?= htmlspecialchars($current['name']) ?></strong>
          <span class="current-plan-since">Since <?= htmlspecialchars(substr($current['started_at'], 0, 10)) ?></span>
        </div>
        <?php endif; ?>

        <div class="plans-grid">
          <?php foreach ($plans as $plan):
            $is_current = $current && (int)$current['plan_id'] === (int)$plan['id'];
            $features   = explode('|', $plan['features'] ?? '');
            $is_upgrade = $current && $plan['price'] > $current['price'];
            $is_free    = $plan['price'] == 0;
          ?>
          <div class="plan-card <?= $is_current ? 'plan-card--current' : '' ?> <?= $plan['name'] === 'Premium' ? 'plan-card--featured' : '' ?>">
            <?php if ($plan['name'] === 'Premium'): ?>
              <span class="plan-badge">Most popular</span>
            <?php endif; ?>
            <?php if ($is_current): ?>
              <span class="plan-badge plan-badge--active">Current</span>
            <?php endif; ?>

            <div class="plan-header">
              <h2 class="plan-name"><?= htmlspecialchars($plan['name']) ?></h2>
              <div class="plan-price">
                <?php if ($is_free): ?>
                  <span class="plan-amount">Free</span>
                <?php else: ?>
                  <span class="plan-amount">€<?= number_format($plan['price'], 2) ?></span>
                  <span class="plan-period">/month</span>
                <?php endif; ?>
              </div>
              <p class="plan-desc"><?= htmlspecialchars($plan['description']) ?></p>
            </div>

            <ul class="plan-features">
              <?php foreach ($features as $feature): ?>
                <li><?= htmlspecialchars(trim($feature)) ?></li>
              <?php endforeach; ?>
            </ul>

            <form action="membership.php" method="POST" class="plan-form">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
              <input type="hidden" name="plan_id"   value="<?= (int)$plan['id'] ?>">
              <?php if ($is_current): ?>
                <button type="button" class="btn btn-ghost btn-sm" disabled>Current plan</button>
              <?php elseif ($is_upgrade): ?>
                <button type="submit" class="btn btn-primary">Upgrade</button>
              <?php elseif ($current && $plan['price'] < $current['price']): ?>
                <button type="submit" class="btn btn-ghost">Downgrade</button>
              <?php else: ?>
                <button type="submit" class="btn btn-primary">Get started</button>
              <?php endif; ?>
            </form>
          </div>
          <?php endforeach; ?>
        </div>

      </div>
    </section>
  </main>
  <?php render_footer('../'); ?>
  <?php render_toasts($session); ?>
</body>
</html>