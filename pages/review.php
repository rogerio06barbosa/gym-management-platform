<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';
require_once __DIR__ . '/../templates/toasts.php';

$session = new Session();
if (!$session->isLoggedIn()) { header('Location: login.php'); exit; }

$class_id = (int)($_GET['class_id'] ?? 0);
$user_id  = $session->getId();

if ($class_id <= 0) { header('Location: profile.php'); exit; }

$check = $db->prepare("SELECT 1 FROM class_enrollments WHERE user_id = :u AND class_id = :c");
$check->execute([':u' => $user_id, ':c' => $class_id]);
if (!$check->fetch()) {
    $session->addMessage('error', 'You must be enrolled to review this class.');
    header('Location: profile.php'); exit;
}

$stmt = $db->prepare("SELECT * FROM classes WHERE id = :id");
$stmt->execute([':id' => $class_id]);
$class = $stmt->fetch();
if (!$class) { header('Location: profile.php'); exit; }

$stmt = $db->prepare("SELECT * FROM reviews WHERE user_id = :u AND class_id = :c");
$stmt->execute([':u' => $user_id, ':c' => $class_id]);
$existing = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $session->getCsrfToken()) {
        $session->addMessage('error', 'Invalid request.');
        header('Location: profile.php'); exit;
    }

    $rating  = (int)($_POST['rating']  ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $errors[] = "Please select a rating between 1 and 5.";
    } else {
        if ($existing) {
            $db->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE user_id = ? AND class_id = ?")
               ->execute([$rating, $comment, $user_id, $class_id]);
            $session->addMessage('success', 'Review updated!');
        } else {
            $db->prepare("INSERT INTO reviews (user_id, class_id, rating, comment) VALUES (?, ?, ?, ?)")
               ->execute([$user_id, $class_id, $rating, $comment]);
            $session->addMessage('success', 'Review submitted!');
        }

        if (!empty($class['trainer_id'])) {
            $db->prepare("
                UPDATE trainers
                SET rating = (
                    SELECT ROUND(AVG(r.rating), 1)
                    FROM reviews r
                    JOIN classes c ON r.class_id = c.id
                    WHERE c.trainer_id = ?
                )
                WHERE id = ?
            ")->execute([$class['trainer_id'], $class['trainer_id']]);
        }

        header('Location: profile.php'); exit;
    }
}

$cat_map = ['YOGA'=>'yoga','HIIT'=>'hiit','SPINNING'=>'spinning','PILATES'=>'pilates','BOXING'=>'boxing','CROSSFIT'=>'crossfit'];
$cat = $cat_map[strtoupper($class['category'])] ?? 'default';
$selected_rating = (int)($_POST['rating'] ?? ($existing['rating'] ?? 0));
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Review — <?= htmlspecialchars($class['name']) ?></title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/profile.css" rel="stylesheet">
  <link href="../css/tag.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'review', '../'); ?>
  <main>
    <section class="review-section">
      <div class="container container--narrow">

        <a href="profile.php" class="back-link">← Back to profile</a>
        <h1 class="page-title"><?= $existing ? 'Edit Review' : 'Leave a Review' ?></h1>

        <div class="review-class-info">
          <span class="tag tag-<?= $cat ?>"><?= htmlspecialchars($class['category']) ?></span>
          <strong><?= htmlspecialchars($class['name']) ?></strong>
          <span><?= htmlspecialchars($class['day']) ?> · <?= htmlspecialchars($class['time_start']) ?>–<?= htmlspecialchars($class['time_end']) ?></span>
        </div>

        <?php foreach ($errors as $e): ?>
          <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <form action="review.php?class_id=<?= $class_id ?>" method="POST" class="review-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">

          <div class="form-field">
            <label>Rating</label>
            <div class="star-picker" id="star-picker">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <button type="button" class="star-btn <?= $i <= $selected_rating ? 'active' : '' ?>"
                        data-value="<?= $i ?>" aria-label="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">★</button>
              <?php endfor; ?>
            </div>
            <input type="hidden" name="rating" id="rating-input" value="<?= $selected_rating ?>">
          </div>

          <div class="form-field">
            <label for="comment">Comment <span class="field-hint">(optional)</span></label>
            <textarea id="comment" name="comment" rows="4" maxlength="500"
                      placeholder="Share your experience..."><?= htmlspecialchars($existing['comment'] ?? '') ?></textarea>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary">
              <?= $existing ? 'Update review' : 'Submit review' ?>
            </button>
            <a href="profile.php" class="btn btn-ghost">Cancel</a>
          </div>
        </form>

      </div>
    </section>
  </main>
  <?php render_footer('../'); ?>

  <script>
    const stars   = document.querySelectorAll('.star-btn');
    const input   = document.getElementById('rating-input');

    stars.forEach(btn => {
      btn.addEventListener('click', () => {
        const val = parseInt(btn.dataset.value);
        input.value = val;
        stars.forEach(s => s.classList.toggle('active', parseInt(s.dataset.value) <= val));
      });
      btn.addEventListener('mouseenter', () => {
        const val = parseInt(btn.dataset.value);
        stars.forEach(s => s.classList.toggle('hover', parseInt(s.dataset.value) <= val));
      });
      btn.addEventListener('mouseleave', () => {
        stars.forEach(s => s.classList.remove('hover'));
      });
    });
  </script>
</body>
</html>