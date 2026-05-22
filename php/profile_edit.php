<?php
require_once 'db.php';
require_once 'users.php';
require_once 'session.php';
require_once 'nav.php';
require_once 'footer.php';

$session = new Session();

if (!$session->isLoggedIn()) {
    $session->addMessage('error', 'Please log in to edit your profile.');
    header('Location: login.php');
    exit;
}

$user = User::getUser($db, $session->getId());

if (!$user) {
    $session->addMessage('error', 'User profile not found.');
    header('Location: ../index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $session->getCsrfToken()) {
        $session->addMessage('error', 'Invalid request.');
        header('Location: profile_edit.php');
        exit;
    }

    $firstName = trim($_POST['firstname'] ?? '');
    $lastName  = trim($_POST['lastname'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmpassword'] ?? '';

    // Field validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($username)) {
        $errors[] = "All profile fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    // Email and Username duplicate checks
    if (!empty($email) && User::emailExistsForOther($db, $email, $user->id)) {
        $errors[] = "This email is already taken by another account.";
    }

    if (!empty($username) && User::usernameExistsForOther($db, $username, $user->id)) {
        $errors[] = "This username is already taken by another account.";
    }

    // Password validation
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        if ($password !== $confirmPassword) {
            $errors[] = "Passwords do not match.";
        }
    }

    if (empty($errors)) {
        // Update user properties
        $user->firstName = $firstName;
        $user->lastName = $lastName;
        $user->email = $email;
        $user->username = $username;

        // Save base details
        $user->save($db);

        // Update password if changed
        if (!empty($password)) {
            $user->changePassword($db, $password);
        }

        // Update name in session
        $session->setName($user->name());

        $session->addMessage('success', 'Profile updated successfully.');
        header('Location: profile.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile — Apex Gym</title>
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
  <link href="../css/trainer_dashboard.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session); ?>

  <main>
    <section class="trainer-edit-section">
      <div class="container container--narrow">
        <a href="profile.php" class="back-link">← Back to profile</a>
        
        <h1 class="page-title">Edit Profile</h1>
        <p class="page-subtitle">Update your personal account details below.</p>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <?php foreach ($errors as $e): ?>
              <p><?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="profile-preview">
          <div class="profile-avatar">
            <?php echo htmlspecialchars(strtoupper(substr($user->firstName, 0, 1) . substr($user->lastName, 0, 1))); ?>
          </div>
          <div class="profile-preview-info">
            <h2 id="preview-fullname"><?= htmlspecialchars($user->name()) ?></h2>
            <span id="preview-username">@<?= htmlspecialchars($user->username) ?></span>
          </div>
        </div>

        <form class="trainer-edit-form" method="POST" action="profile_edit.php">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-field">
              <label for="firstname">First Name</label>
              <input type="text" id="firstname" name="firstname" required
                     value="<?= htmlspecialchars($user->firstName) ?>"
                     oninput="updatePreviewName()">
            </div>

            <div class="form-field">
              <label for="lastname">Last Name</label>
              <input type="text" id="lastname" name="lastname" required
                     value="<?= htmlspecialchars($user->lastName) ?>"
                     oninput="updatePreviewName()">
            </div>
          </div>

          <div class="form-field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required
                   value="<?= htmlspecialchars($user->username ?? '') ?>"
                   oninput="document.getElementById('preview-username').textContent = '@' + this.value">
          </div>

          <div class="form-field">
            <label for="email">E-mail Address</label>
            <input type="email" id="email" name="email" required
                   style="background: var(--card-bg); border: 0.5px solid var(--strong-border); border-radius: var(--small-corner); color: var(--main-text); padding: 0.625rem 0.75rem; font-family: var(--text-font); font-size: 0.9375rem;"
                   value="<?= htmlspecialchars($user->email) ?>">
          </div>

          <hr style="border: 0; border-top: 0.5px solid var(--border); margin: 1.5rem 0;">

          <h2 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.25rem;">Change Password</h2>
          <p class="page-subtitle">Leave empty if you do not want to change your password.</p>

          <div class="form-field">
            <label for="password">New Password</label>
            <input type="password" id="password" name="password" minlength="6"
                   style="background: var(--card-bg); border: 0.5px solid var(--strong-border); border-radius: var(--small-corner); color: var(--main-text); padding: 0.625rem 0.75rem; font-family: var(--text-font); font-size: 0.9375rem;">
          </div>

          <div class="form-field">
            <label for="confirmpassword">Confirm New Password</label>
            <input type="password" id="confirmpassword" name="confirmpassword" minlength="6"
                   style="background: var(--card-bg); border: 0.5px solid var(--strong-border); border-radius: var(--small-corner); color: var(--main-text); padding: 0.625rem 0.75rem; font-family: var(--text-font); font-size: 0.9375rem;">
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary" style="padding: 0.75rem 1.5rem; font-weight: 600; background: #a38754; color: white; border: none; border-radius: var(--small-corner); cursor: pointer;">Save Changes</button>
            <a href="profile.php" class="btn btn-ghost btn-sm" style="color: var(--secondary-text);">Cancel</a>
          </div>
        </form>
      </div>
    </section>
  </main>

  <?php render_footer(); ?>

  <script>
    function updatePreviewName() {
      const first = document.getElementById('firstname').value.trim();
      const last = document.getElementById('lastname').value.trim();
      document.getElementById('preview-fullname').textContent = first + ' ' + last;
    }
  </script>
</body>
</html>
