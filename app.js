// All screens load into #content with fetch() - the browser never refreshes.
// Each person ONLY edits inside their own section to avoid merge conflicts.

const content = document.getElementById('content');
const IS_ADMIN = document.body.dataset.isAdmin === '1';
const USER_ID = document.body.dataset.userId;

/* =====================================================
   SHARED HELPERS (P5)
   ===================================================== */
// const res = await api('users.php?action=list');
// const res = await api('users.php?action=add', formElement);
async function api(url, formOrData = null) {
    const options = {};
    if (formOrData) {
        options.method = 'POST';
        options.body = formOrData instanceof FormData ? formOrData : new FormData(formOrData);
    }
    const response = await fetch(url, options);
    return response.json(); // { success, message, data }
}

function showMessage(el, text, success) {
    el.innerHTML = `<div class="message ${success ? 'success' : 'error'}">${esc(text)}</div>`;
}

// ALWAYS escape database text before putting it in innerHTML
function esc(str) {
    const d = document.createElement('div');
    d.textContent = str ?? '';
    return d.innerHTML;
}

function formatDate(str) {
    const d = new Date(String(str).replace(' ', 'T'));
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}

document.querySelectorAll('[data-view]').forEach(link => {
    link.addEventListener('click', e => { e.preventDefault(); loadView(link.dataset.view); });
});

document.getElementById('logout-link').addEventListener('click', async e => {
    e.preventDefault();
    // TODO (P5): await fetch('login.php?action=logout'); then window.location = 'login.php';
    await fetch ('login.php?action=logout');
    window.location = 'login.php';
});

function loadView(view, param = null) {
    switch (view) {
        case 'dashboard':   return renderDashboard();
        case 'new-contact': return renderNewContact();
        case 'contact':     return renderContactDetail(param); // param = contact id
        case 'users':       return renderUsersList();
        case 'new-user':    return renderNewUser();
    }
}

/* =====================================================
   P2 - USERS (admin only)   [Figures 2 and 3]
   ===================================================== */
async function renderUsersList() {
    content.innerHTML = `
        <div class="page-header">
            <h1>Users</h1>
            <button class="btn btn-primary" id="add-user-btn">+ Add User</button>
        </div>
        <div class="card">
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr></thead>
                <tbody id="users-body"></tbody>
            </table>
        </div>`;
    document.getElementById('add-user-btn').onclick = () => loadView('new-user');

    const body = document.getElementById('users-body');
    body.innerHTML = '<tr><td colspan="4">Loading...</td></tr>';

    let res;
    try {
        res = await api('users.php?action=list');
    } catch (err) {
        body.innerHTML = '<tr><td colspan="4">Could not load users.</td></tr>';
        return;
    }
    if (!res.success) {
        body.innerHTML = `<tr><td colspan="4">${esc(res.message)}</td></tr>`;
        return;
    }
    if (res.data.length === 0) {
        body.innerHTML = '<tr><td colspan="4">No users found.</td></tr>';
        return;
    }
    body.innerHTML = res.data.map(u => `
        <tr>
            <td><strong>${esc(u.firstname)} ${esc(u.lastname)}</strong></td>
            <td>${esc(u.email)}</td>
            <td>${esc(u.role)}</td>
            <td>${esc(String(u.created_at).slice(0, 16))}</td>
        </tr>`).join('');
}

function renderNewUser() {
    content.innerHTML = `
        <h1>New User</h1>
        <div class="card">
            <div id="user-message"></div>
            <form id="user-form">
                <div class="form-grid">
                    <div><label>First Name</label><input name="firstname" placeholder="Jane"></div>
                    <div><label>Last Name</label><input name="lastname" placeholder="Doe"></div>
                    <div><label>Email</label><input name="email" placeholder="something@example.com"></div>
                    <div><label>Password</label><input type="password" name="password"></div>
                    <div><label>Role</label>
                        <select name="role"><option>Member</option><option>Admin</option></select></div>
                </div>
                <p><button type="submit" class="btn btn-primary">Save</button></p>
            </form>
        </div>`;
    const form = document.getElementById('user-form');
    const msg = document.getElementById('user-message');

    form.addEventListener('submit', async e => {
        e.preventDefault(); // no page refresh

        const missing = ['firstname', 'lastname', 'email', 'password'].some(name => form[name].value.trim() === '');
        if (missing) {
            return showMessage(msg, 'Please fill in all fields', false);
        }
        // Same rule as users.php (the server check is the one that counts)
        if (!/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/.test(form.password.value)) {
            return showMessage(msg, 'Password must be at least 8 characters and contain a number, a lowercase letter and a capital letter', false);
        }

        const saveBtn = form.querySelector('button[type="submit"]');
        saveBtn.disabled = true;
        try {
            const res = await api('users.php?action=add', form);
            showMessage(msg, res.message, res.success);
            if (res.success) form.reset();
        } catch (err) {
            showMessage(msg, 'Could not reach the server. Please try again.', false);
        } finally {
            saveBtn.disabled = false;
        }
    });
}

/* =====================================================
   P3 - DASHBOARD   [Figure 4]
   ===================================================== */
