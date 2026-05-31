<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';

$session = new Session();

if (!$session->isLoggedIn()) {
    $session->addMessage('error', 'Please log in to view the equipment page.');
    header('Location: login.php');
    exit;
}

$user_id = $session->getId();

$status_filter = $_GET['status'] ?? 'all';
$parameters    = [];
$query         = "SELECT * FROM equipment";

if ($status_filter !== 'all') {
    $query .= " WHERE status = :status";
    $parameters[':status'] = $status_filter;
}
$query .= " ORDER BY status ASC, name ASC";

$planStmt = $db->prepare("
    SELECT mp.name 
    FROM user_memberships um
    JOIN membership_plans mp ON um.plan_id = mp.id
    WHERE um.user_id = ?
");
$planStmt->execute([$user_id]);
$plan = $planStmt->fetch();

if (!$plan || $plan['name'] === 'Free') {
    $session->addMessage('error', 'Your plan does not allow access to the Equipment page. Please upgrade your membership.');
    header('Location: membership.php');
    exit;
}

$stmt = $db->prepare($query);
$stmt->execute($parameters);
$equipment_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

function format_status(string $status): string {
    return match($status) {
        'available'   => 'Available',
        'unavailable' => 'Unavailable',
        default       => ucfirst($status),
    };
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Equipment — Apex Gym</title>
  <link href="../css/base.css" rel="stylesheet">
  <link href="../css/buttons.css" rel="stylesheet">
  <link href="../css/cards.css" rel="stylesheet">
  <link href="../css/classes.css" rel="stylesheet">
  <link href="../css/filter.css" rel="stylesheet">
  <link href="../css/footer.css" rel="stylesheet">
  <link href="../css/forms.css" rel="stylesheet">
  <link href="../css/nav.css" rel="stylesheet">
  <link href="../css/notifications.css" rel="stylesheet">
  <link href="../css/responsive.css" rel="stylesheet">
</head>
<body>
  <?php render_nav($session, 'equipment', '../'); ?>
  <main>
    <section class="equipment-container classes-container">
      <div class="container">
        <header class="classes-filter">
          <h2>Live Equipment Availability</h2>
          <p>Check if your favorite machines are free before heading to the main training area.</p>
          <form class="filter-form" method="GET" action="equipment.php">
            <div class="filter-selects">
              <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="all">All Equipment</option>
                <option value="available"   <?= $status_filter === 'available'   ? 'selected' : '' ?>>Available</option>
                <option value="unavailable" <?= $status_filter === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
              </select>
              <?php if ($status_filter !== 'all'): ?>
                <a href="equipment.php" class="btn btn-ghost btn-sm">Clear filters</a>
              <?php endif; ?>
            </div>
          </form>
        </header>

        <p class="classes-count">
          <?= count($equipment_list) ?> machine<?= count($equipment_list) !== 1 ? 's' : '' ?> found
        </p>

        <?php if (empty($equipment_list)): ?>
          <p class="empty-state">No equipment found.</p>
        <?php else: ?>
          <div class="equipment-grid">
            <?php foreach ($equipment_list as $eq):
              $image_file = !empty($eq['image_path']) ? $eq['image_path'] : 'logo2_nobg.png';
              $image_src = (strpos($image_file, '../') === 0) ? $image_file : '../content/images/' . $image_file;
              $light_icon = $eq['status'] === 'available' ? 'green_light.png' : 'red_light.png';
            ?>
            <article class="equipment-card">
              <img src="<?= htmlspecialchars($image_src) ?>" alt="<?= htmlspecialchars($eq['name']) ?>">
              <div class="equipment-card__content">
                <h3>#<?= htmlspecialchars($eq['machine_number'] ?? '?') ?> - <?= htmlspecialchars($eq['name']) ?></h3>
                
                <span class="badge badge-<?= htmlspecialchars($eq['status']) ?>">
                  <img src="../content/images/<?= $light_icon ?>" alt="" class="status-light-icon">
                  <?= format_status($eq['status']) ?>
                </span>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
  <?php render_footer('../'); ?>
</body>
</html>