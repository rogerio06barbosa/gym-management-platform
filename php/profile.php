<?php
  require_once 'db.php';
  require_once 'users.php';
  require_once 'session.php';
  require_once 'nav.php';
  require_once 'footer.php';

  $session = new Session();

  if (!$session->isLoggedIn()) {
    header('Location: ../index.php');
    exit;
  }

  $user = User::getUser($db, $session->getId());
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <title>Profile</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
  <?php render_nav($session); ?>

  <main>
    <section id="profile">
      <div class="container">
        <h1>My Account</h1>

        <?php if ($user): ?>
        <div class="profile-card">

          <div class="profile-header">
            <div class="profile-avatar">
              <?php if ($user->photo): ?>
                <img src="../<?= htmlspecialchars($user->photo) ?>" alt="Profile Photo">
              <?php else: ?>
                <?php echo htmlspecialchars(strtoupper(substr($user->firstName, 0, 1) . substr($user->lastName, 0, 1))); ?>
              <?php endif; ?>
            </div>
            <div class="profile-name">
              <h2><?php echo htmlspecialchars($user->name()); ?></h2>
              <?php if (!empty($user->username)): ?>
                <span class="profile-username">@<?php echo htmlspecialchars($user->username); ?></span>
              <?php endif; ?>
            </div>
          </div>

          <div class="profile-info">
            <div class="profile-info__group">
              <h3>Personal Information</h3>
              <dl class="profile-info__list">
                <div class="profile-info__item">
                  <dt>First Name</dt>
                  <dd><?php echo htmlspecialchars($user->firstName); ?></dd>
                </div>
                <div class="profile-info__item">
                  <dt>Last Name</dt>
                  <dd><?php echo htmlspecialchars($user->lastName); ?></dd>
                </div>
                <div class="profile-info__item">
                  <dt>Username</dt>
                  <dd><?php echo !empty($user->username) ? htmlspecialchars($user->username) : '—'; ?></dd>
                </div>
                <div class="profile-info__item">
                  <dt>E-mail</dt>
                  <dd><?php echo htmlspecialchars($user->email); ?></dd>
                </div>
              </dl>
            </div>
          </div>

          <div class="profile-actions" style="margin-top: 2rem; display: flex; justify-content: flex-end;">
            <a href="profile_edit.php" class="btn btn-primary" style="padding: 0.75rem 1.5rem; font-weight: 600; text-align: center;">Edit Profile</a>
          </div>

        </div>
        <?php else: ?>
          <p>Could not load account information.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <?php render_footer(); ?>

  <?php if (isset($session) && !empty($session->getMessages())): ?>
  <div id="toast-container">
    <?php foreach ($session->getMessages() as $msg): ?>
      <div class="toast-notification toast-<?php echo htmlspecialchars($msg['type']); ?>">
        <?php echo htmlspecialchars($msg['text']); ?>
      </div>
    <?php endforeach; ?>
  </div>

  <script>
    setTimeout(() => {
      const toasts = document.querySelectorAll('.toast-notification');
      toasts.forEach(toast => toast.remove());
    }, 4000);
  </script>
  <?php endif; ?>
</body>
</html>
