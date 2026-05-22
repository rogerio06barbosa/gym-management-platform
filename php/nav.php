<?php
function render_nav(Session $session, string $active = ''): void {
    $links = [
        'schedule'  => ['href' => 'schedule.php',  'label' => 'Classes'],
        'trainers'  => ['href' => 'trainers.php',  'label' => 'Trainers'],
        'equipment' => ['href' => 'equipment.php', 'label' => 'Equipment'],
    ];
?>
<header>
  <nav class="site-nav" aria-label="Main navigation">
    <div class="container">
      <a href="../index.php" class="nav-logo" aria-label="Apex Gym home">
        <img src="../content/images/logo2_nobg.png" alt="Apex Gym logo">
      </a>
      <ul class="nav-links">
        <?php foreach ($links as $key => $link): ?>
          <li>
            <a href="<?= $link['href'] ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>>
              <?= $link['label'] ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="nav-actions">
        <?php if ($session->isLoggedIn()): ?>
          <span class="nav-username"><?= htmlspecialchars($session->getName() ?? '') ?></span>
          <?php if ($session->isTrainer()): ?>
            <a href="trainer_dashboard.php" class="btn btn-ghost btn-sm">Dashboard</a>
          <?php endif; ?>
          <a href="profile.php" class="btn btn-ghost">Profile</a>
          <a href="logout.php" class="btn btn-ghost">Log out</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-ghost btn-login">Log in</a>
          <a href="register.php" class="btn btn-primary btn-register">Join now</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>
</header>
<?php } ?>