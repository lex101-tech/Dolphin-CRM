<?php
// ===== OWNER: P5 =====
require_once 'db.php';
require_login();

$action = $_GET['action'] ?? '';

switch ($action) {

    // GET notes.php?action=list&contact_id=5
    case 'list':
        // TO DO (P5): SELECT n.comment, n.created_at, u.firstname, u.lastname
        //            FROM Notes n JOIN Users u ON n.created_by = u.id
        //            WHERE n.contact_id = ? ORDER BY n.created_at ASC   (oldest first, like Figure 7)
        // TO DO (P5): json_response(true, '', $rows)
        break;

    // POST notes.php?action=add   (body: contact_id, comment)
    case 'add':
        // TO DO (P5): validate comment is not empty and the contact exists
        // TO DO (P5): INSERT INTO Notes (contact_id, comment, created_by) VALUES (?, ?, session user)
        // TO DO (P5): UPDATE Contacts SET updated_at = NOW() WHERE id = ?     <-- required by the assignment
        // TO DO (P5): json_response(true, 'Note added')
        break;

    default:
        json_response(false, 'Unknown action');
}
