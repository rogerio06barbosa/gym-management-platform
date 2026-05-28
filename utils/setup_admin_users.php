<?php
require_once '../database/db.php';

$admin_accounts = [
    ['first' => 'System', 'last' => 'Admin', 'email' => 'admin@apexgym.com'],
];

$default_password = password_hash('admin123', PASSWORD_DEFAULT);

foreach ($admin_accounts as $aa) {
    
    $existing = $db->prepare("SELECT UserId FROM User WHERE lower(Email) = ?");
    $existing->execute([strtolower($aa['email'])]);
    $user = $existing->fetch();

    if ($user) {
        $user_id = $user['UserId'];
        echo "User account already exists ({$aa['email']}), checking admin status...\n";
    } else {
        $username = strtolower($aa['first'] . '.' . ($aa['last'] ?: 'gym'));

        $ins = $db->prepare("
            INSERT INTO User (FirstName, LastName, Username, Email, Password)
            VALUES (:first, :last, :username, :email, :password)
        ");
        $ins->execute([
            ':first'    => $aa['first'],
            ':last'     => $aa['last'],
            ':username' => $username,
            ':email'    => $aa['email'],
            ':password' => $default_password,
        ]);
        $user_id = (int)$db->lastInsertId();
        echo "Created user account: {$aa['email']} (id={$user_id})\n";
    }

    $checkAdmin = $db->prepare("SELECT id FROM admins WHERE user_id = ?");
    $checkAdmin->execute([$user_id]);
    $adminExists = $checkAdmin->fetch();

    if ($adminExists) {
        echo "Already linked: {$aa['first']} is already an Admin.\n";
        continue;
    }

    $link = $db->prepare("INSERT INTO admins (user_id) VALUES (:uid)");
    $link->execute([':uid' => $user_id]);
    echo "Elevated user '{$aa['first']} {$aa['last']}' (id={$user_id}) → Admin status\n";
}

echo "\nDone. Administrators can now log in with password: admin123\n";