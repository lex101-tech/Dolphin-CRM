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
        // TO DO (P3): all -> no WHERE | sales -> type='Sales Lead' | support -> type='Support'
        //            mine -> assigned_to = $_SESSION['user_id']
        // TO DO (P3): SELECT id, title, firstname, lastname, email, company, type FROM Contacts (prepared statement)
        // TO DO (P3): json_response(true, '', $rows)
        break;

    // ---------------- P4 ----------------
    // GET contacts.php?action=user_options   (fills the "Assigned To" dropdown with all users' names)
    case 'user_options':
        // TO DO (P4): SELECT id, firstname, lastname FROM Users
        // TO DO (P4): json_response(true, '', $rows)
        break;

    // POST contacts.php?action=create
    case 'create':
        // TO DO (P4): read title, firstname, lastname, email, telephone, company, type, assigned_to
        // TO DO (P4): validate: required fields, valid email, title in Mr/Mrs/Ms/Dr/Prof,
        //            type in 'Sales Lead'/'Support', assigned_to is a real user id
        // TO DO (P4): INSERT with created_by = $_SESSION['user_id'], created_at = NOW(), updated_at = NOW()
        // TO DO (P4): json_response(true, 'Contact added successfully')  /  json_response(false, 'specific error')
        break;

    // GET contacts.php?action=view&id=5
    case 'view':
        // TO DO (P4): SELECT the contact + JOIN Users twice for creator name and assigned-to name
        // TO DO (P4): json_response(true, '', $row)
        break;

    // POST contacts.php?action=assign   (body: id)
    case 'assign':
        // TO DO (P4): UPDATE Contacts SET assigned_to = session user, updated_at = NOW() WHERE id = ?
        // TO DO (P4): json_response(true, 'Assigned to you')
        break;

    // POST contacts.php?action=switch   (body: id)
    case 'switch':
        // TO DO (P4): UPDATE Contacts SET type = IF(type='Sales Lead','Support','Sales Lead'), updated_at = NOW() WHERE id = ?
        // TO DO (P4): json_response(true, 'Type updated')
        break;

    default:
        json_response(false, 'Unknown action');
}
