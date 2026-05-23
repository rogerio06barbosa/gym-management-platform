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
    $firstName       = trim($_POST['firstname']      ?? '');
    $lastName        = trim($_POST['lastname']       ?? '');
    $username        = trim($_POST['username']       ?? '');
    $email           = trim($_POST['email']          ?? '');
    $password        = $_POST['password']            ?? '';
    $confirmPassword = $_POST['confirm_password']     ?? '';

    if ($password !== $confirmPassword) {
        $error = "The passwords don't match. Please try again.";
    } else {
        $userData = [
            'firstName' => $firstName,
            'lastName'  => $lastName,
            'username'  => $username,
            'email'     => $email,
        ];
        if (User::registerUser($db, $userData, $password)) {   
            $stmtUser = $db->prepare("SELECT UserId FROM User WHERE lower(Email) = ?");
            $stmtUser->execute([strtolower($email)]);
            $newUserId = $stmtUser->fetchColumn();

            if ($newUserId) {
                $fullName = trim($firstName . ' ' . $lastName);
                
                $stmtTrainer = $db->prepare("SELECT id FROM trainers WHERE lower(name) = ? AND user_id IS NULL");
                $stmtTrainer->execute([strtolower($fullName)]);
                $trainer = $stmtTrainer->fetch();

                if ($trainer) {
                    $linkStmt = $db->prepare("UPDATE trainers SET user_id = :uid WHERE id = :tid");
                    $linkStmt->execute([
                        ':uid' => (int)$newUserId, 
                        ':tid' => (int)$trainer['id']
                    ]);
                }
            }
         
            $session->addMessage('success', 'Account created! Please log in.');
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
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — Apex Gym</title>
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
  <?php render_nav($session, 'register', '../'); ?>
  <main>
    <section id="register">
      <form action="register.php" method="POST">
        <h1>Register</h1>
        <?php if (!empty($error)): ?>
          <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <label>First name <input type="text" name="firstname" required value="<?= isset($_POST['firstname']) ? htmlspecialchars($_POST['firstname']) : '' ?>"></label>
        <label>Last name  <input type="text" name="lastname"  required value="<?= isset($_POST['lastname'])  ? htmlspecialchars($_POST['lastname'])  : '' ?>"></label>
        <label>Username   <input type="text" name="username"  required value="<?= isset($_POST['username'])  ? htmlspecialchars($_POST['username'])  : '' ?>"></label>
        <label>E-mail     <input type="email" name="email"    required value="<?= isset($_POST['email'])     ? htmlspecialchars($_POST['email'])     : '' ?>"></label>
        <div class="password-input-wrapper">
          <label>Password 
            <input type="password" id="password" name="password" required>
          </label>
          <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password', this)" aria-label="Show password">
            <img src="../content/images/show_password.png" alt="Show" class="eye-icon">
          </button>
        </div>
        <div class="password-input-wrapper">
          <label>Confirm Password 
            <input type="password" id="confirm_password" name="confirm_password" required>
          </label>
          <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('confirm_password', this)" aria-label="Show password">
            <img src="../content/images/show_password.png" alt="Show" class="eye-icon">
          </button>
        </div>
        <button type="submit">Register</button>
      </form>
    </section>
  </main>
  <?php render_footer('../'); ?>
  <?php render_toasts($session); ?>
</body>
</html>