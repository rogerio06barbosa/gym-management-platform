<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_id'])) {
    $class_id = (int) $_POST['class_id'];
    $user_id = $_SESSION['user_id']; 

    try {
        $db->beginTransaction();

        $stmt = $db->prepare("SELECT enrolled, capacity FROM classes WHERE id = :class_id FOR UPDATE");
        $stmt->bindValue(':class_id', $class_id);
        $stmt->execute();
        $class = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$class) {
            throw new Exception("Class not found.");
        }

        if ($class['enrolled'] >= $class['capacity']) {
            throw new Exception("Class full.");
        }

        $insertStmt = $db->prepare("INSERT INTO class_enrollments (user_id, class_id) VALUES (:user_id, :class_id)");
        $insertStmt->bindValue(':user_id', $user_id);
        $insertStmt->bindValue(':class_id', $class_id);
        $insertStmt->execute();

        $updateStmt = $db->prepare("UPDATE classes SET enrolled = enrolled + 1 WHERE id = :class_id");
        $updateStmt->bindValue(':class_id', $class_id);
        $updateStmt->execute();

        $db->commit();
        
        $_SESSION['success_message'] = "Enrollment completed successfully!";
        header('Location: schedule.php');

    } catch (PDOException $e) {
        $db->rollBack();
        if ($e->getCode() == 23000) {
            $_SESSION['error_message'] = "Already enrolled on this class.";
        } else {
            $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        }
        header('Location: schedule.php');
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: schedule.php');
        exit;
    }
} else {
    header('Location: schedule.php');
    exit;
}
?>