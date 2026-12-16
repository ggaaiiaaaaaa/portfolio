<?php
/**
 * Authentication & Session Security Handler
 * Provides secure credentials verification, session regeneration, and CSRF protection
 */

declare(strict_types=1);

namespace Portfolio;

use PDO;

class Auth {
    public static function check(): bool {
        return !empty($_SESSION['user_id']) && !empty($_SESSION['logged_in']);
    }

    public static function user(): ?array {
        if (!self::check()) {
            return null;
        }

        $db = Database::getInstance();
        return $db->fetchOne("SELECT id, username, email, role, last_login FROM users WHERE id = ?", [$_SESSION['user_id']]);
    }

    public static function login(string $username, string $password): bool {
        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT id, username, email, password_hash, role FROM users WHERE username = ? OR email = ? LIMIT 1",
            [$username, $username]
        );

        if (!$user) {
            return false;
        }

        if (password_verify($password, $user['password_hash'])) {
            // Prevent Session Fixation attack
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;

            // Update last login timestamp
            $db->executeQuery("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);

            return true;
        }

        return false;
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    public static function csrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function requireAuth(bool $isApi = false): void {
        if (!self::check()) {
            if ($isApi) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Unauthorized access. Please log in.']);
                exit;
            } else {
                header('Location: ' . BASE_URL . '/admin.php?error=unauthorized');
                exit;
            }
        }
    }
}
