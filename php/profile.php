<?php
require_once 'db.php';
require_once 'users.php';
require_once 'session.php';
require_once 'nav.php';
require_once 'footer.php';
require_once 'toasts.php';

$session = new Session();
if (!$session->isLoggedIn()) { header('Location: login.php'); exit; }

$user   = User::getUser($db, $session->getId());
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $session->getCsrfToken()) {
        $session->addMessage('error', 'Invalid request.');
        header('Location: profile.php'); exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $firstName = trim($_POST['firstname'] ?? '');
        $lastName  = trim($_POST['lastname']  ?? '');
        $username  = trim($_POST['username']  ?? '');
        if (empty($firstName) || empty($lastName)) {
            $errors[] = "First and last name are required.";
        } else {
            User::updateProfile($db, $session->getId(), $firstName, $lastName, $username);
            $session->setName($firstName . ' ' . $lastName);
            $session->addMessage('success', 'Profile updated.');
            header('Location: profile.php'); exit;
        }
    }

    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!User::verifyPassword($db, $session->getId(), $current)) {
            $errors[] = "Current password is incorrect.";
        } elseif (strlen($new) < 6) {
            $errors[] = "New password must be at least 6 characters.";
        } elseif ($new !== $confirm) {
            $errors[] = "New passwords don't match.";
        } else {
            User::updatePassword($db, $session->getId(), $new);
            $session->addMessage('success', 'Password changed.');
            header('Location: profile.php'); exit;
        }
    }

    if ($action === 'photo') {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
            $mime    = mime_content_type($_FILES['photo']['tmp_name']);
            if (!in_array($mime, $allowed)) {
                $errors[] = "Only JPG, PNG, WEBP or GIF allowed.";
            } else {
                $dir = __DIR__ . '/../content/uploads/avatars/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $file = 'user_' . $session->getId() . '_' . time() . '.jpg';

                // Resize to 300x300 using GD
                $src = imagecreatefromstring(file_get_contents($_FILES['photo']['tmp_name']));
                if ($src === false) {
                    $errors[] = "Could not process image.";
                } else {
                    $w = imagesx($src); $h = imagesy($src);
                    $size = min($w, $h);
                    $cx = (int)(($w - $size) / 2); $cy = (int)(($h - $size) / 2);
                    $out = imagecreatetruecolor(300, 300);
                    imagecopyresampled($out, $src, 0, 0, $cx, $cy, 300, 300, $size, $size);
                    imagejpeg($out, $dir . $file, 85);
                    imagedestroy($src); imagedestroy($out);
                    User::updatePhoto($db, $session->getId(), '../content/uploads/avatars/' . $file);
                    $session->addMessage('success', 'Photo updated.');
                    header('Location: profile.php'); exit;
                }
            }
        } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_INI_SIZE) {
            $errors[] = "File too large. Max size is 10MB. Make sure php/. user.ini exists.";
        } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $errors[] = "Upload error. Please try again.";
        }
    }

    $user = User::getUser($db, $session->getId());
}

