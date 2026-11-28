<?php
// ===== OWNER: P1 =====
// Matches Figure 1: top bar, "Login" heading, email, password, Login button, copyright footer.
require_once 'db.php';

$action = $_GET['action'] ?? '';

// ---- LOGOUT (called with fetch from app.js) ----
if ($action === 'logout') {
    // TO DO (P1): session_unset(); session_destroy();
    // TO DO (P1): json_response(true, 'Logged out');   (app.js then sends the browser to login.php)
    exit;
}

// ---- LOGIN (POST via AJAX) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // TO DO (P1): validate email format + non-empty password
    // TO DO (P1): SELECT * FROM Users WHERE email = ?   (prepared statement)
    // TO DO (P1): password_verify($password, $row['password'])
    // TO DO (P1): on success: $_SESSION['user_id'], $_SESSION['role'], $_SESSION['name']; session_regenerate_id(true);
    // TO DO (P1): json_response(true, 'Login successful')  /  json_response(false, 'Invalid email or password')
    exit;
}

if (!empty($_SESSION['user_id'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dolphin CRM - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="topbar">🐬 Dolphin CRM</header>

    <main class="login-box">
        <h1>Login</h1>
        <div id="login-message"></div>
        <form id="login-form">
            <input type="email" name="email" placeholder="Email address" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" class="btn btn-primary">Login</button>
        </form>
    </main>

    <footer class="footer">Copyright © 2026 Dolphin CRM</footer>

    <script>
    // TODO (P1): on submit -> preventDefault(), fetch('login.php?action=login', {method:'POST', body:new FormData(form)})
    // TODO (P1): if result.success -> window.location = 'index.php'; else show result.message in #login-message
    </script>
</body>
</html>
