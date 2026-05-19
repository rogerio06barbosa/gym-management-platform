<?php
require_once 'db.php';

$category = $_GET['category'] ?? 'all';

if ($category !== 'all') {
    $stmt = $db->prepare("SELECT * FROM classes WHERE category = :cat");
    $stmt->bindValue(':cat', $category);
} else {
    $stmt = $db->prepare("SELECT * FROM classes");
}

$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Classes</title>
  <meta charset="UTF-8">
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
        <a href="../index.html" class="nav-logo" aria-label="Apex Gym home">
          <img src="../content/images/logo2_nobg.png" alt="Apex Gym logo">
        </a>
        <ul class="nav-links">
          <li><a href="schedule.html">Classes</a></li>
          <li><a href="trainers.html">Trainers</a></li>
          <li><a href="equipment.html">Equipment</a></li>
        </ul>
        <div class="nav-actions">
          <a href="login.html" class="btn btn-ghost btn-login">Log in</a>
          <a href="register.html" class="btn btn-primary btn-register">Join now</a>
        </div>
      </div>
    </nav>
  </header>

<main>
  <?php session_start(); ?>
  <?php if (isset($_SESSION['success_message'])): ?>
      <div class="alert alert-success">
          <?= $_SESSION['success_message']; ?>
          <?php unset($_SESSION['success_message']); ?>
      </div>
  <?php endif; ?>
  <?php if (isset($_SESSION['error_message'])): ?>
      <div class="alert alert-error">
          <?= $_SESSION['error_message']; ?>
          <?php unset($_SESSION['error_message']); ?>
      </div>
  <?php endif; ?>

  <section class="classes-container">
    <div class="container">
      <header class="classes-filter">
        <h2>Classes Scheduling</h2>
        <div class="filter-group" role="group" aria-label="Filter classes">
          <button class="filter-btn-active" data-filter="all">Category</button>
          <button class="filter-btn" data-filter="spinning">Trainer</button>
          <button class="filter-btn" data-filter="crossfit">Day</button>
          <button class="filter-btn" data-filter="boxing">Time</button>
        </div>
      </header>

      <div class="classes-grid">
        <?php foreach ($classes as $class): ?>
        <article class="class-card" data-category="<?= $class['category'] ?>">
          <img src="<?= $class['image_path']?>" alt="<?= $class['category']?> class">
          <span class="badge badge-class"><?= $class['category']?></span>
          <h3 class="class-card__name"><?= $class['name']?></h3>
          <p class="class-card__meta">
            <time datetime="2026-04-20T07:00"><?= $class['day']?> <?= $class['time_start']?>-<?= $class['time_end']?></time>
            <span><?= $class['location']?></span>
          </p>
          <footer class="class-card__footer">
            <span class="class-card__capacity"><?= $class['enrolled']?> / <?= $class['capacity']?> spots</span>
            <form action="enroll.php" method="POST" style="display:inline;">
              <input type="hidden" name="class_id" value="<?= $class['id'] ?>">
              <?php if ($class['enrolled'] >= $class['capacity']): ?>
                  <button type="button" class="btn btn-ghost btn-enroll" disabled>Sold Out</button>
              <?php else: ?>
                  <button type="submit" class="btn btn-ghost btn-enroll">Enroll</button>
              <?php endif; ?>
            </form>
          </footer>
        </article>
        <?php endforeach; ?>
      </div>  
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
</body>
