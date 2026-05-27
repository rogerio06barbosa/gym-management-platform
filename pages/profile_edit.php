<?php
require_once __DIR__ . '/../php/db.php';
require_once __DIR__ . '/../utils/users.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';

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
    $currentPassword = $_POST['current_password'] ?? '';
    $password  = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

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

    // Password validation (with Current Password check)
    if (!empty($password)) {
        if (empty($currentPassword)) {
            $errors[] = "You must enter your current password to set a new one.";
        } elseif (!User::verifyPassword($db, $user->id, $currentPassword)) {
            $errors[] = "Current password is incorrect.";
        } elseif (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        } elseif ($password !== $confirmPassword) {
            $errors[] = "Passwords do not match.";
        }
    }

    // Photo upload and removal logic
    $photoPath = $user->photo;

    // Check if user requested photo removal
    $removePhoto = isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1';
    if ($removePhoto) {
        if ($user->photo && file_exists(__DIR__ . '/../' . $user->photo)) {
            unlink(__DIR__ . '/../' . $user->photo);
        }
        $photoPath = null;
    }

    // Handle new photo upload
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {  
      $file = $_FILES['profile_photo'];
      $errorCode = $file['error'];

      if ($errorCode !== UPLOAD_ERR_OK) {
          $phpErrors = [
              UPLOAD_ERR_INI_SIZE   => "The image is too large (exceeds server php.ini limit).",
              UPLOAD_ERR_FORM_SIZE  => "The image exceeds the form's size limit.",
              UPLOAD_ERR_PARTIAL    => "The image was only partially uploaded.",
              UPLOAD_ERR_CANT_WRITE => "Failed to write image to disk (check folder permissions)."
          ];
          $errors[] = $phpErrors[$errorCode] ?? "Unknown upload error (Code: $errorCode).";
      } else {
          $fileSize = $file['size'];
          $tmpPath = $file['tmp_name'];

          if ($fileSize > 2 * 1024 * 1024) {
              $errors[] = "Profile photo must be less than 2MB.";
          } else {
              $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
              $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

              $finfo = finfo_open(FILEINFO_MIME_TYPE);
              $mimeType = finfo_file($finfo, $tmpPath);
              finfo_close($finfo);

              $allowedMimes = ['image/jpeg', 'image/png', 'image/gif'];

              if (!in_array($ext, $allowedExts) || !in_array($mimeType, $allowedMimes)) {
                  $errors[] = "Invalid image format. Allowed formats: JPG, PNG, GIF.";
              } else {
                  $targetDir = __DIR__ . '/../content/uploads/avatars/';
                  if (!file_exists($targetDir)) {
                      mkdir($targetDir, 0777, true);
                  }

                  if ($user->photo && file_exists(__DIR__ . '/../' . $user->photo)) {
                      unlink(__DIR__ . '/../' . $user->photo);
                  }

                  $newFileName = 'profile_user_' . $user->id . '_' . time() . '.' . $ext;
                  $destination = $targetDir . $newFileName;

                  if (move_uploaded_file($tmpPath, $destination)) {
                      $photoPath = 'content/uploads/avatars/' . $newFileName;
                  } else {
                      $errors[] = "Failed to save uploaded photo to the server folder.";
                  }
              }
          }
      }
    }

    if (empty($errors)) {
        // Update user properties
        $user->firstName = $firstName;
        $user->lastName = $lastName;
        $user->email = $email;
        $user->username = $username;
        $user->photo = $photoPath;

        // Save base details and photo
        $user->save($db);

        // Update password if changed
        if (!empty($password)) {
            $user->changePassword($db, $password);
        }

        // Update name in session
        $session->setName($user->name());

        $session->setPhoto($user->photo);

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
  <script src="../js/password.js" defer></script>
  <script src="../js/profile_details.js" defer></script>
  <link href="../css/notifications.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'profile-edit', '../'); ?>

  <main>  
    <div class="profile-page">
      
      <aside class="profile-sidebar">
        <a href="profile.php" class="back-link" style="align-self: flex-start; margin-bottom: 1rem; color: var(--secondary-text); text-decoration: none; font-size: 0.9rem;">← Back to profile</a>
        
        <div class="profile-avatar-wrap">
          <div class="profile-avatar" id="avatar-container">
            <?php if ($user->photo): ?>
              <img id="avatar-img" src="../<?= htmlspecialchars($user->photo) ?>" alt="Profile Photo" class="profile-avatar-img">
            <?php else: ?>
              <span id="avatar-initials"><?php echo htmlspecialchars(strtoupper(substr($user->firstName, 0, 1) . substr($user->lastName, 0, 1))); ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="profile-sidebar__info">
          <h2 id="preview-fullname"><?= htmlspecialchars($user->name()) ?></h2>
          <span class="profile-username" id="preview-username">@<?= htmlspecialchars($user->username ?? 'username') ?></span>
        </div>
      </aside>

      <div class="profile-main">
        
        <div style="margin-bottom: 1.5rem;">
            <h1 class="page-title" style="margin-bottom: 0.5rem;">Edit Profile</h1>
            <p class="page-subtitle" style="color: var(--secondary-text);">Update your personal account details below.</p>
        </div>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error" style="margin-bottom: 1.5rem;">
            <?php foreach ($errors as $e): ?>
              <p style="margin: 0.25rem 0;"><?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form class="trainer-edit-form" method="POST" action="profile_edit.php" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">
          <input type="hidden" name="remove_photo" id="remove_photo" value="0">

          <div class="profile-card">
            <h3 class="profile-card__title">Personal Details</h3>
            
            <div class="profile-fields" style="margin-bottom: 1.5rem;">
                <div class="form-field form-field--full">
                  <label for="profile_photo">Profile Photo</label>
                  <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; margin-top: 0.5rem;">
                    <label class="btn btn-primary" style="cursor: pointer; padding: 0.5rem 1rem; font-size: 0.875rem; width: auto;">
                        Choose Image
                        <input type="file" id="profile_photo" name="profile_photo" accept="image/*" class="sr-only" onchange="previewImage(this)" style="display: none;">
                    </label>
                    
                    <button type="button" id="btn-remove-photo" class="btn btn-ghost" 
                            style="display: <?= $user->photo ? 'inline-block' : 'none' ?>; padding: 0.5rem 1rem; font-size: 0.875rem; color: var(--error-text);"
                            onclick="removeUploadedPhoto()">
                      Remove Photo
                    </button>
                  </div>
                  <span class="field-hint" style="font-size: 0.75rem; color: var(--discrete-text); margin-top: 0.5rem; display: block;">Maximum size: 2MB. Formats: JPG, PNG, GIF.</span>
                </div>
            </div>

            <div class="profile-fields">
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

              <div class="form-field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required
                       value="<?= htmlspecialchars($user->username ?? '') ?>"
                       oninput="document.getElementById('preview-username').textContent = '@' + this.value">
              </div>

              <div class="form-field">
                <label for="email">E-mail Address</label>
                <input type="email" id="email" name="email" required
                       value="<?= htmlspecialchars($user->email) ?>">
              </div>
            </div>
          </div>

          <div class="profile-card">
            <h3 class="profile-card__title">Change password</h3>
            <p style="font-size: 0.85rem; color: var(--secondary-text); margin-bottom: 1.5rem;">Leave empty if you do not want to change your password.</p>
            
            <div class="profile-fields">
              <div class="form-field form-field--full" style="margin-bottom: 0.5rem;">
              <label for="current_password">Current Password</label>
              <div class="password-input-wrapper">
                <input type="password" id="current_password" name="current_password">
                <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('current_password', this)">
                  <img src="../content/images/show_password.png" alt="Show/Hide" class="eye-icon">
                </button>
              </div>
            </div>

            <div class="form-field">
              <label for="password">New Password</label>
              <div class="password-input-wrapper">
                <input type="password" id="password" name="password" minlength="6">
                <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password', this)">
                  <img src="../content/images/show_password.png" alt="Show/Hide" class="eye-icon">
                </button>
              </div>
            </div>

            <div class="form-field">
              <label for="confirm_password">Confirm New Password</label>
              <div class="password-input-wrapper">
                <input type="password" id="confirm_password" name="confirm_password" minlength="6">
                <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('confirm_password', this)">
                  <img src="../content/images/show_password.png" alt="Show/Hide" class="eye-icon">
                </button>
              </div>
            </div>
            </div>
          </div>

          <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
            <a href="profile.php" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-gold">Save Changes</button>
          </div>

        </form>
      </div>
    </div>
  </main>

  <?php render_footer('../'); ?>
</body>
</html>