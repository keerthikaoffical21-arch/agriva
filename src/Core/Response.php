<?php
namespace Agriva\Core;

class Response {
    public static function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public static function success(string $messageEn, string $messageTa, array $extra = [], int $statusCode = 200): void {
        self::json(array_merge([
            'success' => true,
            'message_en' => $messageEn,
            'message_ta' => $messageTa,
            'message' => Session::getLang() === 'ta' ? $messageTa : $messageEn
        ], $extra), $statusCode);
    }

    public static function error(string $messageEn, string $messageTa, array $extra = [], int $statusCode = 400): void {
        self::json(array_merge([
            'success' => false,
            'message_en' => $messageEn,
            'message_ta' => $messageTa,
            'message' => Session::getLang() === 'ta' ? $messageTa : $messageEn
        ], $extra), $statusCode);
    }

    public static function redirect(string $url): void {
        header("Location: $url");
        exit;
    }

    public static function render(string $viewPath, array $data = []): void {
        extract($data);
        $fullPath = VIEWS_PATH . '/' . ltrim($viewPath, '/') . '.php';

        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo "<h1>View not found: " . htmlspecialchars($viewPath) . "</h1>";
            exit;
        }

        // Global variables available in all views
        $currentUser = Auth::user();
        $isLoggedIn = Auth::isLoggedIn();
        $currentRole = Auth::role();
        $currentLang = Session::getLang();
        $csrfToken = Session::getCsrfToken();

        require $fullPath;
        exit;
    }
}
