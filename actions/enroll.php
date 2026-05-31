<?php
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/security.php';

$session = new Session();

if (!$session->isLoggedIn()) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../pages/schedule.php'); exit; }

if (!verify_csrf($session)) {
    $session->addMessage('error', 'Invalid request.');
    header('Location: ../pages/schedule.php'); exit;
}

$action   = sanitize_string($_POST['action'] ?? '');
$class_id = sanitize_int($_POST['class_id'] ?? 0);
$user_id  = $session->getId();

if ($class_id <= 0 || !in_array($action, ['enroll', 'cancel', 'waitlist', 'leave_waitlist'], true)) {
    header('Location: ../pages/schedule.php'); exit;
}

function promote_from_waitlist(PDO $db, int $class_id): void {
    $stmt = $db->prepare("SELECT user_id FROM class_waitlist WHERE class_id = :cid ORDER BY joined_at ASC LIMIT 1");
    $stmt->execute([':cid' => $class_id]);
    $next = $stmt->fetch();
    if (!$next) return;

    $next_user = (int)$next['user_id'];
    $cls = $db->prepare("SELECT enrolled, capacity, name FROM classes WHERE id = :id");
    $cls->execute([':id' => $class_id]);
    $class = $cls->fetch();
    if (!$class || (int)$class['enrolled'] >= (int)$class['capacity']) return;

    $db->prepare("INSERT OR IGNORE INTO class_enrollments (user_id, class_id) VALUES (?, ?)")->execute([$next_user, $class_id]);
    $db->prepare("UPDATE classes SET enrolled = enrolled + 1 WHERE id = ?")->execute([$class_id]);
    $db->prepare("DELETE FROM class_waitlist WHERE user_id = ? AND class_id = ?")->execute([$next_user, $class_id]);

    notify($db, $next_user, 'waitlist_promoted',
        '🎉 Spot available!',
        "A spot opened up in \"" . $class['name'] . "\" and you've been automatically enrolled!"
    );
}

try {
    if ($action === 'enroll') {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT enrolled, capacity, name FROM classes WHERE id = :id");
        $stmt->execute([':id' => $class_id]);
        $class = $stmt->fetch();
        if (!$class) throw new Exception("Class not found.");
        if ((int)$class['enrolled'] >= (int)$class['capacity']) throw new Exception("This class is full. Join the waitlist instead.");

        $planStmt = $db->prepare("
            SELECT mp.max_classes_per_week
            FROM user_memberships um
            JOIN membership_plans mp ON um.plan_id = mp.id
            WHERE um.user_id = ?
        ");
        $planStmt->execute([$user_id]);
        $plan = $planStmt->fetch();
        $max_per_week = $plan ? (int)$plan['max_classes_per_week'] : 2;

        $weekCountStmt = $db->prepare("SELECT COUNT(*) FROM class_enrollments WHERE user_id = ?");
        $weekCountStmt->execute([$user_id]);
        $enrolled_count = (int)$weekCountStmt->fetchColumn();

        if ($max_per_week < 999 && $enrolled_count >= $max_per_week) {
            throw new Exception("Your membership plan allows a maximum of {$max_per_week} class" . ($max_per_week === 1 ? '' : 'es') . " per week. Upgrade your plan to enroll in more.");
        }

        $db->prepare("INSERT INTO class_enrollments (user_id, class_id) VALUES (:u, :c)")->execute([':u' => $user_id, ':c' => $class_id]);
        $db->prepare("UPDATE classes SET enrolled = enrolled + 1 WHERE id = :id")->execute([':id' => $class_id]);
        $db->commit();

        notify($db, $user_id, 'enrollment',
            '✅ Enrollment confirmed',
            "You're enrolled in \"" . $class['name'] . "\"! We'll see you there."
        );
        $session->addMessage('success', "You're enrolled in " . e($class['name']) . "!");

    } elseif ($action === 'cancel') {
        $db->beginTransaction();
        $check = $db->prepare("SELECT id FROM class_enrollments WHERE user_id = :u AND class_id = :c");
        $check->execute([':u' => $user_id, ':c' => $class_id]);
        if (!$check->fetch()) throw new Exception("You are not enrolled in this class.");

        $cls = $db->prepare("SELECT name FROM classes WHERE id = ?");
        $cls->execute([$class_id]);
        $class = $cls->fetch();

        $db->prepare("DELETE FROM class_enrollments WHERE user_id = :u AND class_id = :c")->execute([':u' => $user_id, ':c' => $class_id]);
        $db->prepare("UPDATE classes SET enrolled = MAX(0, enrolled - 1) WHERE id = :id")->execute([':id' => $class_id]);

        promote_from_waitlist($db, $class_id);
        $db->commit();

        notify($db, $user_id, 'cancellation', '❌ Enrollment cancelled', "Your enrollment in \"" . $class['name'] . "\" has been cancelled.");
        $session->addMessage('success', 'Enrollment cancelled.');

    } elseif ($action === 'waitlist') {
        $planStmt = $db->prepare("
            SELECT mp.name 
            FROM user_memberships um
            JOIN membership_plans mp ON um.plan_id = mp.id
            WHERE um.user_id = ?
        ");
        $planStmt->execute([$user_id]);
        $plan = $planStmt->fetch();

        if (!$plan || $plan['name'] !== 'Premium') {
            throw new Exception("Waitlist access requires a Premium plan. Please upgrade your membership to join.");
        }

        $stmt = $db->prepare("SELECT enrolled, capacity, name FROM classes WHERE id = :id");
        $stmt->execute([':id' => $class_id]);
        $class = $stmt->fetch();
        if (!$class) throw new Exception("Class not found.");
        if ((int)$class['enrolled'] < (int)$class['capacity']) throw new Exception("This class still has spots. Enroll directly.");

        $db->prepare("INSERT OR IGNORE INTO class_waitlist (user_id, class_id) VALUES (?, ?)")->execute([$user_id, $class_id]);

        $pos = $db->prepare("SELECT COUNT(*) FROM class_waitlist WHERE class_id = ? AND joined_at <= (SELECT joined_at FROM class_waitlist WHERE user_id = ? AND class_id = ?)");
        $pos->execute([$class_id, $user_id, $class_id]);
        $position = (int)$pos->fetchColumn();

        notify($db, $user_id, 'waitlist',
            '⏳ Added to waitlist',
            "You're #$position on the waitlist for \"" . $class['name'] . "\". We'll notify you if a spot opens."
        );
        $session->addMessage('success', "You're #$position on the waitlist for " . e($class['name']) . ".");

    } elseif ($action === 'leave_waitlist') {
        $cls = $db->prepare("SELECT name FROM classes WHERE id = ?");
        $cls->execute([$class_id]);
        $class = $cls->fetch();

        $db->prepare("DELETE FROM class_waitlist WHERE user_id = ? AND class_id = ?")->execute([$user_id, $class_id]);
        $session->addMessage('success', 'Removed from waitlist.');
    }

} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    $session->addMessage('error', str_contains($e->getMessage(), 'UNIQUE') ? 'Already enrolled or on waitlist.' : 'Something went wrong.');
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    $session->addMessage('error', $e->getMessage());
}

header('Location: ../pages/schedule.php');
exit;