<?php
// db.php — Core database connection + helper functions
// Safe to include from any file — all functions guarded against redeclaration

// ── SESSION (must start before anything else) ──────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── DB CONNECTION (only connect once) ──────────────────────────────
if (!isset($conn)) {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'journey_finder');

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("<div style='font-family:sans-serif;padding:30px;background:#fff3f3;border:2px solid red;border-radius:8px;margin:20px;max-width:600px'>
            <h2 style='color:red'>⚠ Database Connection Failed</h2>
            <p><strong>Error:</strong> " . htmlspecialchars($conn->connect_error) . "</p>
            <p>Please ensure WAMP/XAMPP is running and the database <strong>" . DB_NAME . "</strong> exists.</p>
        </div>");
    }

    $conn->set_charset("utf8mb4");
}

// ── HELPER FUNCTIONS (all guarded) ─────────────────────────────────

if (!function_exists('isLoggedIn')) {
    function isLoggedIn(): bool {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin(): void {
        if (!isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin(): void {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: index.php");
            exit();
        }
    }
}

if (!function_exists('requirePartner')) {
    function requirePartner(): void {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['partner', 'admin'])) {
            header("Location: login.php");
            exit();
        }
    }
}

if (!function_exists('clean')) {
    function clean(mysqli $conn, string $val): string {
        return $conn->real_escape_string(trim($val));
    }
}

if (!function_exists('formatINR')) {
    function formatINR(float $amount): string {
        return '₹' . number_format($amount, 0, '.', ',');
    }
}

if (!function_exists('generateRef')) {
    function generateRef(string $prefix = 'JF'): string {
        return $prefix . strtoupper(substr(md5(uniqid('', true)), 0, 8));
    }
}

if (!function_exists('getUser')) {
    function getUser(): array {
        return [
            'id'       => $_SESSION['user_id']   ?? null,
            'name'     => $_SESSION['full_name']  ?? '',
            'email'    => $_SESSION['email']      ?? '',
            'role'     => $_SESSION['role']       ?? 'user',
            'is_vip'   => $_SESSION['is_vip']     ?? 0,
        ];
    }
}

if (!function_exists('flashMessage')) {
    function flashMessage(string $msg, string $type = 'success'): void {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
    }
}

if (!function_exists('getFlash')) {
    function getFlash(): ?array {
        if (isset($_SESSION['flash'])) {
            $f = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $f;
        }
        return null;
    }
}