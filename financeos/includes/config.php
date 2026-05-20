<?php
// ================================================
//  includes/config.php
//  EDIT these 3 lines to match your setup:
// ================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password (blank = XAMPP default)
define('DB_NAME', 'financeos');

// Base URL — change if your folder name is different
define('BASE_URL',     'http://localhost/dransel/financeos');
define('UPLOADS_DIR',  __DIR__ . '/../uploads/');
define('UPLOADS_URL',  BASE_URL . '/uploads/');
define('OTP_EXPIRY',   10); // minutes
define('APP_NAME',     'FinanceOS');

// ---- DATABASE CONNECTION ----
function getDB(): mysqli {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($db->connect_error) {
            die('<h3 style="font-family:sans-serif;color:red;padding:40px">
                DB Error: ' . $db->connect_error . '<br><br>
                Open <b>includes/config.php</b> and check your DB_HOST, DB_USER, DB_PASS, DB_NAME.</h3>');
        }
        $db->set_charset('utf8mb4');
    }
    return $db;
}

// ---- SESSION HELPERS ----
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
}
function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']);
}
function requireLogin(): void {
    if (!isLoggedIn()) { header('Location: ' . BASE_URL . '/index.php'); exit; }
}
function getSessionUser(): array {
    startSession();
    return [
        'id'     => $_SESSION['user_id']     ?? 0,
        'name'   => $_SESSION['user_name']   ?? '',
        'email'  => $_SESSION['user_email']  ?? '',
        'avatar' => $_SESSION['user_avatar'] ?? null,
    ];
}

// ---- MISC HELPERS ----
function jsonOut(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function esc(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
