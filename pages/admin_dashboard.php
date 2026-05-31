<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../templates/nav.php';
require_once __DIR__ . '/../templates/footer.php';

$session = new Session();

if (!$session->isLoggedIn()) {
    header('Location: ../pages/login.php');
    exit;
}

$checkAdmin = $db->prepare("SELECT id FROM admins WHERE user_id = ?");
$checkAdmin->execute([$session->getId()]);
if (!$checkAdmin->fetch()) {
    header('Location: ../index.php');
    exit;
}

$trainers = $db->query("SELECT id, name FROM trainers ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($session->getCsrfToken()) ?>">
    <title>Admin Dashboard — Apex Gym</title>
    <link href="../css/base.css" rel="stylesheet">
    <link href="../css/buttons.css" rel="stylesheet">
    <link href="../css/cards.css" rel="stylesheet">
    <link href="../css/classes.css" rel="stylesheet">
    <link href="../css/footer.css" rel="stylesheet">
    <link href="../css/forms.css" rel="stylesheet">
    <link href="../css/nav.css" rel="stylesheet">
    <link href="../css/tag.css" rel="stylesheet">
    <link href="../css/responsive.css" rel="stylesheet">
    <link href="../css/notifications.css" rel="stylesheet">
    <link href="../css/admin.css" rel="stylesheet">
    <script src="../js/admin.js" defer></script>
</head>
<body>
    <?php render_nav($session, 'admin-dashboard', '../'); ?>

    <main class="container admin-dashboard">
        <header class="admin-header">
            <h1 style="margin-bottom: 1em;">Administrative Management</h1>
            <p>System monitoring, database curation, and user elevation tools.</p>
        </header>

        <nav class="admin-tabs" aria-label="Administrative sectors">
            <button class="tab-btn active" data-target="tab-users">Users</button>
            <button class="tab-btn" data-target="tab-classes">Class Catalog</button>
            <button class="tab-btn" data-target="tab-equipment">Equipment Inventory</button>
        </nav>

        <section id="tab-users" class="tab-content active">
            <div class="section-title-action">
                <h2>User List</h2>
                <div class="search-box">
                    <button onclick="adminModule.openUserModal()" class="btn btn-primary">+ Create User</button>    
                </div>
            </div>
            <div class="table-responsive">
                <table class="admin-table" id="table-users-list">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>

        <section id="tab-classes" class="tab-content">
            <div class="section-title-action">
                <h2>Class Catalog</h2>
                <button onclick="adminModule.openClassModal()" class="btn btn-primary">+ Create Class</button>
            </div>
            <div class="table-responsive">
                <table class="admin-table" id="table-classes-list">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Class Name</th>
                            <th>Category</th>
                            <th>Schedule</th>
                            <th>Trainer</th>
                            <th>Capacity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>

        <section id="tab-equipment" class="tab-content">
            <div class="section-title-action">
                <h2>Equipment Status</h2>
                <button onclick="adminModule.openEquipmentModal()" class="btn btn-primary">+ Add Item</button>
            </div>
            <div class="table-responsive">
                <table class="admin-table" id="table-equipment-list">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Machine Name</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </main>

    <div id="modal-class" class="admin-modal" role="dialog" aria-hidden="true">
        <div class="modal-content">
            <header class="modal-header">
                <h3 id="class-modal-title">Create Class</h3>
                <button type="button" onclick="adminModule.closeModals()" class="close-btn">&times;</button>
            </header>
            <form id="form-class" onsubmit="adminModule.saveClass(event)">
                <input type="hidden" name="class_id" id="input-class-id">
                
                <label>Class Name
                    <input type="text" name="name" id="input-class-name" required>
                </label>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Category</label>
                    <div class="role-selector" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem;">
                        <label class="role-card class-cat">
                            <input type="radio" name="category" id="cat-yoga" value="YOGA" checked>
                            <div class="role-content" style="padding: 0.5rem; text-align: center;"><strong>YOGA</strong></div>
                        </label>
                        <label class="role-card class-cat">
                            <input type="radio" name="category" id="cat-hiit" value="HIIT">
                            <div class="role-content" style="padding: 0.5rem; text-align: center;"><strong>HIIT</strong></div>
                        </label>
                        <label class="role-card class-cat">
                            <input type="radio" name="category" id="cat-spinning" value="SPINNING">
                            <div class="role-content" style="padding: 0.5rem; text-align: center;"><strong>SPINNING</strong></div>
                        </label>
                        <label class="role-card class-cat">
                            <input type="radio" name="category" id="cat-pilates" value="PILATES">
                            <div class="role-content" style="padding: 0.5rem; text-align: center;"><strong>PILATES</strong></div>
                        </label>
                        <label class="role-card class-cat">
                            <input type="radio" name="category" id="cat-boxing" value="BOXING">
                            <div class="role-content" style="padding: 0.5rem; text-align: center;"><strong>BOXING</strong></div>
                        </label>
                        <label class="role-card class-cat">
                            <input type="radio" name="category" id="cat-crossfit" value="CROSSFIT">
                            <div class="role-content" style="padding: 0.5rem; text-align: center;"><strong>CROSSFIT</strong></div>
                        </label>
                    </div>
                </div>
                
                <div class="form-row">
                    <label>Day
                        <select name="day" id="input-class-day" required>
                            <option value="Mon">Monday</option>
                            <option value="Tue">Tuesday</option>
                            <option value="Wed">Wednesday</option>
                            <option value="Thu">Thursday</option>
                            <option value="Fri">Friday</option>
                            <option value="Sat">Saturday</option>
                            <option value="Sun">Sunday</option>
                        </select>
                    </label>
                    <label>Capacity
                        <input type="number" name="capacity" id="input-class-capacity" min="1" required>
                        <span id="class-enrolled-help" class="form-help" style="display: block; margin-top: 0.25rem; color: #888;"></span>
                    </label>
                </div>

                <div class="form-row">
                    <label>Start Time
                        <input type="text" name="time_start" id="input-class-start" placeholder="09:00" required>
                    </label>
                    <label>End Time
                        <input type="text" name="time_end" id="input-class-end" placeholder="10:30" required>
                    </label>
                </div>

                <label>Location
                    <input type="text" name="location" id="input-class-location" placeholder="Studio A10" required>
                </label>

                <label>Trainer Assigned
                    <select name="trainer_id" id="input-class-trainer">
                        <option value="">Unassigned</option>
                        <?php foreach($trainers as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <footer class="modal-footer">
                    <button type="button" onclick="adminModule.closeModals()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </footer>
            </form>
        </div>
    </div>

   <div id="modal-equipment" class="admin-modal" role="dialog" aria-hidden="true">
        <div class="modal-content">
            <header class="modal-header">
                <h3>Equipment Management</h3>
                <button type="button" onclick="adminModule.closeModals()" class="close-btn">&times;</button>
            </header>
            
            <form id="form-equipment" onsubmit="adminModule.saveEquipment(event)" enctype="multipart/form-data">
                <input type="hidden" name="eq_id" id="input-eq-id">
                <input type="hidden" name="image_path" id="input-eq-photo-hidden">
                
                <div class="form-row" style="display: flex; gap: 1rem;">
                    <div style="flex: 1;">
                        <label>Machine Number
                            <input type="number" name="machine_number" id="input-eq-number" min="1" required>
                        </label>
                    </div>
                    <div style="flex: 2;">
                        <label>Equipment Type
                            <select name="name" id="input-eq-name" required>
                                <option value="" disabled selected>Select equipment...</option>
                                <option value="Treadmill">Treadmill</option>
                                <option value="Cable Machine">Cable Machine</option>
                                <option value="Bike">Bike</option>
                                <option value="Weight Bench">Weight Bench</option>
                                <option value="Rowing Machine">Rowing Machine</option>
                                </select>
                        </label>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem; margin-bottom: 1.5rem;">
                    <label>Operational Status</label>
                    <div class="role-selector" style="display: flex; gap: 1rem;">
                        <label class="role-card eq-available" style="flex: 1;">
                            <input type="radio" name="status" id="input-eq-avail" value="available" checked>
                            <div class="role-content">
                                <strong>Available</strong>
                                <span style="font-size: 0.85rem; opacity: 0.8; display: block; margin-top: 0.25rem;">Ready to use</span>
                            </div>
                        </label>
                        <label class="role-card eq-maintenance" style="flex: 1;">
                            <input type="radio" name="status" id="input-eq-maint" value="unavailable">
                            <div class="role-content">
                                <strong>Maintenance</strong>
                                <span style="font-size: 0.85rem; opacity: 0.8; display: block; margin-top: 0.25rem;">Out of order</span>
                            </div>
                        </label>
                    </div>
                </div>

                <footer class="modal-footer">
                    <button type="button" onclick="adminModule.closeModals()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Item</button>
                </footer>
            </form>
        </div>
    </div>

    <div id="modal-user" class="admin-modal" role="dialog" aria-hidden="true">
        <div class="modal-content">
            <header class="modal-header">
                <h3 id="user-modal-title">Create User</h3>
                <button onclick="adminModule.closeModals()" class="close-btn">&times;</button>
            </header>
            
            <form id="form-user" class="admin-form" onsubmit="adminModule.saveUser(event)">
                <input type="hidden" name="user_id" id="input-user-id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="input-user-first">First Name</label>
                        <input type="text" name="first_name" id="input-user-first" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="input-user-last">Last Name</label>
                        <input type="text" name="last_name" id="input-user-last" class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="input-user-email">Email</label>
                    <input type="email" name="email" id="input-user-email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="input-user-username">Username</label>
                    <input type="text" name="username" id="input-user-username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="input-user-password">Password</label>
                    <input type="password" name="password" id="input-user-password" class="form-control">
                    <span class="form-help">Leave blank to keep current password.</span>
                </div>

                <div class="form-group" style="margin-top: 0.5rem;">
                    <label>System Roles</label>
                    <div class="role-selector">
                        
                        <label class="role-card role-member">
                            <input type="radio" name="role" id="input-user-member" value="member" checked>
                            <div class="role-content">
                                <strong>Member</strong>
                                <span>Base Access</span>
                            </div>
                        </label>

                        <label class="role-card role-trainer">
                            <input type="radio" name="role" id="input-user-trainer" value="trainer">
                            <div class="role-content">
                                <strong>Trainer</strong>
                                <span>Classes & Grid</span>
                            </div>
                        </label>

                        <label class="role-card role-admin">
                            <input type="radio" name="role" id="input-user-admin" value="admin">
                            <div class="role-content">
                                <strong>Admin</strong>
                                <span>Full System</span>
                            </div>
                        </label>  
                    </div>
                </div>

                <footer class="modal-footer" style="margin-top: 1rem;">
                    <button type="button" onclick="adminModule.closeModals()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save User</button>
                </footer>
            </form>
        </div>
    </div>

    <?php render_footer('../'); ?>
</body>
</html>