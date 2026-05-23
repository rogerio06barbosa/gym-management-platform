<?php
class Session {
    private array $messages;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $this->messages = $_SESSION['messages'] ?? [];
        unset($_SESSION['messages']);
    }

    public function isLoggedIn(): bool  { return isset($_SESSION['id']); }
    public function isTrainer(): bool   { return $this->getRole() === 'trainer' && isset($_SESSION['trainer_id']); }

    public function logout(): void {
        session_destroy();
        $_SESSION = [];
    }

    public function getId(): ?int        { return $_SESSION['id']         ?? null; }
    public function getName(): ?string   { return $_SESSION['name']       ?? null; }
    public function getRole(): ?string   { return $_SESSION['role']       ?? null; }
    public function getTrainerId(): ?int { return $_SESSION['trainer_id'] ?? null; }

    public function getPhoto(): ?string  { return $_SESSION['user_photo'] ?? null; }

    public function setId(int $id): void        { $_SESSION['id']         = $id; }
    public function setName(string $n): void    { $_SESSION['name']       = $n; }
    public function setRole(string $r): void    { $_SESSION['role']       = $r; }
    public function setTrainerId(int $id): void { $_SESSION['trainer_id'] = $id; }

    public function setPhoto(?string $p): void  { $_SESSION['user_photo'] = $p; }

    public function getCsrfToken(): string { return $_SESSION['csrf_token'] ?? ''; }

    public function addMessage(string $type, string $text): void {
        $_SESSION['messages'][] = ['type' => $type, 'text' => $text];
    }

    public function getMessages(): array { return $this->messages; }
}