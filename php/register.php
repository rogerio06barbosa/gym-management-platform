<?php 
  require_once 'db.php';
  require_once 'users.php'; 
  require_once 'session.php';
  
  $session = new Session();

  $error = '';

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstname'] ?? '');
    $lastName = trim($_POST['lastname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmpassword'] ?? '';

    if ($password !== $confirmPassword) {
      $error = "The passwords don't match. Please, try again.";
    } else {
      $userData = [
        'firstName' => $firstName,
        'lastName'  => $lastName,
        'address'   => '',
        'city'      => '',
        'state'     => '',
        'country'   => '',
        'postalcode'=> '',
        'phone'     => '',
        'email'     => $email
      ];

      if (User::registerUser($db, $userData, $password)) {
        $session->addMessage('success', 'Sign up concluded with success! Do log in to continue.');
        header('Location: login.php');
        exit;
      } else {
        $error = "This email is already registered."; 
      }
    }  
  }
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
<title>Register</title>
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
    <section id="register">
      <form action="register.php" method="POST">
        <h1>Register</h1>
        <?php if (!empty($error)): ?>
          <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <label>
            First name <input type="text" name="firstname" required value="<?php echo isset($_POST['firstname']) ? htmlspecialchars($_POST['firstname']) : ''; ?>">
        </label>
        <label>
            Last name <input type="text" name="lastname" required value="<?php echo isset($_POST['lastname']) ? htmlspecialchars($_POST['lastname']) : ''; ?>">
        </label>
        <label>
            E-mail <input type="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </label>
        <label>
            Password <input type="password" name="password" required>
        </label>
        <label>
            Confirm password <input type="password" name="confirmpassword" required>
        </label>
        <button type="submit">Register</button>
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
