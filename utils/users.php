<?php
declare(strict_types=1);

class User {
    public int $id;
    public string $firstName;
    public string $lastName;
    public string $email;
    public ?string $username;
    public ?string $photo;
    public int $is_active = 1; 

    public function __construct(int $id, string $firstName, string $lastName, string $email, ?string $username, ?string $photo = null)
    {
      $this->id = $id;
      $this->firstName = $firstName;
      $this->lastName = $lastName;
      $this->email = $email;
      $this->username = $username;
      $this->photo = $photo;
    }

    public function name(): string {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function save(PDO $db): void {
      $stmt = $db->prepare('
        UPDATE User SET FirstName = ?, LastName = ?, Email = ?, Username = ?, Photo_path = ?
        WHERE UserId = ?
      ');

      $stmt->execute([$this->firstName, $this->lastName, $this->email, $this->username, $this->photo, $this->id]);
    }

    public function changePassword(PDO $db, string $newPassword): void {
      $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
      $stmt = $db->prepare('
        UPDATE User SET Password = ?
        WHERE UserId = ?
      ');
      $stmt->execute([$hashedPassword, $this->id]);
    }

    public static function emailExistsForOther(PDO $db, string $email, int $currentUserId): bool {
      $stmt = $db->prepare('
        SELECT UserId FROM User WHERE lower(Email) = ? AND UserId <> ?
      ');
      $stmt->execute([strtolower($email), $currentUserId]);
      return $stmt->fetch() !== false;
    }

    public static function usernameExistsForOther(PDO $db, string $username, int $currentUserId): bool {
      $stmt = $db->prepare('
        SELECT UserId FROM User WHERE lower(Username) = ? AND UserId <> ?
      ');
      $stmt->execute([strtolower($username), $currentUserId]);
      return $stmt->fetch() !== false;
    }
    
    public static function getUserWithPassword(PDO $db, string $email, string $password) : ?User {
      $stmt = $db->prepare('
        SELECT UserId, FirstName, LastName, Username, Email, Password, Photo_path, is_active
        FROM User 
        WHERE lower(Email) = ?
      ');

      $stmt->execute([strtolower($email)]);
      $userData = $stmt->fetch(PDO::FETCH_ASSOC);
  
      if ($userData && password_verify($password, $userData['Password'])) {
        $user = new User(
          (int)$userData['UserId'],
          $userData['FirstName'],
          $userData['LastName'],
          $userData['Email'],
          $userData['Username'] ?? null,
          $userData['Photo_path'] ?? null
        );

        $user->is_active = (int)$userData['is_active']; 

        return $user;
      } 
      
      return null;
    }

    public static function getUser(PDO $db, int $id) : ?User {
      $stmt = $db->prepare('
        SELECT UserId, FirstName, LastName, Email, Username, Photo_path
        FROM User 
        WHERE UserId = ?
      ');

      $stmt->execute([$id]);
      
      $userData = $stmt->fetch(PDO::FETCH_ASSOC);
      
      if ($userData) {
        return new User(
          (int)$userData['UserId'],
          $userData['FirstName'],
          $userData['LastName'],
          $userData['Email'],
          $userData['Username'] ?? null,
          $userData['Photo_path'] ?? null
        );
      }

      return null;
    }

    public static function registerUser(PDO $db, array $userData, string $rawPassword): bool {
        // Prevent duplicate emails case-insensitively
        $stmtEmail = $db->prepare('SELECT UserId FROM User WHERE lower(Email) = ?');
        $stmtEmail->execute([strtolower($userData['email'])]);
        if ($stmtEmail->fetch() !== false) {
            return false;
        }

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
        $db->prepare('UPDATE User SET Photo_path = ? WHERE UserId = ?')->execute([$path, $id]);
    }

    public static function verifyPassword(PDO $db, int $id, string $password): bool {
        $stmt = $db->prepare('SELECT Password FROM User WHERE UserId = ?');
        $stmt->execute([$id]);
        $d = $stmt->fetch(PDO::FETCH_ASSOC);
        return $d && password_verify($password, $d['Password']);
    }
}