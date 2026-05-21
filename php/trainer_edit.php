<?php
require_once 'db.php';
require_once 'session.php';

$session = new Session();

if (!$session->isLoggedIn() || !$session->isTrainer()) {
    $session->addMessage('error', 'Access restricted to trainers.');
    header('Location: login.php');
    exit;
}

$trainer_id = $session->getTrainerId();

$stmt = $db->prepare("SELECT * FROM trainers WHERE id = :id");
$stmt->execute([':id' => $trainer_id]);
$trainer = $stmt->fetch();

if (!$trainer) {
    $session->addMessage('error', 'Trainer profile not found.');
    header('Location: ../index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $session->getCsrfToken()) {
        $session->addMessage('error', 'Invalid request.');
        header('Location: trainer_edit.php');
        exit;
    }

    $bio             = trim($_POST['bio']             ?? '');
    $specialization  = trim($_POST['specialization']  ?? '');
    $certifications  = trim($_POST['certifications']  ?? '');

    if (mb_strlen($bio) > 1000) {
        $errors[] = "Bio must be under 1000 characters.";
    }
    if (mb_strlen($specialization) > 200) {
        $errors[] = "Specialization must be under 200 characters.";
    }

    if (empty($errors)) {
        $upd = $db->prepare("
            UPDATE trainers
            SET bio = :bio, specialization = :spec, certifications = :certs
            WHERE id = :id
        ");
        $upd->execute([
            ':bio'   => $bio,
            ':spec'  => $specialization,
            ':certs' => $certifications,
            ':id'    => $trainer_id,
        ]);

        $session->addMessage('success', 'Profile updated successfully.');
        header('Location: trainer_edit.php');
        exit;
    }

    $trainer['bio']            = $bio;
    $trainer['specialization'] = $specialization;
    $trainer['certifications'] = $certifications;
}

function initials(string $name): string {
    $words = explode(' ', trim($name));
    return substr(implode('', array_map(fn($w) => strtoupper(substr($w, 0, 1)), $words)), 0, 3);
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
          <span class="nav-username"><?= htmlspecialchars($session->getName() ?? '') ?></span>
          <a href="trainer_dashboard.php" class="btn btn-ghost btn-sm">Dashboard</a>
          <a href="logout.php" class="btn btn-ghost">Log out</a>
        </div>
      </div>
    </nav>
  </header>

  <main>
    <section class="trainer-edit-section">
      <div class="container container--narrow">

        <a href="trainer_dashboard.php" class="back-link">← Back to dashboard</a>
        <h1 class="page-title">Edit Public Profile</h1>
        <p class="page-subtitle">This information is shown to gym members on your profile page.</p>

        <?php foreach ($session->getMessages() as $msg): ?>
          <div class="alert alert-<?= htmlspecialchars($msg['type']) ?>">
            <?= htmlspecialchars($msg['text']) ?>
          </div>
        <?php endforeach; ?>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <?php foreach ($errors as $e): ?>
              <p><?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="profile-preview">
          <div class="avatar avatar-lg color-a"><?= htmlspecialchars(initials($trainer['name'])) ?></div>
          <div>
            <p class="trainer-card__name"><?= htmlspecialchars($trainer['name']) ?></p>
            <p class="trainer-card__spec" id="preview-spec"><?= htmlspecialchars($trainer['specialization'] ?? '—') ?></p>
          </div>
        </div>

        <form class="trainer-edit-form" method="POST" action="trainer_edit.php">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->getCsrfToken()) ?>">

          <div class="form-field">
            <label for="specialization">Specialization</label>
            <input type="text" id="specialization" name="specialization" maxlength="200"
                   placeholder="e.g. HIIT · Strength · Functional Training"
                   value="<?= htmlspecialchars($trainer['specialization'] ?? '') ?>"
                   oninput="document.getElementById('preview-spec').textContent = this.value || '—'">
            <span class="field-hint">Separate areas with · (e.g. HIIT · Strength)</span>
          </div>

          <div class="form-field">
            <label for="bio">Bio <span class="field-hint">(max 1000 chars)</span></label>
            <textarea id="bio" name="bio" rows="5" maxlength="1000"
                      placeholder="Tell members about your background, training philosophy, and what to expect from your classes..."><?= htmlspecialchars($trainer['bio'] ?? '') ?></textarea>
            <span class="char-count" id="bio-count"><?= mb_strlen($trainer['bio'] ?? '') ?> / 1000</span>
          </div>

          <div class="form-field">
            <label for="certifications">Certifications</label>
            <textarea id="certifications" name="certifications" rows="3" maxlength="500"
                      placeholder="e.g. ACE Certified Personal Trainer&#10;CrossFit Level 2&#10;First Aid & CPR"><?= htmlspecialchars($trainer['certifications'] ?? '') ?></textarea>
            <span class="field-hint">One per line</span>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="trainer.php?id=<?= $trainer_id ?>" class="btn btn-ghost btn-sm" target="_blank">
              Preview public profile ↗
            </a>
          </div>
        </form>

      </div>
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

  <script>
    const bioInput = document.getElementById('bio');
    const bioCount = document.getElementById('bio-count');
    bioInput.addEventListener('input', () => {
      bioCount.textContent = bioInput.value.length + ' / 1000';
    });

    setTimeout(() => document.querySelectorAll('.alert').forEach(el => el.remove()), 4000);
  </script>
</body>
</html>