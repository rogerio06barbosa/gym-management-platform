<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/database/db.php';
require_once __DIR__ . '/utils/session.php';
require_once __DIR__ . '/templates/nav.php';
require_once __DIR__ . '/templates/footer.php';

$session = new Session();

$stmt = $db->prepare("SELECT * FROM classes ORDER BY id ASC LIMIT 4");
$stmt->execute();
$upcoming_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("
    SELECT t.*, u.Photo_path AS user_photo
    FROM trainers t
    LEFT JOIN User u ON t.user_id = u.UserId
    ORDER BY t.id ASC
");
$stmt->execute();
$trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_classes = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$total_trainers = $db->query("SELECT COUNT(*) FROM trainers")->fetchColumn();
$total_equipment = $db->query("SELECT COUNT(*) FROM equipment WHERE status = 'available'")->fetchColumn();

function category_class(string $category): string {
    $map = [
        'YOGA'     => 'yoga',
        'HIIT'     => 'hiit',
        'SPINNING' => 'spinning',
        'PILATES'  => 'pilates',
        'BOXING'   => 'boxing',
        'CROSSFIT' => 'crossfit',
    ];
    return $map[strtoupper($category)] ?? 'default';
}

function trainer_color(int $index): string {
    $colors = ['color-a', 'color-b', 'color-c', 'color-d'];
    return $colors[$index % 4];
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Apex Gym — Train smarter. Move better.</title>
  <link href="css/base.css" rel="stylesheet">
  <link href="css/badge.css" rel="stylesheet">
  <link href="css/buttons.css" rel="stylesheet">
  <link href="css/cards.css" rel="stylesheet">
  <link href="css/classes.css" rel="stylesheet">
  <link href="css/filter.css" rel="stylesheet">
  <link href="css/footer.css" rel="stylesheet">
  <link href="css/forms.css" rel="stylesheet">
  <link href="css/hero.css" rel="stylesheet">
  <link href="css/menu.css" rel="stylesheet">
  <link href="css/nav.css" rel="stylesheet">
  <link href="css/profile.css" rel="stylesheet">
  <link href="css/rating.css" rel="stylesheet">
  <link href="css/stats.css" rel="stylesheet">
  <link href="css/tag.css" rel="stylesheet">
  <link href="css/trainers.css" rel="stylesheet">
  <link href="css/responsive.css" rel="stylesheet">
  <link href="css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, '', ''); ?>

  <main>
    <section class="hero" aria-labelledby="hero-heading">
      <div class="container">
        <p class="top-badge">GYM MANAGEMENT PLATFORM</p>
        <h1 class="hero__title" id="hero-heading">
          Train <strong>smarter.</strong><br>Move <strong>better.</strong>
        </h1>
        <p class="hero__subtitle">
          Browse fitness classes, check equipment availability, and book personal trainers — all in one place.
        </p>
        <div class="hero__actions">
          <?php if (!$session->isLoggedIn()): ?>
            <a href="pages/register.php" class="btn btn-primary btn-lg">Get started</a>
          <?php endif; ?>
          <a href="pages/schedule.php" class="btn btn-ghost btn-lg">Browse classes</a>
        </div>
      </div>
    </section>

    <section class="stats-bar" aria-label="Gym statistics">
      <div class="container">
        <div class="stat-card">
          <p class="stat-card__number"><?= htmlspecialchars((string)$total_classes) ?></p>
          <p class="stat-card__label">Classes this week</p>
        </div>
        <div class="stat-card">
          <p class="stat-card__number"><?= htmlspecialchars((string)$total_trainers) ?></p>
          <p class="stat-card__label">Active trainers</p>
        </div>
        <div class="stat-card">
          <p class="stat-card__number"><?= htmlspecialchars((string)$total_equipment) ?></p>
          <p class="stat-card__label">Equipment available</p>
        </div>
      </div>
    </section>

    <section class="classes-section" aria-labelledby="classes-heading">
      <div class="container">

        <h2 id="classes-heading">Upcoming classes</h2>
        <a href="pages/schedule.php" class="btn btn-ghost btn-sm">View full schedule</a>

        <?php if (empty($upcoming_classes)): ?>
          <p class="empty-state">No classes scheduled at the moment.</p>
        <?php else: ?>
          <ul class="classes-grid">
            <?php foreach ($upcoming_classes as $class):
              $cat = category_class($class['category']);
            ?>
            <li>
              <div class="class-card <?= $cat ?>-card">
                <span class="tag tag-<?= $cat ?>">
                  <?= htmlspecialchars($class['category']) ?>
                </span>
                <h3><?= htmlspecialchars($class['name']) ?></h3>
                <p>
                  <?= htmlspecialchars($class['day']) ?>
                  <?= htmlspecialchars($class['time_start']) ?>
                  · <?= htmlspecialchars($class['location']) ?>
                </p>
                <p><?= (int)$class['enrolled'] ?> / <?= (int)$class['capacity'] ?> spots</p>
                <a href="pages/schedule.php?category=<?= urlencode($class['category']) ?>&day=<?= urlencode($class['day']) ?>" class="small-button">Enroll</a>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

      </div>
    </section>

    <section class="trainers-section" aria-labelledby="trainers-heading">
      <div class="container">

        <h2 id="trainers-heading">Meet the trainers</h2>

        <?php if (empty($trainers)): ?>
          <p class="empty-state">No trainers found.</p>
        <?php else: ?>
          <ul class="trainers-list">
            <?php foreach ($trainers as $index => $trainer):
              $color = trainer_color($index);
              $words    = explode(' ', trim($trainer['name']));
              $initials = implode('', array_map(fn($w) => strtoupper(substr($w, 0, 1)), $words));
              $initials = substr($initials, 0, 3); 
            ?>
            <li>
              <div class="trainer-card">
                <div class="trainer-avatar-wrap">
                  <?php if (!empty($trainer['user_photo'])): ?>
                    <img src="<?= htmlspecialchars($trainer['user_photo']) ?>"
                         alt="<?= htmlspecialchars($trainer['name']) ?>"
                         class="trainer-avatar-img">
                  <?php else: ?>
                    <div class="profile-picture <?= $color ?>">
                      <?= htmlspecialchars($initials) ?>
                    </div>
                  <?php endif; ?>
                </div>
                <h3><?= htmlspecialchars($trainer['name']) ?></h3>
                <p><?= htmlspecialchars($trainer['specialization'] ?? '') ?></p>
                <p class="rating <?= $color ?>">
                  <?= str_repeat('★', (int)round($trainer['rating'] ?? 5)) ?>
                  <?= number_format((float)($trainer['rating'] ?? 5), 1) ?>
                </p>
                <a href="pages/trainer.php?id=<?= (int)$trainer['id'] ?>">View profile</a>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

      </div>
    </section>
  </main>
  
  <?php render_footer(); ?>

  <?php if (!empty($session->getMessages())): ?>
    <div id="toast-container">
      <?php foreach ($session->getMessages() as $msg): ?>
        <div class="toast-notification toast-<?= htmlspecialchars($msg['type']) ?>">
          <?= htmlspecialchars($msg['text']) ?>
        </div>
      <?php endforeach; ?>
    </div>
    <script>
      setTimeout(() => {
        document.querySelectorAll('.toast-notification').forEach(t => t.remove());
      }, 4000);
    </script>
  <?php endif; ?>
</body>
</html>