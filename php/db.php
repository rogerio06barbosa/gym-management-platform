<?php
$database_file = 'gym.db';
try {
    $db = new PDO("sqlite:" . __DIR__ . "/../database/" . $database_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec("PRAGMA foreign_keys = ON;");
} catch (PDOException $e) {
    die("Error connecting to the database: " . $e->getMessage());
}