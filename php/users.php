<?php
  declare(strict_types = 1);

  class User {
    public int $id;
    public string $firstName;
    public string $lastName;
    public string $address;
    public string $city;
    public string $state;
    public string $country;
    public string $postalcode;
    public string $phone;
    public string $email;

    public function __construct(int $id, string $firstName, string $lastName, ?string $address, ?string $city, ?string $state, ?string $country, ?string $postalcode, ?string $phone, string $email)
    {
      $this->id = $id;
      $this->firstName = $firstName;
      $this->lastName = $lastName;
      $this->address = $address ?? '';
      $this->city = $city ?? '';
      $this->state = $state ?? '';
      $this->country = $country ?? '';
      $this->postalcode = $postalcode ?? '';
      $this->phone = $phone ?? '';
      $this->email = $email;
    }

    public function name(): string {
      return $this->firstName . ' ' . $this->lastName;
    }

    public function save(PDO $db): void {
      $stmt = $db->prepare('
        UPDATE User SET FirstName = ?, LastName = ?
        WHERE UserId = ?
      ');

      $stmt->execute([$this->firstName, $this->lastName, $this->id]);
    }
    
    public static function getUserWithPassword(PDO $db, string $email, string $password) : ?User {
      $stmt = $db->prepare('
        SELECT UserId, FirstName, LastName, Address, City, State, Country, PostalCode, Phone, Email, Password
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
          $userData['Address'],
          $userData['City'],
          $userData['State'],
          $userData['Country'],
          $userData['PostalCode'],
          $userData['Phone'],
          $userData['Email']
        );
      } 
      
      return null;
    }

    public static function getUser(PDO $db, int $id) : ?User {
      $stmt = $db->prepare('
        SELECT UserId, FirstName, LastName, Address, City, State, Country, PostalCode, Phone, Email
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
          $userData['Address'],
          $userData['City'],
          $userData['State'],
          $userData['Country'],
          $userData['PostalCode'],
          $userData['Phone'],
          $userData['Email']
        );
      }

      return null;
    }

    public static function registerUser(PDO $db, array $userData, string $rawPassword): bool {
      $hashedPassword = password_hash($rawPassword, PASSWORD_DEFAULT);
  
      $stmt = $db->prepare('
          INSERT INTO User (FirstName, LastName, Address, City, State, Country, PostalCode, Phone, Email, Password)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      ');
  
      try {
          return $stmt->execute([
              $userData['firstName'],
              $userData['lastName'],
              $userData['address'],
              $userData['city'],
              $userData['state'],
              $userData['country'],
              $userData['postalcode'],
              $userData['phone'],
              $userData['email'],
              $hashedPassword 
          ]);
      } catch (PDOException $e) {
          return false; 
      }
    }
  }
?>