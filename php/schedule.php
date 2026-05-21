<?php
require_once 'db.php';
require_once 'session.php';

$session = new Session();

$filter_category = trim($_GET['category'] ?? '');
$filter_trainer  = (int)($_GET['trainer']  ?? 0);
$filter_day      = trim($_GET['day']       ?? '');
$filter_time     = trim($_GET['time']      ?? '');
$trainers = $db->query("SELECT id, name FROM trainers ORDER BY name ASC")->fetchAll();

$where  = [];
$params = [];

if ($filter_category !== '') {
    $where[]              = 'c.category = :category';
    $params[':category']  = strtoupper($filter_category);
}
if ($filter_trainer > 0) {
    $where[]             = 'c.trainer_id = :trainer_id';
    $params[':trainer_id'] = $filter_trainer;
}
if ($filter_day !== '') {
    $where[]           = 'c.day = :day';
    $params[':day']    = $filter_day;
}
if ($filter_time !== '') {
    switch ($filter_time) {
        case 'morning':   $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) < 12";  break;
        case 'afternoon': $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) BETWEEN 12 AND 17"; break;
        case 'evening':   $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) >= 18"; break;
    }
}

$sql = "
    SELECT c.*, t.name AS trainer_name
    FROM classes c
    LEFT JOIN trainers t ON c.trainer_id = t.id
" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
    ORDER BY 
        CASE c.day
            WHEN 'Mon' THEN 1 WHEN 'Tue' THEN 2 WHEN 'Wed' THEN 3
            WHEN 'Thu' THEN 4 WHEN 'Fri' THEN 5 WHEN 'Sat' THEN 6 WHEN 'Sun' THEN 7
        END,
        c.time_start ASC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();

$enrolled_ids = [];
if ($session->isLoggedIn()) {
    $uid  = $session->getId();
    $estmt = $db->prepare("SELECT class_id FROM class_enrollments WHERE user_id = :uid");
    $estmt->execute([':uid' => $uid]);
    $enrolled_ids = array_column($estmt->fetchAll(), 'class_id');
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
  <title>Classes — Apex Gym</title>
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
          <li><a href="schedule.php" aria-current="page">Classes</a></li>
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
    <?php foreach ($session->getMessages() as $msg): ?>
      <div class="alert alert-<?= htmlspecialchars($msg['type']) ?>">
        <?= htmlspecialchars($msg['text']) ?>
      </div>
    <?php endforeach; ?>

    <section class="classes-container">
      <div class="container">

        <header class="classes-filter">
          <h2>Classes Schedule</h2>
          <form class="filter-form" method="GET" action="schedule.php" id="filter-form">
            <div class="filter-selects">

              <select name="category" class="filter-select" onchange="this.form.submit()">
                <option value="">All categories</option>
                <?php foreach (['YOGA','HIIT','SPINNING','PILATES','BOXING','CROSSFIT'] as $cat): ?>
                  <option value="<?= $cat ?>"
                    <?= strtoupper($filter_category) === $cat ? 'selected' : '' ?>>
                    <?= ucfirst(strtolower($cat)) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <select name="trainer" class="filter-select" onchange="this.form.submit()">
                <option value="0">All trainers</option>
                <?php foreach ($trainers as $tr): ?>
                  <option value="<?= (int)$tr['id'] ?>"
                    <?= $filter_trainer === (int)$tr['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tr['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <select name="day" class="filter-select" onchange="this.form.submit()">
                <option value="">All days</option>
                <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
                  <option value="<?= $d ?>" <?= $filter_day === $d ? 'selected' : '' ?>><?= $d ?></option>
                <?php endforeach; ?>
              </select>

              <select name="time" class="filter-select" onchange="this.form.submit()">
                <option value="">Any time</option>
                <option value="morning"   <?= $filter_time === 'morning'   ? 'selected' : '' ?>>Morning (before 12:00)</option>
                <option value="afternoon" <?= $filter_time === 'afternoon' ? 'selected' : '' ?>>Afternoon (12:00–18:00)</option>
                <option value="evening"   <?= $filter_time === 'evening'   ? 'selected' : '' ?>>Evening (after 18:00)</option>
              </select>

              <?php if ($filter_category || $filter_trainer || $filter_day || $filter_time): ?>
                <a href="schedule.php" class="btn btn-ghost btn-sm">Clear filters</a>
              <?php endif; ?>

            </div>
          </form>
        </header>

        <p class="classes-count">
          <?= count($classes) ?> class<?= count($classes) !== 1 ? 'es' : '' ?> found
        </p>

        <?php if (empty($classes)): ?>
          <p class="empty-state">No classes match your filters. <a href="schedule.php">Clear filters</a></p>
        <?php else: ?>
        <div class="classes-grid">
          <?php foreach ($classes as $class):
            $cat_key   = $cat_map[strtoupper($class['category'])] ?? 'default';
            $is_full   = (int)$class['enrolled'] >= (int)$class['capacity'];
            $is_enrolled = in_array((int)$class['id'], $enrolled_ids, true);
          ?>
          <article class="class-card <?= $cat_key ?>-card" data-category="<?= htmlspecialchars($class['category']) ?>">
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

            <?php if (!empty($class['trainer_name'])): ?>
            <p class="class-card__trainer">
              <a href="trainer.php?id=<?= (int)$class['trainer_id'] ?>">
                <?= htmlspecialchars($class['trainer_name']) ?>
              </a>
            </p>
            <?php endif; ?>

            <footer class="class-card__footer">
              <span class="class-card__capacity <?= $is_full ? 'capacity-full' : '' ?>">
                <?= (int)$class['enrolled'] ?> / <?= (int)$class['capacity'] ?> spots
              </span>

              <?php if (!$session->isLoggedIn()): ?>
                <a href="login.php" class="btn btn-ghost btn-enroll btn-sm">Log in to enroll</a>

              <?php elseif ($is_enrolled): ?>
                <form action="enroll.php" method="POST">
                  <input type="hidden" name="action"   value="cancel">
                  <input type="hidden" name="class_id" value="<?= (int)$class['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                  <button type="submit" class="btn btn-cancel btn-sm">Cancel</button>
                </form>

              <?php elseif ($is_full): ?>
                <button type="button" class="btn btn-ghost btn-enroll btn-sm" disabled>Sold out</button>

              <?php else: ?>
                <form action="enroll.php" method="POST">
                  <input type="hidden" name="action"   value="enroll">
                  <input type="hidden" name="class_id" value="<?= (int)$class['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                  <button type="submit" class="btn btn-ghost btn-enroll btn-sm">Enroll</button>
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

  <script>
    setTimeout(() => {
      document.querySelectorAll('.alert').forEach(el => el.remove());
    }, 4000);
  </script>
</body>
</html>