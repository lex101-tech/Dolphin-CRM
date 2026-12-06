<?php
// ===== OWNER: P1 =====
// Shared by every PHP file: require_once 'db.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$host = 'localhost';
$dbname = 'dolphin_crm';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Standard JSON reply. EVERYONE uses this so app.js can rely on one format.
function json_response($success, $message = '', $data = []) {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

function require_login() {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        json_response(false, 'Not logged in');
    }
}

function require_admin() {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'Admin') {
        http_response_code(403);
        json_response(false, 'Admins only');
    }
}

// Trim + strip tags. Still ALWAYS use prepared statements for SQL.
// HTML-escapes its input. Don't use before saving to the DB (esc() in app.js already escapes on output).
function clean($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// TO DO (P1): optional - add any other shared helpers the team asks for.
