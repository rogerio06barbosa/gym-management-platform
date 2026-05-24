<?php
    require_once 'db.php';
    require_once 'session.php';
    require_once 'nav.php';
    require_once 'footer.php';

    $session = new Session();

    // Capture filter state (available / unavailable)
    $status_filter = $_GET['status'] ?? 'all';

    $parameters = [];
    $query = "SELECT * FROM equipment";

    if ($status_filter !== 'all') {
        $query .= " WHERE status = :status";
        $parameters[':status'] = $status_filter;
    }

    $query .= " ORDER BY status ASC, name ASC";

    $stmt = $db->prepare($query);
    $stmt->execute($parameters);
    $equipment_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format equipment status
    function format_status($status) {
        if ($status === 'available') {
            return 'Available';
        }
        elseif ($status === 'unavailable') {
            return 'Unavailable';
        }

        return ucfirst($status);
    }
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
<title>Equipment</title>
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
    <link href="../css/notifications.css" rel="stylesheet">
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
              <option value="available" <?= $status_filter === 'available' ? 'selected' : '' ?>>Available</option>
              <option value="unavailable" <?= $status_filter === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
            </select>
            
            <?php if ($status_filter !== 'all'): ?>
              <a href="equipment.php" class="btn btn-ghost btn-sm">Clear filters</a>
            <?php endif; ?>
          </div>
        </form>
      </header>

      <p class="classes-count"><?= count($equipment_list) ?> machine<?= count($equipment_list) !== 1 ? 's' : '' ?> found</p>

      <?php if (empty($equipment_list)): ?>
          <p>No equipment found.</p>
      <?php else: ?>
        <div class="equipment-grid">
            <?php foreach ($equipment_list as $eq): ?>
                <article class="equipment-card">    
                <?php $image_src = !empty($eq['image_path']) ? $eq['image_path'] : '../content/images/logo2_nobg.png'; ?>
                <img src="<?= htmlspecialchars($image_src) ?>" alt="<?= htmlspecialchars($eq['name']) ?>">
                <div class="equipment-card__content">
                    <h3><?= htmlspecialchars($eq['name']) ?></h3>
                    <?php 
                        $light_icon = ($eq['status'] === 'available') ? 'green_light.png' : 'red_light.png';
                    ?>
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