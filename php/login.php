<?php
require_once 'db.php';
require_once 'users.php';
require_once 'session.php';
require_once 'nav.php';
require_once 'footer.php';
require_once 'toasts.php';

$session = new Session();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  if (empty($email) || empty($password)) {
    $error = "Please fill in all the fields.";
  } else {
    $user = User::getUserWithPassword($db, $email, $password);
    if ($user !== null) {
      $session->setId($user->id);
      $session->setName($user->name());

      $session->setPhoto($user->photo);

      $stmt = $db->prepare("SELECT id FROM trainers WHERE user_id = :uid");
      $stmt->execute([':uid' => $user->id]);
      $trainer = $stmt->fetch();

      if ($trainer) {
        $session->setRole('trainer');
        $session->setTrainerId((int) $trainer['id']);
      } else {
        $session->setRole('member');
      }

      $session->addMessage('success', 'Welcome back, ' . htmlspecialchars($user->firstName) . '!');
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
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Log in — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/trainers.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
  <script src="../js/password.js" defer></script>
</head>

<body>
  <?php render_nav($session, 'login', '../'); ?>
  <main>
    <section id="login">
      <form action="login.php" method="POST">
        <h1>Log in</h1>
        <?php if (!empty($error)): ?>
          <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <label>E-mail <input type="email" name="email" required
            value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"></label>
        <div class="password-input-wrapper">
        <label>Password <input type="password" id="password" name="password" required></label>
          <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password', this)" aria-label="Show password">
            <img src="../content/images/show_password.png" alt="Show" class="eye-icon">
          </button>
        </div>
        <button type="submit">Log in</button>
      </form>
    </section>
  </main>
  <?php render_footer('../'); ?>
  <?php render_toasts($session); ?>
</body>

</html>