<!DOCTYPE html>
<html lang="en-US">
<head>
<title>Classes</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
 <section class="section-trainers" aria-labelledby="trainers-heading">
      <div class="container">
        <header class="section-header">
          <div>
            <p class="section-eyebrow">OUR TEAM</p>
            <h2 id="trainers-heading">Meet the trainers</h2>
          </div>
        </header>
        <ul class="trainers-list" role="list">
          <li>
            <div class="trainer-card">
              <div class="avatar avatar-lg" aria-hidden="true">GA</div>
              <div>
                <p class="trainer-card__name">Gonçalo Azevedo</p>
                <p class="trainer-card__spec">HIIT · Strength</p>
                <p class="trainer-card__rating">★★★★★ 4.9</p>
              </div>
              <a href="trainer-preview.html" class="btn btn-ghost btn-sm">View profile</a>
            </div>
          </li>
          <li>
            <div class="trainer-card">
              <div class="avatar avatar-lg" style="background:var(--clr-hiit-bg);color:var(--clr-hiit-text);" aria-hidden="true">JM</div>
              <div>
                <p class="trainer-card__name">João Mucha</p>
                <p class="trainer-card__spec">Box · Core</p>
                <p class="trainer-card__rating">★★★★★ 4.8</p>
              </div>
              <a href="trainer-preview.html" class="btn btn-ghost btn-sm">View profile</a>
            </div>
          </li>
          <li>
            <div class="trainer-card">
              <div class="avatar avatar-lg" style="background:var(--clr-spin-bg);color:var(--clr-spin-text);" aria-hidden="true">RB</div>
              <div>
                <p class="trainer-card__name">Rogério Barbosa</p>
                <p class="trainer-card__spec">Spinning · Cycling</p>
                <p class="trainer-card__rating">★★★★☆ 4.6</p>
              </div>
              <a href="trainer-preview.html" class="btn btn-ghost btn-sm">View profile</a>
            </div>
          </li>
          <li>
            <div class="trainer-card">
              <div class="avatar avatar-lg" style="background:var(--clr-pilates-bg);color:var(--clr-pilates-text);" aria-hidden="true">JCL</div>
              <div>
                <p class="trainer-card__name">JCL</p>
                <p class="trainer-card__spec">Pilates · Yoga</p>
                <p class="trainer-card__rating">★★★★★ 4.7</p>
              </div>
              <a href="trainer-preview.html" class="btn btn-ghost btn-sm">View profile</a>
            </div>
          </li>
        </ul>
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
