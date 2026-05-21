<?php
  require_once 'db.php';
  require_once 'users.php';
  require_once 'session.php';
  
  $session = new Session();
  
  $error = '';

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
      $error = "Please, fill in all the fields.";
    } else {
      $user = User::getUserWithPassword($db, $email, $password);

      if ($user !== null) {
        $session->setId($user->id);
        $session->setName($user->name());
        $session->addMessage('success', 'Log in successfull.');
        
        header('Location: ../index.php'); 
        exit;
      } else {
          $error = "Invalid e-mail or password.";
      }
    }
  }  
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
<title>Log in</title>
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
          <a href="login.php" class="btn btn-ghost btn-login">Log in</a>
          <a href="register.php" class="btn btn-primary btn-register">Join now</a>
        </div>
      </div>
    </nav>
  </header>
  <main>
    <section id="login">
      <form action="login.php" method="POST">
        <h1>Log in</h1>
        <?php if (!empty($error)): ?>
          <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <label>
            E-mail <input type="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </label>
        <label>
            Password <input type="password" name="password" required>
        </label>
        <button type="submit">Log in</button>
      </form>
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
