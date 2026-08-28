<?php
namespace Agriva\Core;

class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
            session_start();
        }

        // Initialize CSRF token if not set
        if (empty($_SESSION[CSRF_TOKEN_KEY])) {
            $_SESSION[CSRF_TOKEN_KEY] = bin2hex(random_bytes(32));
        }

        // Initialize language
        if (empty($_SESSION['lang'])) {
            $_SESSION['lang'] = 'en';
        }
    }

    public static function set(string $key, mixed $value): void {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function destroy(): void {
        self::start();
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

    public static function getCsrfToken(): string {
        self::start();
        return $_SESSION[CSRF_TOKEN_KEY] ?? '';
    }

    public static function validateCsrfToken(?string $token): bool {
        self::start();
        if (empty($token) || empty($_SESSION[CSRF_TOKEN_KEY])) {
            return false;
        }
        return hash_equals($_SESSION[CSRF_TOKEN_KEY], $token);
    }

    public static function setFlash(string $type, string $message): void {
        self::start();
        $_SESSION['_flash'][$type] = $message;
    }

    public static function getFlash(string $type): ?string {
        self::start();
        if (isset($_SESSION['_flash'][$type])) {
            $msg = $_SESSION['_flash'][$type];
            unset($_SESSION['_flash'][$type]);
            return $msg;
        }
        return null;
    }

    public static function setLang(string $lang): void {
        self::start();
        if (in_array($lang, ['en', 'ta'])) {
            $_SESSION['lang'] = $lang;
        }
    }

    public static function getLang(): string {
        self::start();
        return $_SESSION['lang'] ?? 'en';
    }
}
