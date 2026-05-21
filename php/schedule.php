<?php
  require_once 'db.php';

  $category_filter = $_GET['category'] ?? 'all';
  $day_filter      = $_GET['day'] ?? 'all';
  $time_filter     = $_GET['time'] ?? 'all';

  $query = "SELECT * FROM classes WHERE 1=1";
  $params = [];

  if ($category_filter !== 'all') {
      $query .= " AND UPPER(category) = :category";
      $params[':category'] = strtoupper($category_filter);
  }

  if ($day_filter !== 'all') {
      $query .= " AND day = :day";
      $params[':day'] = $day_filter;
  }

  if ($time_filter !== 'all') {
      if ($time_filter === 'morning') {
          $query .= " AND time_start < '12:00'";
      } elseif ($time_filter === 'afternoon') {
          $query .= " AND time_start >= '12:00' AND time_start < '18:00'";
      } elseif ($time_filter === 'evening') {
          $query .= " AND time_start >= '18:00'";
      }
  }

  $query .= " ORDER BY id ASC";

  $stmt = $db->prepare($query);
  $stmt->execute($params);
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
        <a href="../index.php" class="nav-logo" aria-label="Apex Gym home">
          <img src="../content/images/logo2_nobg.png" alt="Apex Gym logo">
        </a>
        <ul class="nav-links">
          <li><a href="schedule.php">Classes</a></li>
          <li><a href="trainers.php">Trainers</a></li>
          <li><a href="equipment.php">Equipment</a></li>
        </ul>
        <div class="nav-actions">
          <a href="login.php" class="btn btn-ghost btn-login">Log in</a>
          <a href="register.php" class="btn btn-primary btn-register">Join now</a>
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
        <form method="GET" action="schedule.php" class="filter-form">
    
        <div class="filter-group">
          <select name="category" onchange="this.form.submit()">
            <option value="all">All Categories</option>
            <option value="YOGA" <?= $category_filter === 'YOGA' ? 'selected' : '' ?>>Yoga</option>
            <option value="HIIT" <?= $category_filter === 'HIIT' ? 'selected' : '' ?>>HIIT</option>
            <option value="SPINNING" <?= $category_filter === 'SPINNING' ? 'selected' : '' ?>>Spinning</option>
            <option value="PILATES" <?= $category_filter === 'PILATES' ? 'selected' : '' ?>>Pilates</option>
            <option value="BOXING" <?= $category_filter === 'BOXING' ? 'selected' : '' ?>>Boxing</option>
            <option value="CROSSFIT" <?= $category_filter === 'CROSSFIT' ? 'selected' : '' ?>>Crossfit</option>
          </select>

          <select name="day" onchange="this.form.submit()">
            <option value="all">All Days</option>
            <option value="Mon" <?= $day_filter === 'Mon' ? 'selected' : '' ?>>Monday</option>
            <option value="Tue" <?= $day_filter === 'Tue' ? 'selected' : '' ?>>Tuesday</option>
            </select>

          <select name="time" onchange="this.form.submit()">
            <option value="all">All Times</option>
            <option value="morning" <?= $time_filter === 'morning' ? 'selected' : '' ?>>Morning (Before 12:00)</option>
            <option value="afternoon" <?= $time_filter === 'afternoon' ? 'selected' : '' ?>>Afternoon (12:00 - 18:00)</option>
            <option value="evening" <?= $time_filter === 'evening' ? 'selected' : '' ?>>Evening (After 18:00)</option>
          </select>
          
          <a href="schedule.php" class="btn btn-ghost btn-sm">Clear</a>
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
