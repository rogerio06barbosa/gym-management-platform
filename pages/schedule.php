<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';
require_once __DIR__ . '/../templates/toasts.php';

$session = new Session();

$filter_category = trim($_GET['category'] ?? '');
$filter_trainer  = (int)($_GET['trainer']  ?? 0);
$filter_day      = trim($_GET['day']       ?? '');
$filter_time     = trim($_GET['time']      ?? '');

$trainers = $db->query("
    SELECT t.id, t.name FROM trainers t
    JOIN User u ON t.user_id = u.UserId
    WHERE u.is_active = 1
    ORDER BY t.name ASC
")->fetchAll();

$where  = [];
$params = [];

if ($filter_category !== '') {
    $where[]             = 'c.category = :category';
    $params[':category'] = strtoupper($filter_category);
}
if ($filter_trainer > 0) {
    $where[]               = 'c.trainer_id = :trainer_id';
    $params[':trainer_id'] = $filter_trainer;
}
if ($filter_day !== '') {
    $where[]      = 'c.day = :day';
    $params[':day'] = $filter_day;
}
if ($filter_time !== '') {
    switch ($filter_time) {
        case 'morning':   $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) < 12"; break;
        case 'afternoon': $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) BETWEEN 12 AND 17"; break;
        case 'evening':   $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) >= 18"; break;
    }
}

$sql = "
    SELECT c.*, t.name AS trainer_name,
           (SELECT COUNT(*) FROM class_waitlist wl WHERE wl.class_id = c.id) AS waitlist_count
    FROM classes c
    LEFT JOIN trainers t ON c.trainer_id = t.id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
    ORDER BY
        CASE c.day
            WHEN 'Mon' THEN 1 WHEN 'Tue' THEN 2 WHEN 'Wed' THEN 3
            WHEN 'Thu' THEN 4 WHEN 'Fri' THEN 5 WHEN 'Sat' THEN 6 WHEN 'Sun' THEN 7
        END, c.time_start ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();

$enrolled_ids  = [];
$waitlist_ids  = [];
if ($session->isLoggedIn()) {
    $estmt = $db->prepare("SELECT class_id FROM class_enrollments WHERE user_id = :uid");
    $estmt->execute([':uid' => $session->getId()]);
    $enrolled_ids = array_column($estmt->fetchAll(), 'class_id');

    $wstmt = $db->prepare("SELECT class_id FROM class_waitlist WHERE user_id = :uid");
    $wstmt->execute([':uid' => $session->getId()]);
    $waitlist_ids = array_column($wstmt->fetchAll(), 'class_id');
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
  <title>Classes — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/badge.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/cards.css" rel="stylesheet">
  <link href="../css/classes.css" rel="stylesheet">
  <link href="../css/filter.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/tag.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'schedule', '../'); ?>

  <main>
    <?php render_toasts($session); ?>

    <section class="classes-container">
      <div class="container">

        <header class="classes-filter">
          <h2>Classes Schedule</h2>
          <form class="filter-form" method="GET" action="schedule.php">
            <div class="filter-selects">
              <select name="category" class="filter-select" onchange="this.form.submit()">
                <option value="">All categories</option>
                <?php foreach (['YOGA','HIIT','SPINNING','PILATES','BOXING','CROSSFIT'] as $cat): ?>
                  <option value="<?= $cat ?>" <?= strtoupper($filter_category) === $cat ? 'selected' : '' ?>>
                    <?= ucfirst(strtolower($cat)) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <select name="trainer" class="filter-select" onchange="this.form.submit()">
                <option value="0">All trainers</option>
                <?php foreach ($trainers as $tr): ?>
                  <option value="<?= (int)$tr['id'] ?>" <?= $filter_trainer === (int)$tr['id'] ? 'selected' : '' ?>>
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

        <p class="classes-count"><?= count($classes) ?> class<?= count($classes) !== 1 ? 'es' : '' ?> found</p>

        <?php if (empty($classes)): ?>
          <p class="empty-state">No classes match your filters. <a href="schedule.php">Clear filters</a></p>
        <?php else: ?>
        <div class="classes-grid">
          <?php foreach ($classes as $class):
            $cat_key      = $cat_map[strtoupper($class['category'])] ?? 'default';
            $is_full      = (int)$class['enrolled'] >= (int)$class['capacity'];
            $is_enrolled  = in_array((int)$class['id'], $enrolled_ids, true);
            $on_waitlist  = in_array((int)$class['id'], $waitlist_ids, true);

            $waitlist_count = (int)$class['waitlist_count'];
          ?>
          <article class="class-card <?= $cat_key ?>-card" data-class-id="<?= (int)$class['id'] ?>">
            <img src="<?= htmlspecialchars($class['image_path']) ?>"
                 alt="<?= htmlspecialchars($class['category']) ?> class" loading="lazy">
            <span class="tag tag-<?= $cat_key ?>"><?= htmlspecialchars($class['category']) ?></span>
            <h3 class="class-card__name"><?= htmlspecialchars($class['name']) ?></h3>
            <p class="class-card__meta">
              <time><?= htmlspecialchars($class['day']) ?> <?= htmlspecialchars($class['time_start']) ?>–<?= htmlspecialchars($class['time_end']) ?></time>
              <span><?= htmlspecialchars($class['location']) ?></span>
            </p>
            <?php if (!empty($class['trainer_name'])): ?>
              <p class="class-card__trainer">
                <a href="trainer.php?id=<?= (int)$class['trainer_id'] ?>"><?= htmlspecialchars($class['trainer_name']) ?></a>
              </p>
            <?php endif; ?>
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

              <?php elseif ($on_waitlist): ?>
                <div class="waitlist-info">
                  <span class="waitlist-badge">Waitlisted</span>
                  <form action="../actions/enroll.php" method="POST">
                    <input type="hidden" name="action"     value="leave_waitlist">
                    <input type="hidden" name="class_id"   value="<?= (int)$class['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
                    <button type="submit" class="btn btn-ghost btn-sm" style="font-size:0.7rem;">Leave</button>
                  </form>
                </div>

              <?php elseif ($is_full): ?>
                <div class="waitlist-info">
                  <?php if ($waitlist_count > 0): ?>
                    <span class="waitlist-count"><?= $waitlist_count ?> waiting</span>
                  <?php endif; ?>
                  <form action="../actions/enroll.php" method="POST">
                    <input type="hidden" name="action"     value="waitlist">
                    <input type="hidden" name="class_id"   value="<?= (int)$class['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
                    <button type="submit" class="btn btn-waitlist btn-sm">Join waitlist</button>
                  </form>
                </div>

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
  <?php render_toasts($session); ?>
  <script src="../js/schedule_live.js" defer></script>
</body>
</html>