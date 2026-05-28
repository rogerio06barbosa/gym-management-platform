<?php
require_once '../database/db.php';

$trainer_accounts = [
    ['trainer_name' => 'Gonçalo Azevedo', 'first' => 'Gonçalo',  'last' => 'Azevedo',  'email' => 'goncalo@apexgym.com'],
    ['trainer_name' => 'Rogério Barbosa', 'first' => 'Rogério',  'last' => 'Barbosa',  'email' => 'rogerio@apexgym.com'],
    ['trainer_name' => 'João Mucha',      'first' => 'João',     'last' => 'Mucha',    'email' => 'joao@apexgym.com'],
    ['trainer_name' => 'JCL',             'first' => 'JCL',      'last' => '',         'email' => 'jcl@apexgym.com'],
];

$default_password = password_hash('trainer123', PASSWORD_DEFAULT);

foreach ($trainer_accounts as $ta) {
    $check = $db->prepare("SELECT id, user_id FROM trainers WHERE lower(name) = ?");
    $check->execute([strtolower($ta['trainer_name'])]);
    $trainer = $check->fetch();

    if (!$trainer) {
        echo "Trainer not found in database: {$ta['trainer_name']}\n";
        continue;
    }

    if ($trainer['user_id']) {
        echo "Already linked: {$ta['trainer_name']} → user #{$trainer['user_id']}\n";
        continue;
    }

    $existing = $db->prepare("SELECT UserId FROM User WHERE lower(Email) = ?");
    $existing->execute([strtolower($ta['email'])]);
    $user = $existing->fetch();

    if ($user) {
        $user_id = $user['UserId'];
        echo "User account already exists ({$ta['email']}), linking...\n";
    } else {
        $username = strtolower($ta['first'] . '.' . ($ta['last'] ?: 'gym'));

        $ins = $db->prepare("
            INSERT INTO User (FirstName, LastName, Username, Email, Password)
            VALUES (:first, :last, :username, :email, :password)
        ");
        $ins->execute([
            ':first'    => $ta['first'],
            ':last'     => $ta['last'],
            ':username' => $username,
            ':email'    => $ta['email'],
            ':password' => $default_password,
        ]);
        $user_id = (int)$db->lastInsertId();
        echo "Created user account: {$ta['email']} (id={$user_id})\n";
    }

    $link = $db->prepare("UPDATE trainers SET user_id = :uid WHERE id = :tid");
    $link->execute([':uid' => $user_id, ':tid' => $trainer['id']]);
    echo "Linked trainer '{$ta['trainer_name']}' → user #{$user_id}\n";
}

echo "\nDone. Trainers can now log in with password: trainer123\n";