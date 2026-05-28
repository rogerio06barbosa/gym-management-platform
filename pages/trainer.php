<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';

$session    = new Session();
$trainer_id = (int)($_GET['id'] ?? 0);

if ($trainer_id <= 0) { header('Location: trainers.php'); exit; }

$stmt = $db->prepare("
    SELECT t.*, u.Photo_path AS user_photo
    FROM trainers t
    LEFT JOIN User u ON t.user_id = u.UserId
    WHERE t.id = :id
");
$stmt->execute([':id' => $trainer_id]);
$trainer = $stmt->fetch();
if (!$trainer) { header('Location: trainers.php'); exit; }

$stmt = $db->prepare("
    SELECT * FROM classes WHERE trainer_id = :tid
    ORDER BY
        CASE day WHEN 'Mon' THEN 1 WHEN 'Tue' THEN 2 WHEN 'Wed' THEN 3
                 WHEN 'Thu' THEN 4 WHEN 'Fri' THEN 5 WHEN 'Sat' THEN 6 WHEN 'Sun' THEN 7 END,
        time_start ASC
");
$stmt->execute([':tid' => $trainer_id]);
$classes = $stmt->fetchAll();

$enrolled_ids = [];
if ($session->isLoggedIn()) {
    $estmt = $db->prepare("SELECT class_id FROM class_enrollments WHERE user_id = :uid");
    $estmt->execute([':uid' => $session->getId()]);
    $enrolled_ids = array_column($estmt->fetchAll(), 'class_id');
}

function initials(string $name): string {
    $words = explode(' ', trim($name));
    return substr(implode('', array_map(fn($w) => strtoupper(substr($w, 0, 1)), $words)), 0, 3);
}

function stars(float $r): string {
    return str_repeat('★', (int)floor($r)) . str_repeat('☆', 5 - (int)floor($r));
}

$cat_map = [
    'YOGA' => 'yoga', 'HIIT' => 'hiit', 'SPINNING' => 'spinning',
    'PILATES' => 'pilates', 'BOXING' => 'boxing', 'CROSSFIT' => 'crossfit',
];
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($trainer['name']) ?> — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/cards.css" rel="stylesheet">
  <link href="../css/classes.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/tag.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'trainers', '../'); ?>
  <main>
    <section class="trainer-profile" aria-labelledby="trainer-name">
      <div class="container">
        <a href="trainers.php" class="back-link">← All trainers</a>
        <div class="trainer-profile__header">
          <?php if (!empty($trainer['user_photo'])): ?>
            <img src="../<?= htmlspecialchars($trainer['user_photo']) ?>"
                 alt="<?= htmlspecialchars($trainer['name']) ?>"
                 class="trainer-avatar-img trainer-avatar-img--xl">
          <?php else: ?>
            <div class="avatar avatar-xl color-a"><?= htmlspecialchars(initials($trainer['name'])) ?></div>
          <?php endif; ?>
          <div class="trainer-profile__meta">
            <h1 id="trainer-name"><?= htmlspecialchars($trainer['name']) ?></h1>
            <?php if (!empty($trainer['specialization'])): ?>
              <p class="trainer-profile__spec"><?= htmlspecialchars($trainer['specialization']) ?></p>
            <?php endif; ?>
            <p class="trainer-profile__rating">
              <span class="stars"><?= stars((float)$trainer['rating']) ?></span>
              <strong><?= number_format((float)$trainer['rating'], 1) ?></strong> / 5.0
            </p>
          </div>
        </div>
        <?php if (!empty($trainer['bio'])): ?>
          <div class="trainer-profile__bio">
            <h2>About</h2>
            <p><?= htmlspecialchars($trainer['bio']) ?></p>
          </div>
        <?php endif; ?>
        <?php if (!empty($trainer['certifications'])): ?>
          <div class="trainer-profile__bio" style="margin-top: 2em;">
            <h2>Certifications</h2>
            <?php foreach (explode("\n", $trainer['certifications']) as $cert): ?>
              <?php if (trim($cert)): ?>
                <p>· <?= htmlspecialchars(trim($cert)) ?></p>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="trainer-classes" aria-labelledby="trainer-classes-heading">
      <div class="container">
        <h2 id="trainer-classes-heading">Classes by <?= htmlspecialchars($trainer['name']) ?></h2>
        <?php if (empty($classes)): ?>
          <p class="empty-state">No classes scheduled for this trainer.</p>
        <?php else: ?>
        <div class="classes-grid">
          <?php foreach ($classes as $class):
            $cat_key     = $cat_map[strtoupper($class['category'])] ?? 'default';
            $is_full     = (int)$class['enrolled'] >= (int)$class['capacity'];
            $is_enrolled = in_array((int)$class['id'], $enrolled_ids, true);
          ?>
          <article class="class-card <?= $cat_key ?>-card">
            <img src="<?= htmlspecialchars($class['image_path']) ?>" alt="<?= htmlspecialchars($class['category']) ?> class" loading="lazy">
            <span class="tag tag-<?= $cat_key ?>"><?= htmlspecialchars($class['category']) ?></span>
            <h3 class="class-card__name"><?= htmlspecialchars($class['name']) ?></h3>
            <p class="class-card__meta">
              <time><?= htmlspecialchars($class['day']) ?> <?= htmlspecialchars($class['time_start']) ?>–<?= htmlspecialchars($class['time_end']) ?></time>
              <span><?= htmlspecialchars($class['location']) ?></span>
            </p>
            <footer class="class-card__footer">
              <span class="class-card__capacity <?= $is_full ? 'capacity-full' : '' ?>">
                <?= (int)$class['enrolled'] ?> / <?= (int)$class['capacity'] ?> spots
              </span>
              <?php if (!$session->isLoggedIn()): ?>
                <a href="login.php" class="btn btn-ghost btn-sm">Log in to enroll</a>
              <?php elseif ($is_enrolled): ?>
                <form action="../actions/enroll.php" method="POST">
                  <input type="hidden" name="action"     value="cancel">
                  <input type="hidden" name="class_id"   value="<?= (int)$class['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
                  <button type="submit" class="btn btn-cancel btn-sm">Cancel</button>
                </form>
              <?php elseif ($is_full): ?>
                <button type="button" class="btn btn-ghost btn-sm" disabled>Sold out</button>
              <?php else: ?>
                <form action="../actions/enroll.php" method="POST">
                  <input type="hidden" name="action"     value="enroll">
                  <input type="hidden" name="class_id"   value="<?= (int)$class['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
                  <button type="submit" class="btn btn-ghost btn-sm">Enroll</button>
                </form>
              <?php endif; ?>
            </footer>
          </article>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
  <?php render_footer('../'); ?>
</body>
</html>