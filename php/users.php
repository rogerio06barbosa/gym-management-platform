<?php
  declare(strict_types = 1);

  class User {
    public int $id;
    public string $firstName;
    public string $lastName;
    public string $email;
    public ?string $username;
    public ?string $photo;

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
        UPDATE User SET FirstName = ?, LastName = ?, Email = ?, Username = ?, Photo = ?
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
        SELECT UserId, FirstName, LastName, Username, Email, Password, Photo
        FROM User 
        WHERE lower(Email) = ?
      ');

      $stmt->execute([strtolower($email)]);
      $userData = $stmt->fetch(PDO::FETCH_ASSOC);
  
      if ($userData && password_verify($password, $userData['Password'])) {
        return new User(
          (int)$userData['UserId'],
          $userData['FirstName'],
          $userData['LastName'],
          $userData['Email'],
          $userData['Username'] ?? null,
          $userData['Photo'] ?? null
        );
      } 
      
      return null;
    }

    public static function getUser(PDO $db, int $id) : ?User {
      $stmt = $db->prepare('
        SELECT UserId, FirstName, LastName, Email, Username, Photo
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
          $userData['Photo'] ?? null
        );
      }

      return null;
    }

    public static function registerUser(PDO $db, array $userData, string $rawPassword): bool {
      $hashedPassword = password_hash($rawPassword, PASSWORD_DEFAULT);
  
      $stmt = $db->prepare('
          INSERT INTO User (FirstName, LastName, Username, Email, Password)
          VALUES (?, ?, ?, ?, ?)
      ');
  
      try {
          return $stmt->execute([
              $userData['firstName'],
              $userData['lastName'],
              $userData['username'] ?? null,
              $userData['email'],
              $hashedPassword
          ]);
      } catch (PDOException $e) {
          return false; 
      }
    }
  }
?>