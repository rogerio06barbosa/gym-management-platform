<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/security.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$where  = [];
$params = [];

$category = sanitize_string($_GET['category'] ?? '');
$trainer  = sanitize_int($_GET['trainer']  ?? 0);
$day      = sanitize_string($_GET['day']   ?? '');
$time     = sanitize_string($_GET['time']  ?? '');

if ($category !== '') { $where[] = 'c.category = ?'; $params[] = strtoupper($category); }
if ($trainer > 0)     { $where[] = 'c.trainer_id = ?'; $params[] = $trainer; }
if ($day !== '')      { $where[] = 'c.day = ?'; $params[] = $day; }
if ($time !== '') {
    switch ($time) {
        case 'morning':   $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) < 12"; break;
        case 'afternoon': $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) BETWEEN 12 AND 17"; break;
        case 'evening':   $where[] = "CAST(substr(c.time_start,1,2) AS INTEGER) >= 18"; break;
    }
}

$sql = "SELECT c.id, c.enrolled, c.capacity FROM classes c"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

$stmt = $db->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();

echo json_encode(['classes' => $classes]);