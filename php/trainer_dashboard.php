<?php
require_once 'db.php';
require_once 'session.php';

$session = new Session();

if (!$session->isLoggedIn() || !$session->isTrainer()) {
    $session->addMessage('error', 'Access restricted to trainers.');
    header('Location: login.php');
    exit;
}

$trainer_id = $session->getTrainerId();

$stmt = $db->prepare("SELECT * FROM trainers WHERE id = :id");
$stmt->execute([':id' => $trainer_id]);
$trainer = $stmt->fetch();

$stmt = $db->prepare("
    SELECT id, name, category, day, time_start, time_end, location, enrolled, capacity
    FROM classes
    WHERE trainer_id = :tid
    ORDER BY
        CASE day WHEN 'Mon' THEN 1 WHEN 'Tue' THEN 2 WHEN 'Wed' THEN 3
                 WHEN 'Thu' THEN 4 WHEN 'Fri' THEN 5 WHEN 'Sat' THEN 6 WHEN 'Sun' THEN 7 END,
        time_start ASC
");
$stmt->execute([':tid' => $trainer_id]);
$my_classes = $stmt->fetchAll();

$total_enrolled = array_sum(array_column($my_classes, 'enrolled'));

$total_classes = count($my_classes);

$full_classes = count(array_filter($my_classes, fn($c) => (int)$c['enrolled'] >= (int)$c['capacity']));

function initials(string $name): string {
    $words = explode(' ', trim($name));
    return substr(implode('', array_map(fn($w) => strtoupper(substr($w, 0, 1)), $words)), 0, 3);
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
  <title>Trainer Dashboard — Apex Gym</title>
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
  <link href="../css/trainer_dashboard.css" rel="stylesheet">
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
          <span class="nav-username"><?= htmlspecialchars($session->getName() ?? '') ?></span>
          <a href="logout.php" class="btn btn-ghost">Log out</a>
        </div>
      </div>
    </nav>
  </header>

  <main>

    <section class="dashboard-header">
      <div class="container">
        <div class="dashboard-hero">
          <div class="avatar avatar-xl color-a"><?= htmlspecialchars(initials($trainer['name'])) ?></div>
          <div class="dashboard-hero__text">
            <p class="section-eyebrow">TRAINER DASHBOARD</p>
            <h1>Welcome back, <?= htmlspecialchars(explode(' ', $trainer['name'])[0]) ?></h1>
            <?php if (!empty($trainer['specialization'])): ?>
              <p class="trainer-spec"><?= htmlspecialchars($trainer['specialization']) ?></p>
            <?php endif; ?>
          </div>
        </div>

        <div class="dashboard-stats">
          <div class="stat-card">
            <p class="stat-card__number"><?= $total_classes ?></p>
            <p class="stat-card__label">Classes assigned</p>
          </div>
          <div class="stat-card">
            <p class="stat-card__number"><?= $total_enrolled ?></p>
            <p class="stat-card__label">Members enrolled</p>
          </div>
          <div class="stat-card">
            <p class="stat-card__number"><?= $full_classes ?></p>
            <p class="stat-card__label">Classes full</p>
          </div>
          <div class="stat-card">
            <p class="stat-card__number"><?= number_format((float)($trainer['rating'] ?? 5), 1) ?></p>
            <p class="stat-card__label">Rating</p>
          </div>
        </div>

        <div class="dashboard-actions">
          <a href="trainer_edit.php"   class="dashboard-action-card">
            <span class="action-icon">✏️</span>
            <span class="action-label">Edit profile</span>
            <span class="action-desc">Update bio, specialization & certifications</span>
          </a>
          <a href="trainer_roster.php" class="dashboard-action-card">
            <span class="action-icon">👥</span>
            <span class="action-label">View roster</span>
            <span class="action-desc">See members enrolled in your classes</span>
          </a>
          <a href="trainer.php?id=<?= $trainer_id ?>" class="dashboard-action-card" target="_blank">
            <span class="action-icon">👤</span>
            <span class="action-label">Public profile ↗</span>
            <span class="action-desc">Preview what members see</span>
          </a>
        </div>
      </div>
    </section>

    <section class="dashboard-schedule">
      <div class="container">
        <h2>My Schedule</h2>

        <?php if (empty($my_classes)): ?>
          <p class="empty-state">No classes assigned yet. Contact an admin.</p>
        <?php else: ?>
        <div class="schedule-table-wrapper">
          <table class="schedule-table">
            <thead>
              <tr>
                <th>Class</th>
                <th>Category</th>
                <th>Day</th>
                <th>Time</th>
                <th>Location</th>
                <th>Spots</th>
                <th>Roster</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($my_classes as $c):
                $cat_key  = $cat_map[strtoupper($c['category'])] ?? 'default';
                $pct      = $c['capacity'] > 0 ? round(($c['enrolled'] / $c['capacity']) * 100) : 0;
                $is_full  = (int)$c['enrolled'] >= (int)$c['capacity'];
              ?>
              <tr>
                <td class="schedule-name"><?= htmlspecialchars($c['name']) ?></td>
                <td><span class="tag tag-<?= $cat_key ?>"><?= htmlspecialchars($c['category']) ?></span></td>
                <td><?= htmlspecialchars($c['day']) ?></td>
                <td><?= htmlspecialchars($c['time_start']) ?>–<?= htmlspecialchars($c['time_end']) ?></td>
                <td><?= htmlspecialchars($c['location']) ?></td>
                <td>
                  <div class="capacity-bar-wrap">
                    <div class="capacity-bar">
                      <div class="capacity-bar__fill <?= $is_full ? 'full' : '' ?>"
                           style="width: <?= $pct ?>%"></div>
                    </div>
                    <span class="<?= $is_full ? 'capacity-full' : '' ?>">
                      <?= (int)$c['enrolled'] ?>/<?= (int)$c['capacity'] ?>
                    </span>
                  </div>
                </td>
                <td>
                  <a href="trainer_roster.php?class_id=<?= (int)$c['id'] ?>"
                     class="btn btn-ghost btn-sm">View</a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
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

  <?php foreach ($session->getMessages() as $msg): ?>
    <div id="toast-container">
      <div class="toast-notification toast-<?= htmlspecialchars($msg['type']) ?>">
        <?= htmlspecialchars($msg['text']) ?>
      </div>
    </div>
  <?php endforeach; ?>
  <script>
    setTimeout(() => document.querySelectorAll('.toast-notification').forEach(t => t.remove()), 4000);
  </script>
</body>
</html>