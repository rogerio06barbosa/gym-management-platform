<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/users.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';
require_once __DIR__ . '/../templates/toasts.php';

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
                    User::updatePhoto($db, $session->getId(), 'content/uploads/avatars/' . $file);
                    $session->addMessage('success', 'Photo updated.');
                    header('Location: profile.php'); exit;
                }
            }
        } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_INI_SIZE) {
            $errors[] = "File too large. Max size is 10MB. Make sure php.ini exists.";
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
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'profile', '../'); ?>
  <main>
    <div class="profile-page">

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>

      <?php if ($user): ?>

      <aside class="profile-sidebar">
        <div class="profile-avatar-wrap">
          <div class="profile-avatar">
            <?php if ($user->photo): ?>
              <img src="../<?= htmlspecialchars($user->photo) ?>" alt="Profile Photo" class="profile-avatar-img">
            <?php else: ?>
              <?php echo htmlspecialchars(strtoupper(substr($user->firstName, 0, 1) . substr($user->lastName, 0, 1))); ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="profile-sidebar__info">
          <h2><?php echo htmlspecialchars($user->name()); ?></h2>
          <?php if (!empty($user->username)): ?>
            <span class="profile-username">@<?php echo htmlspecialchars($user->username); ?></span>
          <?php endif; ?>
          <span class="profile-email"><?php echo htmlspecialchars($user->email); ?></span>
          
          <span class="profile-role" style="margin-top: 0.5rem;">
            <?php 
              if (method_exists($session, 'isAdmin') && $session->isAdmin()) {
                  echo '🛡️ Admin';
              } elseif (method_exists($session, 'isTrainer') && $session->isTrainer()) {
                  echo '⚡ Trainer';
              } else {
                  echo '🏋️ Member';
              }
            ?>
          </span>
        </div>

        <?php
        $mem_stmt = $db->prepare("SELECT mp.name FROM user_memberships um JOIN membership_plans mp ON um.plan_id = mp.id WHERE um.user_id = :uid");
        $mem_stmt->execute([':uid' => $session->getId()]);
        $mem = $mem_stmt->fetch();
        ?>
        <?php if ($mem): ?>
          <span class="profile-role" style="background: #271c08; color: #c98a1a; border-color: #c98a1a;">
            <?= htmlspecialchars($mem['name']) ?> Plan
          </span>
        <?php endif; ?>

        <div style="display: flex; flex-direction: column; gap: 0.5rem; width: 100%; margin-top: 1rem;">
          <a href="profile_edit.php" class="btn btn-primary" style="text-align: center; margin-bottom: 1em;">Edit Profile</a>
          <a href="membership.php" class="btn btn-gold" style="text-align: center; margin-bottom: 1em;">Membership</a>
          <?php if (method_exists($session, 'isTrainer') && $session->isTrainer()): ?>
            <a href="trainer_dashboard.php" class="btn btn-ghost" style="text-align: center;">Dashboard</a>
          <?php endif; ?>
        </div>
      </aside>

      <div class="profile-main">
        
        <div class="profile-card">
          <h3 class="profile-card__title">Personal Information</h3>
          <div class="profile-fields">
            <div class="form-field">
              <label>First Name</label>
              <div style="padding: 0.5rem 0.75rem; background: var(--hover-bg); border-radius: var(--small-corner); color: var(--main-text); border: 0.5px solid var(--strong-border); font-size: 0.9375rem;">
                <?php echo htmlspecialchars($user->firstName); ?>
              </div>
            </div>
            <div class="form-field">
              <label>Last Name</label>
              <div style="padding: 0.5rem 0.75rem; background: var(--hover-bg); border-radius: var(--small-corner); color: var(--main-text); border: 0.5px solid var(--strong-border); font-size: 0.9375rem;">
                <?php echo htmlspecialchars($user->lastName); ?>
              </div>
            </div>
            <div class="form-field">
              <label>Username</label>
              <div style="padding: 0.5rem 0.75rem; background: var(--hover-bg); border-radius: var(--small-corner); color: var(--main-text); border: 0.5px solid var(--strong-border); font-size: 0.9375rem;">
                <?php echo !empty($user->username) ? htmlspecialchars($user->username) : '—'; ?>
              </div>
            </div>
            <div class="form-field">
              <label>E-mail</label>
              <div style="padding: 0.5rem 0.75rem; background: var(--hover-bg); border-radius: var(--small-corner); color: var(--main-text); border: 0.5px solid var(--strong-border); font-size: 0.9375rem;">
                <?php echo htmlspecialchars($user->email); ?>
              </div>
            </div>
          </div>
        </div>

        <?php if (!empty($enrolled_classes)): ?>
        <div class="profile-card">
          <h3 class="profile-card__title">My Classes</h3>
          <div class="enrolled-list" style="display: flex; flex-direction: column; gap: 1rem;">
            <?php foreach ($enrolled_classes as $c): 
              $cat = $cat_map[strtoupper($c['category'])] ?? 'default';
            ?>
            <div class="enrolled-item" style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 1rem; border-bottom: 0.5px solid var(--border);">
              <div class="enrolled-item__info" style="display: flex; flex-direction: column; gap: 0.25rem;">
                <span class="tag tag-<?= $cat ?>" style="align-self: flex-start;"><?= htmlspecialchars($c['category']) ?></span>
                <strong style="font-size: 1rem; color: white;"><?= htmlspecialchars($c['name']) ?></strong>
                <span class="enrolled-item__meta" style="font-size: 0.8rem; color: var(--secondary-text);"><?= htmlspecialchars($c['day']) ?> · <?= htmlspecialchars($c['time_start']) ?></span>
              </div>
              <div class="enrolled-item__action" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                <?php if ($c['my_rating']): ?>
                  <span class="stars-display" style="color: #a38754;"><?= str_repeat('★', (int)$c['my_rating']) . str_repeat('☆', 5-(int)$c['my_rating']) ?></span>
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
  <?php render_footer('../'); ?>
  <?php render_toasts($session); ?>
  <script>setTimeout(() => document.querySelectorAll('.alert').forEach(e => e.remove()), 4000);</script>
</body>
</html>