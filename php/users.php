<?php
declare(strict_types=1);

class User {
    public int $id;
    public string $firstName;
    public string $lastName;
    public string $email;
    public ?string $username;
    public ?string $photo_path;

    public function __construct(int $id, string $firstName, string $lastName, string $email, ?string $username, ?string $photo_path = null) {
        $this->id         = $id;
        $this->firstName  = $firstName;
        $this->lastName   = $lastName;
        $this->email      = $email;
        $this->username   = $username;
        $this->photo_path = $photo_path;
    }

    public function name(): string {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function initials(): string {
        return strtoupper(substr($this->firstName, 0, 1) . substr($this->lastName, 0, 1));
    }

    public static function getUserWithPassword(PDO $db, string $email, string $password): ?User {
        $stmt = $db->prepare('SELECT UserId, FirstName, LastName, Username, Email, Password, photo_path FROM User WHERE lower(Email) = ?');
        $stmt->execute([strtolower($email)]);
        $d = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($d && password_verify($password, $d['Password'])) {
            return new User((int)$d['UserId'], $d['FirstName'], $d['LastName'], $d['Email'], $d['Username'] ?? null, $d['photo_path'] ?? null);
        }
        return null;
    }

    public static function getUser(PDO $db, int $id): ?User {
        $stmt = $db->prepare('SELECT UserId, FirstName, LastName, Email, Username, photo_path FROM User WHERE UserId = ?');
        $stmt->execute([$id]);
        $d = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($d) {
            return new User((int)$d['UserId'], $d['FirstName'], $d['LastName'], $d['Email'], $d['Username'] ?? null, $d['photo_path'] ?? null);
        }
        return null;
    }

    public static function registerUser(PDO $db, array $userData, string $rawPassword): bool {
        $hash = password_hash($rawPassword, PASSWORD_DEFAULT);
        $stmt = $db->prepare('INSERT INTO User (FirstName, LastName, Username, Email, Password) VALUES (?, ?, ?, ?, ?)');
        try {
            return $stmt->execute([$userData['firstName'], $userData['lastName'], $userData['username'] ?? null, $userData['email'], $hash]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function updateProfile(PDO $db, int $id, string $firstName, string $lastName, string $username): bool {
        $stmt = $db->prepare('UPDATE User SET FirstName = ?, LastName = ?, Username = ? WHERE UserId = ?');
        return $stmt->execute([$firstName, $lastName, $username, $id]);
    }

    public static function updatePassword(PDO $db, int $id, string $newPassword): void {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $db->prepare('UPDATE User SET Password = ? WHERE UserId = ?')->execute([$hash, $id]);
    }

    public static function updatePhoto(PDO $db, int $id, string $path): void {
        $db->prepare('UPDATE User SET photo_path = ? WHERE UserId = ?')->execute([$path, $id]);
    }

    public static function verifyPassword(PDO $db, int $id, string $password): bool {
        $stmt = $db->prepare('SELECT Password FROM User WHERE UserId = ?');
        $stmt->execute([$id]);
        $d = $stmt->fetch(PDO::FETCH_ASSOC);
        return $d && password_verify($password, $d['Password']);
    }
}