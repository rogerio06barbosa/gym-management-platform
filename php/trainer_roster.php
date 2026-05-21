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

$selected_class_id = (int)($_GET['class_id'] ?? 0);

$stmt = $db->prepare("
    SELECT id, name, day, time_start, time_end, location, enrolled, capacity
    FROM classes
    WHERE trainer_id = :tid
    ORDER BY
        CASE day WHEN 'Mon' THEN 1 WHEN 'Tue' THEN 2 WHEN 'Wed' THEN 3
                 WHEN 'Thu' THEN 4 WHEN 'Fri' THEN 5 WHEN 'Sat' THEN 6 WHEN 'Sun' THEN 7 END,
        time_start ASC
");
$stmt->execute([':tid' => $trainer_id]);
$my_classes = $stmt->fetchAll();

$roster = [];
if ($selected_class_id > 0) {
    $check = $db->prepare("SELECT id FROM classes WHERE id = :cid AND trainer_id = :tid");
    $check->execute([':cid' => $selected_class_id, ':tid' => $trainer_id]);
    if (!$check->fetch()) {
        $session->addMessage('error', 'Class not found.');
        header('Location: trainer_roster.php');
        exit;
    }

    $stmt = $db->prepare("
        SELECT
            u.UserId, u.FirstName, u.LastName, u.Email,
            ce.enrollment_date,
            c.name AS class_name, c.id AS class_id,
            c.day, c.time_start, c.time_end
        FROM class_enrollments ce
        JOIN User u ON ce.user_id = u.UserId
        JOIN classes c ON ce.class_id = c.id
        WHERE ce.class_id = :cid
        ORDER BY u.FirstName ASC, u.LastName ASC
    ");
    $stmt->execute([':cid' => $selected_class_id]);
    $roster = $stmt->fetchAll();
} else {
    $stmt = $db->prepare("
        SELECT
            u.UserId, u.FirstName, u.LastName, u.Email,
            ce.enrollment_date,
            c.name AS class_name, c.id AS class_id,
            c.day, c.time_start, c.time_end
        FROM class_enrollments ce
        JOIN User u ON ce.user_id = u.UserId
        JOIN classes c ON ce.class_id = c.id
        WHERE c.trainer_id = :tid
        ORDER BY c.day ASC, c.time_start ASC, u.FirstName ASC
    ");
    $stmt->execute([':tid' => $trainer_id]);
    $roster = $stmt->fetchAll();
}

$grouped = [];
foreach ($roster as $row) {
    $grouped[$row['class_id']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Class Roster — Apex Gym</title>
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
          <a href="trainer_dashboard.php" class="btn btn-ghost btn-sm">Dashboard</a>
          <a href="logout.php" class="btn btn-ghost">Log out</a>
        </div>
      </div>
    </nav>
  </header>

  <main>
    <section class="roster-section">
      <div class="container">

        <a href="trainer_dashboard.php" class="back-link">← Back to dashboard</a>
        <h1 class="page-title">Class Roster</h1>

        <form class="filter-form" method="GET" action="trainer_roster.php">
          <div class="filter-selects">
            <select name="class_id" class="filter-select" onchange="this.form.submit()">
              <option value="0">All my classes</option>
              <?php foreach ($my_classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>"
                  <?= $selected_class_id === (int)$c['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($c['name']) ?> — <?= htmlspecialchars($c['day']) ?> <?= htmlspecialchars($c['time_start']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>

        <div class="roster-summary">
          <span><?= count($roster) ?> member<?= count($roster) !== 1 ? 's' : '' ?> enrolled</span>
        </div>

        <?php if (empty($roster)): ?>
          <p class="empty-state">No members enrolled yet.</p>
        <?php elseif ($selected_class_id > 0): ?>
          <div class="roster-card">
            <?php $first = $roster[0]; ?>
            <h2 class="roster-class-title">
              <?= htmlspecialchars($first['class_name']) ?>
              <span class="roster-class-meta"><?= htmlspecialchars($first['day']) ?> · <?= htmlspecialchars($first['time_start']) ?>–<?= htmlspecialchars($first['time_end']) ?></span>
            </h2>
            <table class="roster-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Enrolled on</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($roster as $i => $member): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><?= htmlspecialchars($member['FirstName'] . ' ' . $member['LastName']) ?></td>
                  <td><?= htmlspecialchars($member['Email']) ?></td>
                  <td><?= htmlspecialchars(substr($member['enrollment_date'], 0, 10)) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

        <?php else: ?>
          <?php foreach ($my_classes as $c): ?>
            <?php if (!isset($grouped[$c['id']])) continue; ?>
            <div class="roster-card">
              <h2 class="roster-class-title">
                <?= htmlspecialchars($c['name']) ?>
                <span class="roster-class-meta">
                  <?= htmlspecialchars($c['day']) ?> · <?= htmlspecialchars($c['time_start']) ?>–<?= htmlspecialchars($c['time_end']) ?>
                  · <?= (int)$c['enrolled'] ?>/<?= (int)$c['capacity'] ?> spots
                </span>
                <a href="trainer_roster.php?class_id=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">View only</a>
              </h2>
              <table class="roster-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Enrolled on</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($grouped[$c['id']] as $i => $member): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($member['FirstName'] . ' ' . $member['LastName']) ?></td>
                    <td><?= htmlspecialchars($member['Email']) ?></td>
                    <td><?= htmlspecialchars(substr($member['enrollment_date'], 0, 10)) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endforeach; ?>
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