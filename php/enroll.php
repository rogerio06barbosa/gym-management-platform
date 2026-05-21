<?php
require_once 'session.php';
require_once 'db.php';

$session = new Session();

if (!$session->isLoggedIn()) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: schedule.php'); exit; }

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $session->getCsrfToken()) {
    $session->addMessage('error', 'Invalid request.');
    header('Location: schedule.php');
    exit;
}

$action   = $_POST['action']   ?? '';
$class_id = (int)($_POST['class_id'] ?? 0);
$user_id  = $session->getId();

if ($class_id <= 0 || !in_array($action, ['enroll', 'cancel'], true)) {
    header('Location: schedule.php');
    exit;
}

try {
    if ($action === 'enroll') {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT enrolled, capacity FROM classes WHERE id = :id");
        $stmt->execute([':id' => $class_id]);
        $class = $stmt->fetch();
        if (!$class) throw new Exception("Class not found.");
        if ((int)$class['enrolled'] >= (int)$class['capacity']) throw new Exception("This class is full.");
        $db->prepare("INSERT INTO class_enrollments (user_id, class_id) VALUES (:u, :c)")->execute([':u' => $user_id, ':c' => $class_id]);
        $db->prepare("UPDATE classes SET enrolled = enrolled + 1 WHERE id = :id")->execute([':id' => $class_id]);
        $db->commit();
        $session->addMessage('success', "You're enrolled! See you there.");
    } elseif ($action === 'cancel') {
        $db->beginTransaction();
        $check = $db->prepare("SELECT id FROM class_enrollments WHERE user_id = :u AND class_id = :c");
        $check->execute([':u' => $user_id, ':c' => $class_id]);
        if (!$check->fetch()) throw new Exception("You are not enrolled in this class.");
        $db->prepare("DELETE FROM class_enrollments WHERE user_id = :u AND class_id = :c")->execute([':u' => $user_id, ':c' => $class_id]);
        $db->prepare("UPDATE classes SET enrolled = MAX(0, enrolled - 1) WHERE id = :id")->execute([':id' => $class_id]);
        $db->commit();
        $session->addMessage('success', 'Enrollment cancelled.');
    }
} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    $session->addMessage('error', str_contains($e->getMessage(), 'UNIQUE') ? 'Already enrolled.' : 'Something went wrong.');
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    $session->addMessage('error', $e->getMessage());
}

header('Location: schedule.php');
exit;
