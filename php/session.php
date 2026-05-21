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

    public function isLoggedIn(): bool {
        return isset($_SESSION['id']);
    }

    public function logout(): void {
        session_destroy();
        $_SESSION = [];
    }

    public function getId(): ?int {
        return $_SESSION['id'] ?? null;
    }

    public function getName(): ?string {
        return $_SESSION['name'] ?? null;
    }

    public function getRole(): ?string {
        return $_SESSION['role'] ?? null;
    }

    public function setId(int $id): void {
        $_SESSION['id'] = $id;
    }

    public function setName(string $name): void {
        $_SESSION['name'] = $name;
    }

    public function setRole(string $role): void {
        $_SESSION['role'] = $role;
    }

    public function getCsrfToken(): string {
        return $_SESSION['csrf_token'] ?? '';
    }

    public function addMessage(string $type, string $text): void {
        $_SESSION['messages'][] = ['type' => $type, 'text' => $text];
    }

    public function getMessages(): array {
        return $this->messages;
    }
}