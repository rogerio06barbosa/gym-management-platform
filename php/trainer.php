<?php
require_once 'db.php';
require_once 'session.php';

$session = new Session();

$trainer_id = (int)($_GET['id'] ?? 0);
if ($trainer_id <= 0) {
    header('Location: trainers.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM trainers WHERE id = :id");
$stmt->execute([':id' => $trainer_id]);
$trainer = $stmt->fetch();

if (!$trainer) {
    header('Location: trainers.php');
    exit;
}

$stmt = $db->prepare("
    SELECT * FROM classes
    WHERE trainer_id = :trainer_id
    ORDER BY
        CASE day
            WHEN 'Mon' THEN 1 WHEN 'Tue' THEN 2 WHEN 'Wed' THEN 3
            WHEN 'Thu' THEN 4 WHEN 'Fri' THEN 5 WHEN 'Sat' THEN 6 WHEN 'Sun' THEN 7
        END,
        time_start ASC
");
$stmt->execute([':trainer_id' => $trainer_id]);
$classes = $stmt->fetchAll();

function initials(string $name): string {
    $words = explode(' ', trim($name));
    return substr(implode('', array_map(fn($w) => strtoupper(substr($w, 0, 1)), $words)), 0, 3);
}

function stars(float $rating): string {
    $full  = (int) floor($rating);
    $empty = 5 - $full;
    return str_repeat('★', $full) . str_repeat('☆', $empty);
}

$cat_map = [
    'YOGA'     => 'yoga',
    'HIIT'     => 'hiit',
    'SPINNING' => 'spinning',
    'PILATES'  => 'pilates',
    'BOXING'   => 'boxing',
    'CROSSFIT' => 'crossfit',
];
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($trainer['name']) ?> — Apex Gym</title>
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
          <li><a href="trainers.php">Trainers</a></li>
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

    <section class="trainer-profile" aria-labelledby="trainer-name">
      <div class="container">
        <a href="trainers.php" class="back-link">← All trainers</a>

        <div class="trainer-profile__header">
          <div class="avatar avatar-xl color-a" aria-hidden="true">
            <?= htmlspecialchars(initials($trainer['name'])) ?>
          </div>

          <div class="trainer-profile__meta">
            <h1 id="trainer-name"><?= htmlspecialchars($trainer['name']) ?></h1>

            <?php if (!empty($trainer['specialization'])): ?>
              <p class="trainer-profile__spec"><?= htmlspecialchars($trainer['specialization']) ?></p>
            <?php endif; ?>

            <p class="trainer-profile__rating"
               aria-label="Rating <?= number_format((float)$trainer['rating'], 1) ?> out of 5">
              <span class="stars" aria-hidden="true"><?= stars((float)$trainer['rating']) ?></span>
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
            $cat_key = $cat_map[strtoupper($class['category'])] ?? 'default';
            $is_full = (int)$class['enrolled'] >= (int)$class['capacity'];
          ?>
          <article class="class-card <?= $cat_key ?>-card">
            <img src="<?= htmlspecialchars($class['image_path']) ?>"
                 alt="<?= htmlspecialchars($class['category']) ?> class"
                 loading="lazy">

            <span class="tag tag-<?= $cat_key ?>"><?= htmlspecialchars($class['category']) ?></span>
            <h3 class="class-card__name"><?= htmlspecialchars($class['name']) ?></h3>

            <p class="class-card__meta">
              <time datetime="<?= htmlspecialchars($class['day']) ?>T<?= htmlspecialchars($class['time_start']) ?>">
                <?= htmlspecialchars($class['day']) ?>
                &nbsp;<?= htmlspecialchars($class['time_start']) ?>–<?= htmlspecialchars($class['time_end']) ?>
              </time>
              <span><?= htmlspecialchars($class['location']) ?></span>
            </p>

            <footer class="class-card__footer">
              <span class="class-card__capacity <?= $is_full ? 'capacity-full' : '' ?>">
                <?= (int)$class['enrolled'] ?> / <?= (int)$class['capacity'] ?> spots
              </span>
              <a href="schedule.php?trainer=<?= $trainer_id ?>" class="btn btn-ghost btn-sm">
                <?= $is_full ? 'Sold out' : 'Enroll' ?>
              </a>
            </footer>
          </article>
          <?php endforeach; ?>
        </div>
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