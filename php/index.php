<!DOCTYPE html>
<html lang="en-US">

<head>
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
  <title>Apex Gym</title>
</head>

<body>

  <header>
    <nav class="site-nav" aria-label="Main navigation">
      <div class="container">
        <a href="index.html" class="nav-logo" aria-label="Apex Gym home">
          <img src="../content/images/logo2_nobg.png" alt="Apex Gym logo">
        </a>
        <ul class="nav-links">
          <li><a href="php/schedule.php">Classes</a></li>
          <li><a href="trainers.html">Trainers</a></li>
          <li><a href="equipment.html">Equipment</a></li>
        </ul>
        <div class="nav-actions">
          <a href="php/login.php" class="btn btn-ghost btn-login">Log in</a>
          <a href="php/register.php" class="btn btn-primary btn-register">Join now</a>
        </div>
      </div>
    </nav>
  </header>

  <main>
    <section class="hero" aria-labelledby="hero-heading">
      <div class="container">
        <p class="top-badge">GYM MANAGEMENT PLATFORM</p>
        <h1 class="hero__title" id="hero-heading">
          Train <strong>smarter.</strong><br>Move <strong>better.</strong>
        </h1>
        <p class="hero__subtitle">
          Browse fitness classes, check equipment availability, and book personal trainers — all in one place.
        </p>
        <div class="hero__actions">
          <a href="#" class="btn btn-primary btn-lg">Get started</a>
          <a href="php/schedule.php" class="btn btn-ghost btn-lg">Browse classes</a>
        </div>
      </div>
    </section>

    <section class="stats-bar" aria-label="Gym statistics">
      <div class="container">
        <div class="stat-card">
          <p class="stat-card__number">24</p>
          <p class="stat-card__label">Classes this week</p>
        </div>
        <div class="stat-card">
          <p class="stat-card__number">8</p>
          <p class="stat-card__label">Active trainers</p>
        </div>
        <div class="stat-card">
          <p class="stat-card__number">36</p>
          <p class="stat-card__label">Equipment available</p>
        </div>
      </div>
    </section>

    
    <section class="classes-section">
    <div class="container">
      <h2>Upcoming classes</h2>
      <a href="php/schedule.php">View full schedule</a>
      <ul class="classes-grid">
        <li>
          <div class="class-card yoga-card">
            <span class="tag tag-yoga">YOGA</span>
            <h3>Morning Flow</h3>
            <p>Mon 07:00 · Studio A</p>
            <p>12 / 15 spots</p>
            <a href="php/schedule.php" class="small-button">Enroll</a>
          </div>
        </li>
        <li>
          <div class="class-card hiit-card">
            <span class="tag tag-hiit">HIIT</span>
            <h3>Power Circuit</h3>
            <p>Mon 09:00 · Main Floor</p>
            <p>8 / 20 spots</p>
            <a href="php/schedule.php" class="small-button">Enroll</a>
          </div>
        </li>
        <li>
          <div class="class-card spinning-card">
            <span class="tag tag-spinning">SPINNING</span>
            <h3>Endurance Ride</h3>
            <p>Tue 06:30 · Spin Room</p>
            <p>11 / 20 spots</p>
            <a href="php/schedule.php" class="small-button">Enroll</a>
          </div>
        </li>
        <li>
          <div class="class-card pilates-card">
            <span class="tag tag-pilates">PILATES</span>
            <h3>Core &amp; Balance</h3>
            <p>Tue 10:00 · Studio B</p>
            <p>13 / 20 spots</p>
            <a href="php/schedule.php" class="small-button">Enroll</a>
          </div>
        </li>
      </ul>
    </div>
  </section>

  <section class="trainers-section">
    <div class="container">
      <h2>Meet the trainers</h2>
      <ul class="trainers-list">
        <li>
          <div class="trainer-card">
            <div class="profile-picture color-a">GA</div>
            <h3>Gonçalo Azevedo</h3>
            <p>HIIT · Strenght</p>
            <p class="rating color-a">★★★★★ 4.9</p>
            <a href="trainer-preview1.html">View profile</a>
          </div>
        </li>
        <li>
          <div class="trainer-card">
            <div class="profile-picture color-b">RB</div>
            <h3>Rogério Barbosa</h3>
            <p>Spinning · Cycling</p>
            <p class="rating color-b">★★★★★  4.6</p>
            <a href="trainer-preview2.html">View profile</a>
          </div>
        </li>
        <li>
          <div class="trainer-card">
            <div class="profile-picture color-c">JM</div>
            <h3>João Mucha</h3>
            <p>Box · Core</p>
            <p class="rating color-c">★★★★★ 4.8</p>
            <a href="trainer-preview3.html">View profile</a>
          </div>
        </li>
        <li>
          <div class="trainer-card">
            <div class="profile-picture color-d">JCL</div>
            <h3>JCL</h3>
            <p>Pilates · Yoga</p>
            <p class="rating color-d">★★★★★ 4.7</p>
            <a href="trainer-preview4.html">View profile</a>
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

</html>