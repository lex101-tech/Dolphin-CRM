<?php
// ===== OWNER: P1 =====
// Matches Figure 1: top bar, "Login" heading, email, password, Login button, copyright footer.
require_once 'db.php';

$action = $_GET['action'] ?? '';

// ---- LOGOUT (called with fetch from app.js) ----
if ($action === 'logout') {
    // TO DO (P1): session_unset(); session_destroy();
    // TO DO (P1): json_response(true, 'Logged out');   (app.js then sends the browser to login.php)
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    json_response(true, 'Logged out');   // app.js then sends the browser to login.php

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
    $errors = [];
    if ($email === '') {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address';
    }
    if ($password === '') $errors[] = 'Password is required';

    if ($errors) {
        json_response(false, implode(', ', $errors));
    }

    $stmt = $pdo->prepare("SELECT id, firstname, lastname, password, role FROM Users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Same message for "no such user" and "wrong password" so attackers can't tell which emails exist
    if (!$user || !password_verify($password, $user['password'])) {
        json_response(false, 'Invalid email or password');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['name']    = $user['firstname'] . ' ' . $user['lastname'];

    json_response(true, 'Login successful');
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
    
    // app.js is NOT loaded on this page, so this file has its own tiny message helper.
    const form = document.getElementById('login-form');
    const msgBox = document.getElementById('login-message');

    function showLoginMessage(text) {
        const div = document.createElement('div');
        div.className = 'message error';
        div.textContent = text;          // textContent = safe, no HTML injection
        msgBox.replaceChildren(div);
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();              // no page refresh
        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        try {
            const response = await fetch('login.php?action=login', {
                method: 'POST',
                body: new FormData(form)
            });
            const result = await response.json();
            if (result.success) {
                window.location = 'index.php';
            } else {
                showLoginMessage(result.message);
            }
        } catch (err) {
            showLoginMessage('Could not reach the server. Please try again.');
        } finally {
            btn.disabled = false;
        }
    });
    </script>
</body>
</html>