async function renderDashboard(filter = 'all') {
    content.innerHTML = `
        <div class="page-header">
            <h1>Dashboard</h1>
            <button class="btn btn-primary" id="add-contact-btn">+ Add Contact</button>
        </div>
        <div class="card">
            <p><strong>Filter By:</strong>
                <a href="#" data-filter="all">All</a> |
                <a href="#" data-filter="sales">Sales Leads</a> |
                <a href="#" data-filter="support">Support</a> |
                <a href="#" data-filter="mine">Assigned to me</a>
            </p>
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Company</th><th>Type</th><th></th></tr></thead>
                <tbody id="contacts-body"></tbody>
            </table>
        </div>`;
    document.getElementById('add-contact-btn').onclick = () => loadView('new-contact');
    document.querySelectorAll('[data-filter]').forEach(link => {
    if (link.dataset.filter === filter) {
         link.style.fontWeight = 'bold';
        } else {
            link.style.fontWeight = 'normal';
        }
        link.addEventListener('click', e => { 
        e.preventDefault() 
        renderDashboard(link.dataset.filter)
    })
});
const res = await  api('contacts.php?action=list&filter=' + filter);

const body = document.getElementById('contacts-body')
 if (!res.success) {
        body.innerHTML = `<tr><td colspan="5">${esc(res.message)}</td></tr>`;
        return;
    }
if(res.data.length === 0) {
    body.innerHTML = `<tr><td colspan="5">${esc('No contacts found')}</td></tr>`;
        return;
}
body.innerHTML = res.data.map (contact => `
    
    <tr>
        <td> <strong> <a href="#" data-contact-id="${contact.id}"> ${esc(contact.title)} ${esc(contact.firstname)} ${esc(contact.lastname)} </a> </strong> </td>
        <td> ${esc(contact.email)}</td>
        <td> ${esc(contact.company)}</td>
        <td> <span class = 'badge ${contact.type === 'Sales Lead' ? 'badge-sales' : 'badge-support'} '>
         ${esc(contact.type)} </span> </td>
        <td>   <a href="#" data-contact-id="${contact.id}">View</a></td>
        </tr>
    `).join('');
    body.querySelectorAll('[data-contact-id]').forEach(link => {
    link.addEventListener('click', e => {
        e.preventDefault();
        loadView('contact', link.dataset.contactId);
    });
});
    // TODO (P3): wire the [data-filter] links -> renderDashboard(link.dataset.filter); bold the active one
    
    // TODO (P3): fill #contacts-body: "Title Firstname Lastname" (clickable), email, company,
    //            type badge (class badge-sales / badge-support), and a "View" link
    // TODO (P3): clicking the name OR "View" -> loadView('contact', contact.id)
}

/* =====================================================
   P4 - NEW CONTACT + CONTACT DETAILS   [Figures 5 and 6]
   ===================================================== */
async function renderNewContact() {
    content.innerHTML = `
        <h1>New Contact</h1>
        <div class="card">
            <div id="contact-message"></div>
            <form id="contact-form">
                <div><label>Title</label>
                    <select name="title"><option>Mr</option><option>Mrs</option><option>Ms</option><option>Dr</option><option>Prof</option></select></div>
                <div class="form-grid">
                    <div><label>First Name</label><input name="firstname" placeholder="Jane"></div>
                    <div><label>Last Name</label><input name="lastname" placeholder="Doe"></div>
                    <div><label>Email</label><input name="email" placeholder="something@example.com"></div>
                    <div><label>Telephone</label><input name="telephone"></div>
                    <div><label>Company</label><input name="company"></div>
                    <div><label>Type</label>
                        <select name="type"><option>Sales Lead</option><option>Support</option></select></div>
                    <div><label>Assigned To</label><select name="assigned_to" id="assigned-to"></select></div>
                </div>
                <p><button type="submit" class="btn btn-primary">Save</button></p>
            </form>
        </div>`;
    // TODO (P4): const users = await api('contacts.php?action=user_options'); fill #assigned-to with <option value=id>Full Name</option>
    const users = await api('contacts.php?action=user_options'); 
    const select = document.getElementById('assigned-to');
    if (users.success) {
        select.innerHTML = users.data
            .map(u => `<option value="${u.id}">${esc(u.firstname)} ${esc(u.lastname)}</option>`)
            .join('');
    }
    // TODO (P4): on submit -> api('contacts.php?action=create', form) -> showMessage(#contact-message, ...)
    const form = document.getElementById('contact-form');
    const message = document.getElementById('contact-message');
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const res = await api('contacts.php?action=create', form);
        showMessage(message, res.message, res.success);
        if (res.success) form.reset();
        });
    }

