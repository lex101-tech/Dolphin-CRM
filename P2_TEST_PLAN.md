# P2 Test Plan — Users (add user + users list)

Files changed: `users.php`, P2 section of `app.js` (`renderUsersList()`, `renderNewUser()`).

## Setup

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. In phpMyAdmin, import `schema.sql` (creates `dolphin_crm` and the admin user).
3. Keep the browser DevTools open (F12) on the **Console** and **Network** tabs for every test.
4. **Login must work (P1).** Until `login.php` is done, only the "Direct API" tests in section D can be checked, and they'll all show `Not logged in` (which is itself test D1).

Admin login: `admin@project2.com` / `password123`

---

## A. Users list (Figure 3)

| # | Steps | Expected |
|---|---|---|
| A1 | Log in as admin, click **Users** in the sidebar | Page shows "Users" heading, "+ Add User" button and a table with Name, Email, Role, Created. **The URL doesn't change and the page doesn't reload.** |
| A2 | Look at the admin row | `Admin User`, `admin@project2.com`, `Admin`, date as `YYYY-MM-DD HH:MM` |
| A3 | Add a few users (section B), then open Users again | Newest user is at the top |
| A4 | Network tab → `users.php?action=list` → Response | JSON `{success:true, data:[...]}`. **No `password` field in any row.** |

## B. Add user — happy path (Figure 2)

| # | Steps | Expected |
|---|---|---|
| B1 | On Users, click **+ Add User** | New User form appears, no page reload |
| B2 | Fill `Jane` / `Doe` / `jane.doe@example.com` / `Password1` / Member → **Save** | Green "User added successfully"; form clears; no page reload |
| B3 | Go back to Users | Jane Doe, jane.doe@example.com, Member, today's date |
| B4 | phpMyAdmin → `Users` table → Jane's `password` column | Starts with `$2y$` (hashed, **not** `Password1`) |
| B5 | Add `David` / `Wallace` / `david@example.com` / `Manager22` / **Admin** | Success; listed with role Admin |
| B6 | Log out, log in as `jane.doe@example.com` / `Password1` | Login works (needs P1) |
| B7 | New Contact page → "Assigned To" dropdown | Jane Doe and David Wallace are listed (needs P4) |

## C. Add user — validation (each should show a red error and add nothing)

| # | Input | Expected message |
|---|---|---|
| C1 | All fields empty → Save | "Please fill in all fields" |
| C2 | Only spaces in First Name | "Please fill in all fields" |
| C3 | Email `not-an-email` | "Enter a valid email address" |
| C4 | Password `password` (no number, no capital) | Password rule message |
| C5 | Password `PASSWORD1` (no lowercase) | Password rule message |
| C6 | Password `Pass1` (too short) | Password rule message |
| C7 | Password `password1` (no capital) | Password rule message |
| C8 | Email `jane.doe@example.com` again (after B2) | "A user with that email already exists" |
| C9 | DevTools → Elements → change a Role `<option>` to `SuperAdmin`, select it, Save | "Role must be Admin or Member" |
| C10 | First Name `<b>Bob</b>`, valid other fields | Saves as `Bob` (tags stripped); Users list shows plain "Bob", **not bold** |
| C11 | First Name `O'Brien`, valid other fields | Users list shows `O'Brien` exactly (not `O&#039;Brien`) |

Then confirm no extra rows were added for C1–C9 in phpMyAdmin.

**Server-side check (bypassing the JS):** in the Console on the dashboard, run:

```js
const fd = new FormData();
fd.append('firstname','A'); fd.append('lastname','B');
fd.append('email','weak@example.com'); fd.append('password','weak'); fd.append('role','Member');
api('users.php?action=add', fd).then(console.log);
```

Expected: `success: false` with the password rule message. (This proves PHP enforces the rule, not just the browser.)

## D. Access control (Admin only)

| # | Steps | Expected |
|---|---|---|
| D1 | Logged **out**, open `http://localhost/Dolphin-CRM/users.php?action=list` | `{"success":false,"message":"Not logged in",...}` |
| D2 | Log in as a **Member** (e.g. Jane) | No "Users" link in the sidebar |
| D3 | As Member, open `users.php?action=list` in the address bar | `"Admins only"` |
| D4 | As Member, run the Console snippet from section C with a strong password | `"Admins only"`; no user created |
| D5 | As admin, open `users.php?action=add` directly in the address bar (a GET) | `"Invalid request method"` |
| D6 | As admin, open `users.php?action=foo` | `"Unknown action"` |

## E. General

- [ ] No red errors in the Console during any test above.
- [ ] Double-clicking **Save** quickly creates only one user (the button is disabled while saving).
- [ ] With MySQL stopped, opening Users shows an error message instead of a blank page.

## Sign-off

| Section | Pass / Fail | Notes |
|---|---|---|
| A. Users list | | |
| B. Add user — happy path | | |
| C. Validation | | |
| D. Access control | | |
| E. General | | |
