<?php
// ===== OWNER: P5 =====
// Layout from the wireframes: dark top bar + left sidebar (Home, New Contact, Users, Logout).
require_once 'db.php';
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$isAdmin = ($_SESSION['role'] ?? '') === 'Admin';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dolphin CRM</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-is-admin="<?= $isAdmin ? '1' : '0' ?>" data-user-id="<?= (int)$_SESSION['user_id'] ?>">

    <header class="topbar">🐬 Dolphin CRM</header>

    <div class="layout">
        <nav class="sidebar">
            <a href="#" data-view="dashboard">Home</a>
            <a href="#" data-view="new-contact">New Contact</a>
            <?php if ($isAdmin): ?>
                <a href="#" data-view="users">Users</a>
            <?php endif; ?>
            <hr>
            <a href="#" id="logout-link">Logout</a>
        </nav>

        <!-- Every screen is loaded in here by app.js (no page refresh) -->
        <main id="content"></main>
    </div>

    <script src="app.js"></script>
</body>
</html>
