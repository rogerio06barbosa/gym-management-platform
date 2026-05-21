<?php
require_once 'db.php';
require_once 'session.php';

$session = new Session();

$stmt = $db->query("SELECT * FROM trainers ORDER BY name ASC");
$trainers = $stmt->fetchAll();

function initials(string $name): string {
    $words = explode(' ', trim($name));
    $ini   = implode('', array_map(fn($w) => strtoupper(substr($w, 0, 1)), $words));
    return substr($ini, 0, 3);
}

function avatar_color(int $i): string {
    return ['color-a', 'color-b', 'color-c', 'color-d'][$i % 4];
}

function stars(float $rating): string {
    $full  = (int) floor($rating);
    $empty = 5 - $full;
    return str_repeat('★', $full) . str_repeat('☆', $empty);
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trainers — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/badge.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/cards.css" rel="stylesheet">
  <link href="../css/classes.css" rel="stylesheet">
  <link href="../css/filter.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/hero.css" rel="stylesheet">
  <link href="../css/menu.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/profile.css" rel="stylesheet">
  <link href="../css/rating.css" rel="stylesheet">
  <link href="../css/stats.css" rel="stylesheet">
  <link href="../css/tag.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
</head>
<body>
  <header>
    <nav class="site-nav" aria-label="Main navigation">
      <div class="container">
        <a href="../index.php" class="nav-logo" aria-label="Apex Gym home">
          <img src="../content/images/logo2_nobg.png" alt="Apex Gym logo">
        </a>
        <ul class="nav-links">
          <li><a href="schedule.php">Classes</a></li>
          <li><a href="trainers.php" aria-current="page">Trainers</a></li>
          <li><a href="equipment.php">Equipment</a></li>
        </ul>
        <div class="nav-actions">
          <?php if ($session->isLoggedIn()): ?>
            <a href="profile.php" class="nav-username"><?= htmlspecialchars($session->getName() ?? 'Account') ?></a>
            <a href="logout.php" class="btn btn-ghost">Log out</a>
          <?php else: ?>
            <a href="login.php" class="btn btn-ghost btn-login">Log in</a>
            <a href="register.php" class="btn btn-primary btn-register">Join now</a>
          <?php endif; ?>
        </div>
      </div>
    </nav>
  </header>

  <main>
    <section class="section-trainers" aria-labelledby="trainers-heading">
      <div class="container">
        <header class="section-header">
          <div>
            <p class="section-eyebrow">OUR TEAM</p>
            <h2 id="trainers-heading">Meet the trainers</h2>
          </div>
        </header>

        <?php if (empty($trainers)): ?>
          <p class="empty-state">No trainers found.</p>
        <?php else: ?>
        <ul class="trainers-list" role="list">
          <?php foreach ($trainers as $i => $tr): ?>
          <li>
            <div class="trainer-card">
              <div class="avatar avatar-lg <?= avatar_color($i) ?>" aria-hidden="true">
                <?= htmlspecialchars(initials($tr['name'])) ?>
              </div>
              <div class="trainer-card__info">
                <p class="trainer-card__name"><?= htmlspecialchars($tr['name']) ?></p>
                <p class="trainer-card__spec"><?= htmlspecialchars($tr['specialization'] ?? '') ?></p>
                <p class="trainer-card__rating" aria-label="Rating <?= number_format((float)$tr['rating'], 1) ?> out of 5">
                  <span class="stars" aria-hidden="true"><?= stars((float)$tr['rating']) ?></span>
                  <?= number_format((float)$tr['rating'], 1) ?>
                </p>
              </div>
              <a href="trainer.php?id=<?= (int)$tr['id'] ?>" class="btn btn-ghost btn-sm">View profile</a>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>

      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container">
      <span class="footer-brand">APEX GYM</span>
      <nav aria-label="Footer navigation">
        <ul class="footer-links">
          <li><a href="#">Privacy</a></li>
          <li><a href="#">Terms</a></li>
          <li><a href="#">Contact</a></li>
        </ul>
      </nav>
      <span class="footer-copy">© 2026 ApexGym.</span>
    </div>
  </footer>
</body>
</html>