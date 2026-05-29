<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';

$session  = new Session();
$trainers = $db->query("
    SELECT t.*, u.Photo_path AS user_photo
    FROM trainers t
    JOIN User u ON t.user_id = u.UserId
    WHERE u.is_active = 1
    ORDER BY t.name ASC
")->fetchAll();

function initials(string $name): string {
    $words = explode(' ', trim($name));
    return substr(implode('', array_map(fn($w) => strtoupper(substr($w, 0, 1)), $words)), 0, 3);
}

function avatar_color(int $i): string {
    return ['color-a', 'color-b', 'color-c', 'color-d'][$i % 4];
}

function stars(float $r): string {
    return str_repeat('★', (int)floor($r)) . str_repeat('☆', 5 - (int)floor($r));
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trainers — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/cards.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'trainers', '../'); ?>
  <main>
    <section class="section-trainers" aria-labelledby="trainers-heading">
      <div class="container">
        <header class="section-header">
          <p class="section-eyebrow">OUR TEAM</p>
          <h2 id="trainers-heading">Meet the trainers</h2>
        </header>
        <?php if (empty($trainers)): ?>
          <p class="empty-state">No trainers found.</p>
        <?php else: ?>
        <ul class="trainers-list" role="list">
          <?php foreach ($trainers as $i => $tr): ?>
          <li>
            <div class="trainer-card">
              <div class="trainer-avatar-wrap">
                <?php if (!empty($tr['user_photo'])): ?>
                  <img src="../<?= htmlspecialchars($tr['user_photo']) ?>"
                       alt="<?= htmlspecialchars($tr['name']) ?>"
                       class="trainer-avatar-img">
                <?php else: ?>
                  <div class="avatar avatar-lg <?= avatar_color($i) ?>">
                    <?= htmlspecialchars(initials($tr['name'])) ?>
                  </div>
                <?php endif; ?>
              </div>
              <div class="trainer-card__info">
                <p class="trainer-card__name"><?= htmlspecialchars($tr['name']) ?></p>
                <p class="trainer-card__spec"><?= htmlspecialchars($tr['specialization'] ?? '') ?></p>
                <p class="trainer-card__rating">
                  <span class="stars"><?= stars((float)$tr['rating']) ?></span>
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
  <?php render_footer('../'); ?>
</body>
</html>