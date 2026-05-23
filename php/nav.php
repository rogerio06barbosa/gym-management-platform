<?php
function render_nav(Session $session, string $active = '', string $basePath = ''): void {
    $links = [
        'schedule'  => ['href' => $basePath . 'php/schedule.php',  'label' => 'Classes'],
        'trainers'  => ['href' => $basePath . 'php/trainers.php',  'label' => 'Trainers'],
        'equipment' => ['href' => $basePath . 'php/equipment.php', 'label' => 'Equipment'],
    ];
?>
<header>
  <nav class="site-nav" aria-label="Main navigation">
    <div class="container">
      <a href="<?= $basePath ?>index.php" class="nav-logo" aria-label="Apex Gym home">
        <img src="<?= $basePath ?>content/images/logo2_nobg.png" alt="Apex Gym logo">
      </a>
      <ul class="nav-links">
        <?php foreach ($links as $key => $link): ?>
          <li><a href="<?= $link['href'] ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= $link['label'] ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="nav-actions">
        <?php if ($session->isLoggedIn()): ?>
          
          <a href="<?= $basePath ?>php/profile.php" class="nav-profile-link" style="display: flex; align-items: center; gap: 0.5rem; text-decoration: none;">
            <?php 
            $photoPath = method_exists($session, 'getPhoto') ? $session->getPhoto() : null; 
            if ($photoPath): ?>
                <img src="<?= $basePath ?><?= htmlspecialchars($photoPath) ?>" alt="Profile" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid var(--gold, #d4af37);">
            <?php else: ?>
                <span style="width: 45px; height: 45px; border-radius: 50%; background-color: #333; color: var(--gold, #d4af37); display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; border: 2px solid var(--gold, #d4af37);">
                    <?= htmlspecialchars(strtoupper(substr($session->getName() ?? 'U', 0, 1))) ?>
                </span>
            <?php endif; ?>
            <span style="font-weight: 500;"><?= htmlspecialchars($session->getName() ?? '') ?></span>
          </a>
          <?php if ($session->isTrainer()): ?>
            <a href="<?= $basePath ?>php/trainer_dashboard.php" class="btn btn-ghost">Dashboard</a>
          <?php endif; ?>
          <a href="<?= $basePath ?>php/logout.php" class="btn btn-ghost">Log out</a>
        <?php else: ?>
          <a href="<?= $basePath ?>php/login.php" class="btn btn-ghost btn-login">Log in</a>
          <a href="<?= $basePath ?>php/register.php" class="btn btn-primary btn-register">Join now</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>
</header>
<?php } ?>