async function renderContactDetail(id) {
    content.innerHTML = `
        <div class="page-header">
            <div>
                <h1 id="contact-name"></h1>
                <small id="contact-created"></small><br>
                <small id="contact-updated"></small>
            </div>
            <div>
                <button class="btn btn-green" id="assign-btn">Assign to me</button>
                <button class="btn btn-yellow" id="switch-btn"></button>
            </div>
        </div>
        <div class="card form-grid" id="contact-info"></div>
        <div class="card" id="notes-section"></div>`;
    // TODO (P4): const res = await api('contacts.php?action=view&id=' + id);
    // TODO (P4): fill #contact-name ("Mr. Michael Scott"), #contact-created ("Created on <date> by <name>"),
    //            #contact-updated ("Updated on <date>")
    // TODO (P4): fill #contact-info with Email, Telephone, Company, Assigned To
    // TODO (P4): #switch-btn label = "Switch to Support" if type is Sales Lead, else "Switch to Sales Lead"
    // TODO (P4): #assign-btn -> api('contacts.php?action=assign', FormData with id) -> reload with renderContactDetail(id)
    // TODO (P4): #switch-btn -> api('contacts.php?action=switch', FormData with id) -> reload with renderContactDetail(id)
    // TODO (P4): at the end call renderNotes(id, res.data.firstname)   <-- P5's function

    const res = await api('contacts.php?action=view&id=' + id);
    if (!res.success) {
        content.innerHTML = `<div class="message error">${esc(res.message)}</div>`;
        return;
    }

    const c = res.data;

    document.getElementById('contact-name').textContent = `${c.title}. ${c.firstname} ${c.lastname}`;
    document.getElementById('contact-created').textContent = `Created on ${formatDate(c.created_at)} by ${c.created_by_name}`;
    document.getElementById('contact-updated').textContent = `Updated on ${formatDate(c.updated_at)}`;

    document.getElementById('contact-info').innerHTML = `
        <div><label>Email</label><div>${esc(c.email)}</div></div>
        <div><label>Telephone</label><div>${esc(c.telephone)}</div></div>
        <div><label>Company</label><div>${esc(c.company)}</div></div>
        <div><label>Assigned To</label><div>${esc(c.assigned_to_name)}</div></div>`;


    const switchBtn = document.getElementById('switch-btn');
    switchBtn.textContent = c.type === 'Sales Lead' ? 'Switch to Support' : 'Switch to Sales Lead';

    document.getElementById('assign-btn').addEventListener('click', async () => {
        const fd = new FormData();
        fd.append('id', id);
        await api('contacts.php?action=assign', fd);
        renderContactDetail(id);
    });

    switchBtn.addEventListener('click', async () => {
        const fd = new FormData();
        fd.append('id', id);
        await api('contacts.php?action=switch', fd);
        renderContactDetail(id);
    });

    renderNotes(id, c.firstname);
}

/* =====================================================
   P5 - NOTES (inside #notes-section)   [Figure 7]
   ===================================================== */
async function renderNotes(contactId, contactFirstName) {
    const section = document.getElementById('notes-section');
    section.innerHTML = `
        <h3>Notes</h3>
        <div id="notes-list"></div>
        <div id="note-message"></div>
        <form id="note-form">
            <label>Add a note about ${esc(contactFirstName)}</label>
            <textarea name="comment" rows="4" placeholder="Enter details here"></textarea>
            <p style="text-align:right"><button type="submit" class="btn btn-primary">Add Note</button></p>
        </form>`;
    // TODO (P5): const res = await api('notes.php?action=list&contact_id=' + contactId);
    // TODO (P5): fill #notes-list: author full name, comment (esc!), date + time
    // TODO (P5): on submit -> FormData with contact_id + comment -> api('notes.php?action=add', fd)
    //            -> showMessage(#note-message, ...) -> renderNotes(contactId, contactFirstName)
    // TODO (P5): after a note is added, the "Updated on" text above is stale -> refresh it (e.g. call renderContactDetail(contactId))

    const list = document.getElementById('notes-list');
    const msg = document.getElementById('note-message');
    const form = document.getElementById('note-form');

    try{
        const res = await api ('notes.php?action=list&contact_id' + contactId);
        if (!res.success){
            list.innerHTML = `<p>${esc(res.message)}</p>`;

        } else if (res.data.length === 0){
            list.innerHTML = '<p class="no-notes">No notes yet.</p';

        }else {
            list.innerHTML = res.data.map(n => `
                <div class="note>
                   <strong>${esc(n.firstname)} ${esc(n.lastname)}</strong>
                   <p>${esc(n.comment)}</p>
                   <small>${esc(formatDate(n.created_at))} at ${esc(String(n.created_at).slice(11, 16))}</small>
                </div> `).join('');
        }
    } catch (err){
        list.innerHTML = '<p>Could not load notes. </p>';
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (form.comment.value.trim() === '') {
            return showMessage(msg, 'Please enter a note', false);
        }
        const fd = new FormData(form);
        fd.append('contact_id', contactId);
        try {
            const res = await api('notes.php?action=add', fd);
            if (res.success) {
                // Re-rendering the detail page refreshes "Updated on" and reloads the notes
                await renderContactDetail(contactId);
            } else {
                showMessage(msg, res.message, false);
            }
        } catch (err) {
            showMessage(msg, 'Could not reach the server. Please try again.', false);
        }
    });

}

// Start on the dashboard
loadView('dashboard');
