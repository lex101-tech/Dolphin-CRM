<?php
// ===== OWNERS: P3 (list) and P4 (everything else) =====
// Only edit inside your own case blocks to avoid merge conflicts.
require_once 'db.php';
require_login();

$action = $_GET['action'] ?? '';

switch ($action) {

    // ---------------- P3 ----------------
    // GET contacts.php?action=list&filter=all|sales|support|mine
    case 'list':
        $filter = $_GET['filter'] ?? 'all';
        $dataset = "SELECT id, title, firstname, lastname, email, company, type
        FROM Contacts";
        $params = [];
            switch($filter) {
        case 'all':
            break;
        case 'sales':
            $dataset .= " WHERE type = ?";
            $params[] = 'Sales Lead';
            break;
        case 'support':
            $dataset .= " WHERE type = ?";
            $params[] = 'Support';
            break;
        case 'mine':
            $dataset .= " WHERE assigned_to = ?";
            $params[] = $_SESSION['user_id'];
            break;
        }

        $stmt = $pdo->prepare($dataset);
        $stmt ->execute($params);

        $fetched = $stmt->fetchAll();
        json_response(true,'',$fetched);
        // TO DO (P3): all -> no WHERE | sales -> type='Sales Lead' | support -> type='Support'
        //            mine -> assigned_to = $_SESSION['user_id']
        // TO DO (P3): SELECT id, title, firstname, lastname, email, company, type FROM Contacts (prepared statement)
        // TO DO (P3): json_response(true, '', $rows)
        break;

    // ---------------- P4 ----------------
    // GET contacts.php?action=user_options   (fills the "Assigned To" dropdown with all users' names)
    case 'user_options':
        // TO DO (P4): SELECT id, firstname, lastname FROM Users
        $stmt = $pdo -> query("SELECT id, firstname, lastname FROM Users ORDER BY firstname");
        // TO DO (P4): json_response(true, '', $rows)
        json_response(true, '', $stmt->fetchAll());
        break;

    // POST contacts.php?action=create
    case 'create':
        // TO DO (P4): read title, firstname, lastname, email, telephone, company, type, assigned_to
        $title = trim($_POST['title'] ?? '');
        $firstname = trim(strip_tags($_POST['firstname'] ?? ''));
        $lastname = trim(strip_tags($_POST['lastname'] ?? ''));
        $email = trim($_POST['email'] ?? '');
        $telephone = trim(strip_tags($_POST['telephone'] ?? ''));
        $company = trim(strip_tags($_POST['company'] ?? ''));
        $type = trim($_POST['type'] ?? '');
        $assigned_to = (int)($_POST['assigned_to'] ?? '');

        // TO DO (P4): validate: required fields, valid email, title in Mr/Mrs/Ms/Dr/Prof,
        //            type in 'Sales Lead'/'Support', assigned_to is a real user id
        // TO DO (P4): INSERT with created_by = $_SESSION['user_id'], created_at = NOW(), updated_at = NOW()
        // TO DO (P4): json_response(true, 'Contact added successfully')  /  json_response(false, 'specific error')
        $errors = [];
        if(!in_array($title, ['Mr', 'Mrs', 'Ms', 'Dr', 'Prof'],true)) $errors[] = 'Invalid title';
        if($firstname === '') $errors[] = 'First name is required';
        if($lastname === '') $errors[] = 'Last name is required';
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email';
        if($telephone !== '' && !preg_match('/^[0-9+\-() ]{7,20}$/', $telephone)) $errors[] = 'Enter a valid telephone number';
        if(!in_array($type, ['Sales Lead', 'Support'], true)) $errors[] = 'Invalid type';

        $stmt = $pdo-> prepare("SELECT id FROM Users WHERE id = ?");
        $stmt->execute([$assigned_to]);
        if(!$stmt->fetch()) $errors[] = 'Assigned to user does not exist';

        if($errors) {
            json_response(false, implode(', ', $errors));
        }

        $stmt = $pdo->prepare(
            "INSERT INTO Contacts (title, firstname, lastname, email, telephone, company, type, assigned_to, created_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
        );
        $stmt->execute([$title, $firstname, $lastname, $email, $telephone, $company, $type, $assigned_to, $_SESSION['user_id']]);
        json_response(true, 'Contact added successfully');
        break;

    // GET contacts.php?action=view&id=5
    case 'view':
        // TO DO (P4): SELECT the contact + JOIN Users twice for creator name and assigned-to name
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare(
            "SELECT c.*,
                    CONCAT(cb.firstname, ' ' , cb.lastname) AS created_by_name,
                    CONCAT(a.firstname, ' ', a.lastname) AS assigned_to_name
            FROM Contacts c
            JOIN Users cb ON c.created_by = cb.id
            LEFT JOIN Users a ON c.assigned_to = a.id
            WHERE c.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if(!$row) {
            json_response(false, 'Contact not found');
        }   
        //TO DO (P4): json_response(true, '', $row)
        json_response(true, '', $row);
        break;

    // POST contacts.php?action=assign   (body: id)
    case 'assign':
        // TO DO (P4): UPDATE Contacts SET assigned_to = session user, updated_at = NOW() WHERE id = ?
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id FROM Contacts WHERE id = ?");
        $stmt->execute([$id]);
        if(!$stmt->fetch()) {
            json_response(false, 'Contact not found');
        }
        $stmt = $pdo->prepare(
            "UPDATE Contacts SET assigned_to = ?, updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$_SESSION['user_id'], $id]);
        // TO DO (P4): json_response(true, 'Assigned to you')
        json_response(true, 'Assigned to you');
        break;

    // POST contacts.php?action=switch   (body: id)
    case 'switch':
        // TO DO (P4): UPDATE Contacts SET type = IF(type='Sales Lead','Support','Sales Lead'), updated_at = NOW() WHERE id = ?
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id FROM Contacts WHERE id = ?");
        $stmt->execute([$id]);
        if(!$stmt->fetch()) {
            json_response(false, 'Contact not found');
        }
        $stmt = $pdo->prepare(
            "UPDATE Contacts SET type = IF(type='Sales Lead','Support','Sales Lead'), updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$id]);
        // TO DO (P4): json_response(true, 'Type updated')
        json_response(true, 'Type updated');
        break;

    default:
        json_response(false, 'Unknown action');
}
