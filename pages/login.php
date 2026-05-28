<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/users.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/security.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';
require_once __DIR__ . '/../templates/toasts.php';

$session = new Session();
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $email    = sanitize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please fill in all the fields.";
    } elseif (!validate_email($email)) {
        $error = "Invalid email format.";
    } elseif (!check_rate_limit($db, $ip)) {
        $error = "Too many login attempts. Please wait 5 minutes and try again.";
    } else {
        record_login_attempt($db, $ip);
        $user = User::getUserWithPassword($db, $email, $password);

        if ($user !== null) {
          if (isset($user->is_active) && $user->is_active == 0) { 
                $error = "Your account has been deactivated. Please contact support.";
          }
          else {
            session_regenerate_id(true);

            $session->setId($user->id);
            $session->setName($user->name());
            $session->setPhoto($user->photo);

            $stmtAdmin = $db->prepare("SELECT id FROM admins WHERE user_id = :uid");
            $stmtAdmin->execute([':uid' => $user->id]);
            $admin = $stmtAdmin->fetch();

            $stmtTrainer = $db->prepare("SELECT id FROM trainers WHERE user_id = :uid");
            $stmtTrainer->execute([':uid' => $user->id]);
            $trainer = $stmtTrainer->fetch();

            if ($admin) {
                $session->setRole('admin');
                $session->setAdminId((int)$admin['id']); 
            } elseif ($trainer) {
                $session->setRole('trainer');
                $session->setTrainerId((int)$trainer['id']);
            } else {
                $session->setRole('member');
            }

            $session->addMessage('success', 'Welcome back, ' . e($user->firstName) . '!');
            header('Location: ../index.php');
            exit;
          }  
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
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'login', '../'); ?>
  <main>
    <section id="login">
      <form action="login.php" method="POST" novalidate>
        <h1>Log in</h1>
        <?php if (!empty($error)): ?>
          <div class="error-msg"><?= e($error) ?></div>
        <?php endif; ?>
        <label>E-mail
          <input type="email" name="email" required autocomplete="email"
                 value="<?= isset($_POST['email']) ? e(sanitize_email($_POST['email'])) : '' ?>">
        </label>
        <div class="password-input-wrapper">
          <label>Password
            <input type="password" id="password" name="password" required autocomplete="current-password">
          </label>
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