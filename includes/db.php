<?php
// includes/db.php
declare(strict_types=1);

// Harden session cookies before starting the session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']), // True on HTTPS
        'httponly' => true,                      // Blocks JS from reading session cookie
        'samesite' => 'Lax'                      // Protects against CSRF
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// Store database OUTSIDE the public web folder so it cannot be downloaded
$dbDir  = dirname(__DIR__, 2) . '/private_data';
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0750, true);
}
$dbPath = $dbDir . '/minehub.sqlite';

$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

// Create users table automatically if it doesn't exist yet
$pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'user' CHECK(role IN ('user', 'creator', 'admin', 'owner')),
        creator_status TEXT NOT NULL DEFAULT 'none' CHECK(creator_status IN ('none', 'pending', 'approved', 'rejected')),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

// Helper: Generate & verify CSRF tokens for forms
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}