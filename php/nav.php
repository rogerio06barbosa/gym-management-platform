<?php
function render_nav(Session $session, string $active = '', string $basePath = ''): void {
    $links = [
        'schedule'  => ['href' => $basePath . 'php/schedule.php',  'label' => 'Classes'],
        'trainers'  => ['href' => $basePath . 'php/trainers.php',  'label' => 'Trainers'],
        'equipment' => ['href' => $basePath . 'php/equipment.php', 'label' => 'Equipment'],
    ];
    $csrfToken = $session->getCsrfToken();
?>
<meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
<meta name="api-base"   content="<?= htmlspecialchars($basePath) ?>php/">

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
          <a href="<?= $basePath ?>php/profile.php" class="nav-profile-link">
            <?php 
            $photoPath = method_exists($session, 'getPhoto') ? $session->getPhoto() : null; 
            if ($photoPath): ?>
              <img src="<?= $basePath ?><?= htmlspecialchars($photoPath) ?>" alt="Profile" class="nav-avatar">
            <?php else: ?>
              <span class="nav-avatar nav-avatar--initials">
                <?= htmlspecialchars(strtoupper(substr($session->getName() ?? 'U', 0, 1))) ?>
              </span>
            <?php endif; ?>
            <span style="font-weight: 500;"><?= htmlspecialchars($session->getName() ?? '') ?></span>
          </a>

          <div class="notif-wrapper" id="notif-wrapper">
            <button class="notif-bell" id="notif-bell" aria-label="Notifications">
              🔔
              <span class="notif-badge" id="notif-badge" style="display:none;"></span>
            </button>
            <div class="notif-dropdown" id="notif-dropdown">
              <div class="notif-header">
                <span>Notifications</span>
                <button id="notif-mark-read" class="notif-mark-btn">Mark all read</button>
              </div>
              <ul class="notif-list" id="notif-list">
                <li class="notif-empty">Loading…</li>
              </ul>
            </div>
          </div>

          <?php if ($session->isTrainer()): ?>
            <a href="<?= $basePath ?>php/trainer_dashboard.php" class="btn btn-ghost">Dashboard</a>
          <?php elseif ($session->isAdmin()): ?>
            <a href="<?= $basePath ?>php/admin_dashboard.php" class="btn btn-ghost">Dashboard</a>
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

<?php if ($session->isLoggedIn()): ?>
  <script src="<?= $basePath ?>js/notifications.js" defer></script>
<?php endif; ?>
<?php } ?>