$enrolled_stmt = $db->prepare("
    SELECT c.id, c.name, c.category, c.day, c.time_start,
           r.rating AS my_rating, r.comment AS my_comment
    FROM class_enrollments ce
    JOIN classes c ON ce.class_id = c.id
    LEFT JOIN reviews r ON r.class_id = c.id AND r.user_id = :uid
    WHERE ce.user_id = :uid2
    ORDER BY c.day, c.time_start
");
$enrolled_stmt->execute([':uid' => $session->getId(), ':uid2' => $session->getId()]);
$enrolled_classes = $enrolled_stmt->fetchAll();

$cat_map = ['YOGA'=>'yoga','HIIT'=>'hiit','SPINNING'=>'spinning','PILATES'=>'pilates','BOXING'=>'boxing','CROSSFIT'=>'crossfit'];
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/profile.css" rel="stylesheet">
  <link href="../css/tag.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session); ?>
  <main>
    <div class="profile-page">

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>

      <?php if ($user): ?>

      <!-- Left column: avatar + quick info -->
      <aside class="profile-sidebar">
        <div class="profile-avatar-wrap">
          <?php if (!empty($user->photo_path)): ?>
            <img src="<?= htmlspecialchars($user->photo_path) ?>" alt="Profile photo" class="profile-avatar-img">
          <?php else: ?>
            <div class="profile-avatar"><?= htmlspecialchars($user->initials()) ?></div>
          <?php endif; ?>
        </div>

        <form action="profile.php" method="POST" enctype="multipart/form-data" class="photo-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
          <input type="hidden" name="action" value="photo">
          <label class="btn btn-ghost btn-sm photo-label">
            📷 Change photo
            <input type="file" name="photo" accept="image/*" onchange="this.form.submit()" class="sr-only">
          </label>
        </form>

        <div class="profile-sidebar__info">
          <h2><?= htmlspecialchars($user->name()) ?></h2>
          <?php if (!empty($user->username)): ?>
            <span class="profile-username">@<?= htmlspecialchars($user->username) ?></span>
          <?php endif; ?>
          <span class="profile-role"><?= $session->isTrainer() ? '⚡ Trainer' : '🏋️ Member' ?></span>
          <span class="profile-email"><?= htmlspecialchars($user->email) ?></span>
        </div>

        <?php if ($session->isTrainer()): ?>
          <a href="trainer_dashboard.php" class="btn btn-gold btn-sm" style="width:100%;text-align:center;margin-top:0.5rem;">
            Go to Dashboard
          </a>
        <?php endif; ?>
      </aside>

      <!-- Right column: forms + classes -->
      <div class="profile-main">

        <div class="profile-card">
          <h3 class="profile-card__title">Personal Information</h3>
          <form action="profile.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
            <input type="hidden" name="action" value="profile">
            <div class="profile-fields">
              <div class="form-field">
                <label for="firstname">First name</label>
                <input type="text" id="firstname" name="firstname" required value="<?= htmlspecialchars($user->firstName) ?>">
              </div>
              <div class="form-field">
                <label for="lastname">Last name</label>
                <input type="text" id="lastname" name="lastname" required value="<?= htmlspecialchars($user->lastName) ?>">
              </div>
              <div class="form-field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($user->username ?? '') ?>">
              </div>
              <div class="form-field">
                <label>Email</label>
                <input type="email" value="<?= htmlspecialchars($user->email) ?>" disabled>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Save changes</button>
          </form>
        </div>

        <div class="profile-card">
          <h3 class="profile-card__title">Change Password</h3>
          <form action="profile.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
            <input type="hidden" name="action" value="password">
            <div class="profile-fields">
              <div class="form-field">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" required>
              </div>
              <div class="form-field">
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" required minlength="6">
              </div>
              <div class="form-field form-field--full">
                <label for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Change password</button>
          </form>
        </div>

        <?php if (!empty($enrolled_classes)): ?>
        <div class="profile-card">
          <h3 class="profile-card__title">My Classes</h3>
          <div class="enrolled-list">
            <?php foreach ($enrolled_classes as $c):
              $cat = $cat_map[strtoupper($c['category'])] ?? 'default';
            ?>
            <div class="enrolled-item">
              <div class="enrolled-item__info">
                <span class="tag tag-<?= $cat ?>"><?= htmlspecialchars($c['category']) ?></span>
                <strong><?= htmlspecialchars($c['name']) ?></strong>
                <span class="enrolled-item__meta"><?= htmlspecialchars($c['day']) ?> · <?= htmlspecialchars($c['time_start']) ?></span>
              </div>
              <div class="enrolled-item__action">
                <?php if ($c['my_rating']): ?>
                  <span class="stars-display"><?= str_repeat('★', (int)$c['my_rating']) . str_repeat('☆', 5-(int)$c['my_rating']) ?></span>
                  <a href="review.php?class_id=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                <?php else: ?>
                  <a href="review.php?class_id=<?= (int)$c['id'] ?>" class="btn btn-gold btn-sm">Leave review</a>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

      </div>
      <?php endif; ?>
    </div>
  </main>
  <?php render_footer(); ?>
  <?php render_toasts($session); ?>
  <script>setTimeout(() => document.querySelectorAll('.alert').forEach(e => e.remove()), 4000);</script>
</body>
</html>