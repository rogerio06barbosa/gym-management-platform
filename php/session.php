<?php
  class Session {
    private array $messages;

    public function __construct() {
      if (session_status() === PHP_SESSION_NONE) {
          session_start();
      }

      $this->messages = $_SESSION['messages'] ?? array();
      unset($_SESSION['messages']);
    }

    public function isLoggedIn() : bool {
      return isset($_SESSION['id']);    
    }

    public function logout() {
      session_destroy();
      $_SESSION = array(); 
    }

    public function getId() : ?int {
      return $_SESSION['id'] ?? null;    
    }

    public function getName() : ?string {
      return $_SESSION['name'] ?? null;
    }

    public function setId(int $id) {
      $_SESSION['id'] = $id;
    }

    public function setName(string $name) {
      $_SESSION['name'] = $name;
    }

    public function addMessage(string $type, string $text) {
      $_SESSION['messages'][] = array('type' => $type, 'text' => $text);
    }

    public function getMessages() {
      return $this->messages;
    }
  }
?>