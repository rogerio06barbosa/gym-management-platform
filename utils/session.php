<?php
class Session {
    private array $messages;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => false,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            session_start();
        }

        if (empty($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
            session_regenerate_id(true);
        } elseif (time() - $_SESSION['_created'] > 1800) {
            $_SESSION['_created'] = time();
            session_regenerate_id(true);
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->messages = $_SESSION['messages'] ?? [];
        unset($_SESSION['messages']);
    }

    public function isLoggedIn(): bool  { return isset($_SESSION['id']); }
    public function isTrainer(): bool   { return $this->getRole() === 'trainer' && isset($_SESSION['trainer_id']); }
    public function isAdmin(): bool   { return $this->getRole() === 'admin'; }

    public function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']
            );
        }
        session_destroy();
    }

    public function getId(): ?int        { return $_SESSION['id']         ?? null; }
    public function getName(): ?string   { return $_SESSION['name']       ?? null; }
    public function getRole(): ?string   { return $_SESSION['role']       ?? null; }
    public function getTrainerId(): ?int { return $_SESSION['trainer_id'] ?? null; }
    public function getAdminId(): ?int { return $_SESSION['admin_id'] ?? null; }
    public function getPhoto(): ?string  { return $_SESSION['user_photo'] ?? null; }

    public function setId(int $id): void        { $_SESSION['id']         = $id; }
    public function setName(string $n): void    { $_SESSION['name']       = $n; }
    public function setRole(string $r): void    { $_SESSION['role']       = $r; }
    public function setTrainerId(int $id): void { $_SESSION['trainer_id'] = $id; }
    public function setAdminId(int $id): void { $_SESSION['admin_id'] = $id; }
    public function setPhoto(?string $p): void  { $_SESSION['user_photo'] = $p; }

    public function getCsrfToken(): string { return $_SESSION['csrf_token'] ?? ''; }

    public function addMessage(string $type, string $text): void {
        $_SESSION['messages'][] = ['type' => $type, 'text' => $text];
    }

    public function getMessages(): array { return $this->messages; }
}