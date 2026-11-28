<?php
// ===== OWNER: P2 =====
// Both actions are ADMIN ONLY (assignment: only an Admin can add users / view the users list).
require_once 'db.php';
require_admin();

$action = $_GET['action'] ?? '';

switch ($action) {

    // GET users.php?action=list
    case 'list':
        // TO DO (P2): SELECT id, firstname, lastname, email, role, created_at FROM Users ORDER BY created_at DESC
        // TO DO (P2): json_response(true, '', $rows)
        break;

    // POST users.php?action=add
    case 'add':
        $firstname = clean($_POST['firstname'] ?? '');
        $lastname  = clean($_POST['lastname'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $role      = $_POST['role'] ?? '';

        // TO DO (P2): validate every field is non-empty
        // TO DO (P2): validate email with filter_var($email, FILTER_VALIDATE_EMAIL)
        // TO DO (P2): validate role is exactly 'Admin' or 'Member'
        // TO DO (P2): password regex (8+ chars, 1 number, 1 letter, 1 capital):
        //            preg_match('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/', $password)
        // TO DO (P2): reject if the email already exists
        // TO DO (P2): $hash = password_hash($password, PASSWORD_DEFAULT);
        // TO DO (P2): INSERT INTO Users (...) with a prepared statement
        // TO DO (P2): json_response(true, 'User added successfully')  /  json_response(false, 'specific error')
        break;

    default:
        json_response(false, 'Unknown action');
}
