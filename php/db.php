<?php
// Configuration of database file
$database_file = 'gym.db';

try {
    // 1. Create or open a connection to sqlite
    $db = new PDO("sqlite:" . __DIR__ . "/../database/" . $database_file);

    // 2. Configure PDO to catch errors
    // Helps debugging SQL
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 3. Configure the search default mode to Associative Arrays
    // We use $row['name'] instead of $row[1]
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // 4. OPTIONAL: Activate foreign keys if applies
    $db->exec("PRAGMA foreign_keys = ON;");

} catch (PDOException $e) {
    // If the connection fails, shows the error message
    die("Error connecting to the database: " . $e->getMessage());
}
?>