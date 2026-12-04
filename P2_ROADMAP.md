# P2 Roadmap — Users (Renardo)

**Scope:** `users.php` (backend) + the "P2 - USERS" section of `app.js` (frontend).
**Covers assignment features:** Adding a user (Figure 2) and View a list of users (Figure 3). Both are **Admin only**.
**Team deadline:** Dec 5 (README) · **Official due date:** Sunday, Dec 20, 2026.

---

## What already exists (don't rebuild)

| Piece | Where | Status |
|---|---|---|
| `Users` table (`email` is `UNIQUE`, `created_at` defaults to now) | `schema.sql` | Done (P1) |
| `$pdo`, `json_response()`, `require_admin()`, `clean()` | `db.php` | Done (P1) |
| `require_admin()` already called at top of `users.php` | `users.php:4` | Done |
| "Users" sidebar link shown only to admins | `index.php` | Done (P5) |
| `api()`, `showMessage()`, `esc()`, `formatDate()` helpers | `app.js` shared section | Done (P5) |
| Users list page HTML + "+ Add User" button | `renderUsersList()` in `app.js` | Markup done, data loading TODO |
| New User form HTML (First/Last name, Email, Password, Role) | `renderNewUser()` in `app.js` | Markup done, submit TODO |

## Blockers / dependencies on teammates

- **Login (P1, `login.php`)** must work before you can test anything end-to-end — every `users.php` call needs an admin session. Until then you can test by temporarily setting `$_SESSION['user_id']=1; $_SESSION['role']='Admin';` locally (do **not** commit that).
- **Logout (P1 + P5)** is not yours, but you'll need it to test as a Member.

---

## Step 1 — Backend: `list` action (`users.php`)

```php
case 'list':
    $stmt = $pdo->query("SELECT id, firstname, lastname, email, role, created_at
                         FROM Users ORDER BY created_at DESC");
    json_response(true, '', $stmt->fetchAll());
```

- Never return the `password` column.
- Test: `http://localhost/Dolphin-CRM/users.php?action=list` while logged in as admin → JSON with the admin row. Logged out → `Not logged in`; as Member → `Admins only`.

## Step 2 — Backend: `add` action (`users.php`)

Validate in this order, returning a **specific** message for each failure via `json_response(false, '...')`:

1. All five fields non-empty.
2. `filter_var($email, FILTER_VALIDATE_EMAIL)`.
3. `$role` is exactly `'Admin'` or `'Member'` (use `in_array(..., true)`).
4. Password regex — assignment requires ≥8 chars, ≥1 number, ≥1 letter, ≥1 capital:
   `preg_match('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/', $password)`
5. Email not already used: `SELECT id FROM Users WHERE email = ?` (prepared).
6. `$hash = password_hash($password, PASSWORD_DEFAULT);` — **MUST** hash (assignment says so in bold).
7. Prepared `INSERT INTO Users (firstname, lastname, password, email, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())`.
8. `json_response(true, 'User added successfully')`.

Notes:
- Only allow this on POST (`$_SERVER['REQUEST_METHOD'] === 'POST'`), otherwise return an error.
- Don't run `clean()`/`htmlspecialchars` on the password — hash the raw value.
- `clean()` HTML-encodes names before storing (e.g. `O'Brien` → `O&#039;Brien`). Since the frontend also escapes with `esc()`, such names would show encoded. Either agree with the team to store plain `trim(strip_tags(...))` like P4 does in `contacts.php`, or accept it. Raise this with P1 since `clean()` is theirs.
- Optional: wrap the INSERT in `try/catch (PDOException)` as a backup for the `UNIQUE` constraint.

## Step 3 — Frontend: Users list (`renderUsersList()` in `app.js`)

```js
const res = await api('users.php?action=list');
const body = document.getElementById('users-body');
if (!res.success) { body.innerHTML = `<tr><td colspan="4">${esc(res.message)}</td></tr>`; return; }
body.innerHTML = res.data.map(u => `
  <tr>
    <td><strong>${esc(u.firstname)} ${esc(u.lastname)}</strong></td>
    <td>${esc(u.email)}</td>
    <td>${esc(u.role)}</td>
    <td>${esc(u.created_at)}</td>
  </tr>`).join('');
```

- Figure 3 shows the created date as `2022-11-13 11:00` → `u.created_at.slice(0, 16)` matches it.
- Show "No users found" if `res.data` is empty.

## Step 4 — Frontend: New User form (`renderNewUser()` in `app.js`)

```js
const form = document.getElementById('user-form');
const msg = document.getElementById('user-message');
form.addEventListener('submit', async e => {
  e.preventDefault();                       // no page refresh (required)
  const pw = form.password.value;
  if (!/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/.test(pw)) {
    return showMessage(msg, 'Password must be 8+ characters with a number, a lowercase and a capital letter', false);
  }
  const res = await api('users.php?action=add', form);
  showMessage(msg, res.message, res.success);
  if (res.success) form.reset();
});
```

- The JS regex check is a convenience only — the PHP check in Step 2 is the real one.
- Optional: a "Back to Users" link → `loadView('users')`.

## Step 5 — Test checklist (run before pushing)

- [ ] Admin: Users list loads with no page refresh, shows full name, email, role, date.
- [ ] Admin: "+ Add User" opens the form without refresh.
- [ ] Empty field → specific error message.
- [ ] Bad email → error. Role tampered (devtools) → error.
- [ ] Passwords `password`, `PASSWORD1`, `Pass1` → rejected. `Password1` → accepted.
- [ ] Duplicate email → "email already exists" error.
- [ ] New user's password in phpMyAdmin starts with `$2y$` (hashed).
- [ ] New user can log in (once P1's login works).
- [ ] New user appears in the Users list and in P4's "Assigned To" dropdown.
- [ ] Member account: no Users link in sidebar; calling `users.php?action=list` directly returns "Admins only".
- [ ] A name like `<b>Test</b>` shows as text, not bold (XSS check).
- [ ] No console errors in the browser.

## Step 6 — Git / merge hygiene

- Only edit `users.php` and the P2 section of `app.js`.
- `git pull` before starting and before pushing; commit small (e.g. "users.php list action", "users.php add action", "app.js users list", "app.js new user form").
- After pushing, tick the README items: *"Admin can add user (password regex, hashed) and see Users list; Members cannot"*.

## Step 7 — Group work (after code)

- **Canva slides (2–6 slides)** — your slide(s) for the Users feature.
- **Scrum presentation (5 min)** — prepare your part using the four required components:
  - **Title:** your name + phrase summarizing objectives (e.g. "User Management for Dolphin CRM by R. Pine").
  - **Objectives:** admin-only add user + users list, password regex + hashing, AJAX with no refresh.
  - **Progress:** what worked vs. what gave trouble.
  - **Ways forward:** e.g. edit/delete users (listed under Future Improvements in the spec).
- **Submission:** one member submits the GitHub repo link via "Final Project Submission".

---

## Suggested order & time

| # | Task | Est. |
|---|---|---|
| 1 | `list` action + test in browser | 20 min |
| 2 | `add` action with all validation | 45 min |
| 3 | `renderUsersList()` | 20 min |
| 4 | `renderNewUser()` submit handler | 25 min |
| 5 | Full test checklist | 30 min |
| 6 | Commit, push, tick README | 10 min |
| 7 | Slides + presentation prep | 1 hr |
