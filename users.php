<?php
// ===== OWNER: P2 =====
// Both actions are ADMIN ONLY (assignment: only an Admin can add users / view the users list).
require_once 'db.php';
require_admin();

$action = $_GET['action'] ?? '';

switch ($action) {

    // GET users.php?action=list
    case 'list':
        // Never send the password hash to the browser.
        $stmt = $pdo->query(
            "SELECT id, firstname, lastname, email, role, created_at
             FROM Users
             ORDER BY created_at DESC, id DESC"
        );
        json_response(true, '', $stmt->fetchAll());
        break;

    // POST users.php?action=add
    case 'add':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(false, 'Invalid request method');
        }

        // Strip tags and trim names (same approach as contacts.php). The frontend escapes on output with esc().
        $firstname = trim(strip_tags($_POST['firstname'] ?? ''));
        $lastname  = trim(strip_tags($_POST['lastname'] ?? ''));
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';   // raw: it is hashed, never displayed
        $role      = trim($_POST['role'] ?? '');

        $errors = [];
        if ($firstname === '') $errors[] = 'First name is required';
        if ($lastname === '')  $errors[] = 'Last name is required';
        if ($email === '') {
            $errors[] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address';
        }
        if ($password === '') {
            $errors[] = 'Password is required';
        } elseif (!preg_match('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/', $password)) {
            $errors[] = 'Password must be at least 8 characters and contain a number, a lowercase letter and a capital letter';
        }
        if (!in_array($role, ['Admin', 'Member'], true)) $errors[] = 'Role must be Admin or Member';
        if (strlen($firstname) > 100 || strlen($lastname) > 100) $errors[] = 'Names must be 100 characters or fewer';
        if (strlen($email) > 255) $errors[] = 'Email must be 255 characters or fewer';

        if ($errors) {
            json_response(false, implode(', ', $errors));
        }

        $stmt = $pdo->prepare("SELECT id FROM Users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            json_response(false, 'A user with that email already exists');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO Users (firstname, lastname, password, email, role, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([$firstname, $lastname, $hash, $email, $role]);
        } catch (PDOException $e) {
            // 23000 = integrity constraint (e.g. UNIQUE email added between the check and the insert)
            if ($e->getCode() === '23000') {
                json_response(false, 'A user with that email already exists');
            }
            json_response(false, 'Could not add user. Please try again.');
        }

        json_response(true, 'User added successfully');
        break;

    default:
        json_response(false, 'Unknown action');
}
