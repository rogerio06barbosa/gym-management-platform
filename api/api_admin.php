<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/security.php';
require_once __DIR__ . '/../utils/users.php';

header('Content-Type: application/json');

$session = new Session();

if (!$session->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthenticated access.']);
    exit;
}

$checkAdmin = $db->prepare("SELECT id FROM admins WHERE user_id = ?");
$checkAdmin->execute([$session->getId()]);
if (!$checkAdmin->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized operation.']);
    exit;
}

$action = sanitize_string($_GET['action'] ?? $_POST['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    if ($action === 'list_users') {
        $stmt = $db->query("
            SELECT u.UserId, u.FirstName, u.LastName, u.Email, u.Username, u.is_active,
                   (SELECT COUNT(*) FROM admins a WHERE a.user_id = u.UserId) as is_admin,
                   (SELECT id FROM trainers t WHERE t.user_id = u.UserId) as trainer_id
            FROM User u ORDER BY u.UserId DESC
        ");
        echo json_encode(['users' => $stmt->fetchAll()]);
        exit;
    }

    if ($action === 'list_classes') {
        $stmt = $db->query("
            SELECT c.*, t.name as trainer_name 
            FROM classes c 
            LEFT JOIN trainers t ON c.trainer_id = t.id
            ORDER BY c.id DESC
        ");
        echo json_encode(['classes' => $stmt->fetchAll()]);
        exit;
    }

    if ($action === 'list_equipment') {
        $stmt = $db->query("SELECT * FROM equipment ORDER BY name ASC");
        echo json_encode(['equipment' => $stmt->fetchAll()]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $csrfToken = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    
    if (empty($csrfToken) || $csrfToken !== $session->getCsrfToken()) {
        http_response_code(403);
        echo json_encode(['error' => 'CSRF verification failure. Operation canceled.']);
        exit;
    }

    if ($action === 'toggle_user_status') {
        $user_id = sanitize_int($_POST['user_id'] ?? 0);

        if ($user_id === $session->getId()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Cannot deactivate your own Admin account.']);
            exit;
        }

        $stmt = $db->prepare("UPDATE User SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE UserId = ?");
        $stmt->execute([$user_id]);

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'save_user') {
        $user_id    = sanitize_int($_POST['user_id'] ?? 0);
        $first_name = sanitize_string($_POST['first_name'] ?? '');
        $last_name  = sanitize_string($_POST['last_name'] ?? '');
        $email      = sanitize_email($_POST['email'] ?? '');
        $username   = sanitize_string($_POST['username'] ?? '');
        $password   = $_POST['password'] ?? ''; 
        
        $role       = sanitize_string($_POST['role'] ?? '');
        $is_member = ($role === 'member') ? 1 : 0;
        $is_trainer = ($role === 'trainer') ? 1 : 0;
        $is_admin   = ($role === 'admin') ? 1 : 0;

        if (empty($email) || empty($first_name)) {
            echo json_encode(['error' => 'Please fill in all required fields.']);
            exit;
        }
        if (!$is_member && (!$is_trainer && !$is_admin)) {
            echo json_encode(['error' => 'You must assign at least one system role to the user.']);
            exit;
        }

        // Prevent duplicate emails case-insensitively
        if ($user_id > 0) {
            if (User::emailExistsForOther($db, $email, $user_id)) {
                echo json_encode(['error' => 'This email is already registered to another account.']);
                exit;
            }
        } else {
            $stmtEmail = $db->prepare('SELECT UserId FROM User WHERE lower(Email) = ?');
            $stmtEmail->execute([strtolower($email)]);
            if ($stmtEmail->fetch() !== false) {
                echo json_encode(['error' => 'This email is already registered to another account.']);
                exit;
            }
        }

        try {
            $db->beginTransaction();

            if ($user_id > 0) {
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE User SET FirstName=?, LastName=?, Email=?, Username=?, Password=? WHERE UserId=?");
                    $stmt->execute([$first_name, $last_name, $email, $username, $hash, $user_id]);
                } else {
                    $stmt = $db->prepare("UPDATE User SET FirstName=?, LastName=?, Email=?, Username=? WHERE UserId=?");
                    $stmt->execute([$first_name, $last_name, $email, $username, $user_id]);
                }
            } else {
                if (empty($password)) {
                    throw new Exception("Password is required for new accounts.");
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO User (FirstName, LastName, Email, Username, Password, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                $stmt->execute([$first_name, $last_name, $email, $username, $hash]);
                $user_id = $db->lastInsertId();
            }

            $full_name = trim($first_name . ' ' . $last_name);
            if ($is_trainer) {
                $chk = $db->prepare("SELECT id FROM trainers WHERE user_id = ?");
                $chk->execute([$user_id]);
                if (!$chk->fetch()) {
                    $ins = $db->prepare("INSERT INTO trainers (user_id, name) VALUES (?, ?)");
                    $ins->execute([$user_id, $full_name]);
                } else {
                    $db->prepare("UPDATE trainers SET name = ? WHERE user_id = ?")
                       ->execute([$full_name, $user_id]);
                }
            } else {
                $db->prepare("DELETE FROM trainers WHERE user_id = ?")->execute([$user_id]);
            }

            if ($is_admin) {
                $chkAdmin = $db->prepare("SELECT id FROM admins WHERE user_id = ?");
                $chkAdmin->execute([$user_id]);
                if (!$chkAdmin->fetch()) {
                    $db->prepare("INSERT INTO admins (user_id) VALUES (?)")->execute([$user_id]);
                }
            } else {
                if ($user_id > 0 && $user_id === $session->getId()) {
                    throw new Exception("You cannot remove your own Administrator privileges.");
                }
                $db->prepare("DELETE FROM admins WHERE user_id = ?")->execute([$user_id]);
            }

            $db->commit();
            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
    }

    if ($action === 'save_class') {
        $class_id   = sanitize_int($_POST['class_id'] ?? 0);
        $name       = sanitize_string($_POST['name'] ?? '');
        $category   = strtoupper(sanitize_string($_POST['category'] ?? ''));
        $day        = sanitize_string($_POST['day'] ?? '');
        $time_start = sanitize_string($_POST['time_start'] ?? '');
        $time_end   = sanitize_string($_POST['time_end'] ?? '');
        $location   = sanitize_string($_POST['location'] ?? '');
        $trainer_id = sanitize_int($_POST['trainer_id'] ?? 0) ?: null;
        $capacity   = sanitize_int($_POST['capacity'] ?? 10);

        $category_images = [
            'YOGA'     => '../content/images/yoga.jpg',
            'HIIT'     => '../content/images/hiit.jpg',
            'SPINNING' => '../content/images/spinning.jpg',
            'PILATES'  => '../content/images/pilates.jpeg',
            'BOXING'   => '../content/images/boxing.jpeg',
            'CROSSFIT' => '../content/images/crossfit.jpg',
        ];
        $image_path = $category_images[$category] ?? '../content/images/logo2_nobg.png';

        if ($class_id > 0) {
            $stmt = $db->prepare("
                UPDATE classes
                SET name = ?, category = ?, day = ?, time_start = ?, time_end = ?, location = ?, capacity = ?, trainer_id = ?, image_path = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $category, $day, $time_start, $time_end, $location, $capacity, $trainer_id, $image_path, $class_id]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO classes (name, category, day, time_start, time_end, location, capacity, trainer_id, image_path)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $category, $day, $time_start, $time_end, $location, $capacity, $trainer_id, $image_path]);
        }

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'delete_class') {
        $class_id = sanitize_int($_POST['class_id'] ?? 0);
        $db->prepare("DELETE FROM classes WHERE id = ?")->execute([$class_id]);
        $db->prepare("DELETE FROM class_enrollments WHERE class_id = ?")->execute([$class_id]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'save_equipment') {
        $eq_id          = sanitize_int($_POST['eq_id'] ?? 0);
        $machine_number = sanitize_string($_POST['machine_number'] ?? ''); 
        $name           = sanitize_string($_POST['name'] ?? '');
        $status         = sanitize_string($_POST['status'] ?? 'available');
        $image_file     = sanitize_string($_POST['image_path'] ?? 'logo2_nobg.png');   
        $image_path = (strpos($image_file, '../') === 0) ? $image_file : '../content/images/' . $image_file;

       try {
            if ($eq_id > 0) {
                $stmt = $db->prepare("UPDATE equipment SET machine_number = ?, name = ?, status = ?, image_path = ? WHERE id = ?");
                $stmt->execute([$machine_number, $name, $status, $image_path, $eq_id]);
            } else {
                $stmt = $db->prepare("INSERT INTO equipment (machine_number, name, status, image_path) VALUES (?, ?, ?, ?)");
                $stmt->execute([$machine_number, $name, $status, $image_path]);
            }
            
            echo json_encode(['success' => true]);
            exit;
            
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false || $e->getCode() == 23000) {
                http_response_code(400);
                echo json_encode(['error' => 'Already exist an equipment with this number.']);
                exit;
            }
            
            http_response_code(500);
            echo json_encode(['error' => 'Database error. Contact admin.']);
            exit;
        }
    }

    if ($action === 'delete_equipment') {
        $eq_id = sanitize_int($_POST['eq_id'] ?? 0);
        $db->prepare("DELETE FROM equipment WHERE id = ?")->execute([$eq_id]);
        echo json_encode(['success' => true]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['error' => 'Malformed query action request.']);