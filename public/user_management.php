<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

// Security checks
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('You do not have permission to access this page.');
}

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

include __DIR__ . '/../includes/header.php';

$roles = [
    'user'      => 'User',
    'admin'     => 'Admin',
    'validator' => 'Validator',
    'viewer'    => 'Viewer',
    'FCA_Admin' => 'FCA Admin',
    'Agri'      => 'Agri',
];
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    :root {
        --um-bg: #f4f6fb; --um-surface: #fff; --um-border: #e5e9f2; --um-text: #1e293b; --um-muted: #64748b;
        --um-primary: #4f46e5; --um-primary-soft: #eef2ff;
        --um-ok: #059669; --um-ok-soft: #ecfdf5;
        --um-danger: #dc2626; --um-danger-soft: #fef2f2;
        --um-warn: #d97706; --um-warn-soft: #fffbeb;
        --um-info: #2563eb; --um-info-soft: #eff6ff;
        --um-radius: 14px;
        --um-shadow: 0 1px 2px rgba(16,24,40,.04), 0 4px 16px rgba(16,24,40,.06);
    }
    body { background: var(--um-bg); font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; color: var(--um-text); }

    .um-page { max-width: 1320px; margin: 0 auto; padding: 32px 20px 60px; }
    .um-head { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between; margin-bottom: 24px; }
    .um-head h1 { font-size: 1.6rem; font-weight: 700; margin: 0; letter-spacing: -.02em; }
    .um-head p { margin: 4px 0 0; color: var(--um-muted); font-size: .92rem; }

    .um-btn { display: inline-flex; align-items: center; gap: 8px; border: 0; border-radius: 10px; padding: 10px 18px; font-weight: 600; font-size: .92rem; transition: all .15s ease; }
    .um-btn-primary { background: var(--um-primary); color: #fff; box-shadow: 0 4px 12px rgba(79,70,229,.3); }
    .um-btn-primary:hover:not(:disabled) { background: #4338ca; color: #fff; transform: translateY(-1px); }
    .um-btn-ghost { background: #fff; border: 1px solid var(--um-border); color: var(--um-text); }
    .um-btn-ghost:hover { background: #f1f5f9; }
    .um-btn:disabled { opacity: .7; cursor: not-allowed; }

    /* Stats */
    .um-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .um-stat { background: var(--um-surface); border: 1px solid var(--um-border); border-radius: var(--um-radius); padding: 18px 20px; display: flex; gap: 16px; align-items: center; box-shadow: var(--um-shadow); transition: transform .15s ease; }
    .um-stat:hover { transform: translateY(-2px); }
    .um-stat-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; }
    .um-stat-icon.primary { background: var(--um-primary-soft); color: var(--um-primary); }
    .um-stat-icon.ok { background: var(--um-ok-soft); color: var(--um-ok); }
    .um-stat-icon.danger { background: var(--um-danger-soft); color: var(--um-danger); }
    .um-stat-icon.warn { background: var(--um-warn-soft); color: var(--um-warn); }
    .um-stat-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .06em; color: var(--um-muted); font-weight: 600; }
    .um-stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.2; }

    /* Panel / toolbar */
    .um-panel { background: var(--um-surface); border: 1px solid var(--um-border); border-radius: var(--um-radius); box-shadow: var(--um-shadow); overflow: hidden; }
    .um-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 18px 20px; border-bottom: 1px solid var(--um-border); }
    .um-search { position: relative; flex: 1 1 260px; max-width: 380px; }
    .um-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--um-muted); font-size: .85rem; }
    .um-field { width: 100%; border: 1px solid var(--um-border); border-radius: 10px; background: #f8fafc; padding: 10px 14px; font-size: .92rem; color: var(--um-text); transition: all .15s ease; }
    .um-search .um-field { padding-left: 38px; }
    .um-select { width: auto; min-width: 160px; }
    .um-field:focus { outline: none; border-color: var(--um-primary); background: #fff; box-shadow: 0 0 0 4px rgba(79,70,229,.12); }
    .um-count { margin-left: auto; color: var(--um-muted); font-size: .85rem; }

    /* Table (rows are rendered by user_action.php) */
    .um-table-wrap { overflow-x: auto; }
    #userTable { width: 100%; margin: 0; border-collapse: separate; border-spacing: 0; }
    #userTable thead th {
        background: #f8fafc; color: var(--um-muted); font-size: .75rem; text-transform: uppercase; letter-spacing: .06em;
        font-weight: 600; padding: 14px 18px; border-bottom: 1px solid var(--um-border); white-space: nowrap; border-top: 0;
    }
    #userTable tbody td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: .92rem; vertical-align: middle; border-top: 0; }
    #userTable tbody tr { transition: background .12s ease; }
    #userTable tbody tr:hover { background: #f8faff; }
    #userTable tbody tr:last-child td { border-bottom: 0; }
    #userTable tbody td:first-child { font-family: ui-monospace, Menlo, monospace; font-size: .8rem; color: var(--um-muted); }

    .um-user { display: flex; align-items: center; gap: 12px; font-weight: 600; }
    .um-avatar { width: 36px; height: 36px; border-radius: 50%; display: grid; place-items: center; font-size: .8rem; font-weight: 700; color: #fff; flex-shrink: 0; }

    /* Badges (works with existing .badge-role / .badge-status markup or plain text) */
    .badge-role, .badge-status, .um-badge {
        display: inline-flex; align-items: center; gap: 6px; font-size: .76rem; font-weight: 600;
        padding: 4px 11px; border-radius: 999px; background: #f1f5f9; color: var(--um-muted); text-transform: capitalize;
    }
    .badge-role.user, .um-badge.user { background: var(--um-info-soft); color: var(--um-info); }
    .badge-role.admin, .um-badge.admin { background: var(--um-danger-soft); color: var(--um-danger); }
    .badge-role.validator, .um-badge.validator { background: var(--um-warn-soft); color: var(--um-warn); }
    .badge-role.viewer, .um-badge.viewer { background: #f1f5f9; color: var(--um-muted); }
    .badge-role.fca_admin, .um-badge.fca_admin { background: var(--um-primary-soft); color: var(--um-primary); }
    .badge-role.agri, .um-badge.agri { background: var(--um-ok-soft); color: var(--um-ok); }
    .badge-status::before, .um-badge.status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .badge-status.active, .um-badge.active { background: var(--um-ok-soft); color: var(--um-ok); }
    .badge-status.inactive, .um-badge.inactive { background: var(--um-danger-soft); color: var(--um-danger); }

    /* Action buttons rendered by the server */
    #userTable tbody .btn { border: 0; border-radius: 9px; font-size: .85rem; padding: 6px 10px; margin-right: 4px; transition: all .15s ease; }
    #userTable tbody .btn-primary, #userTable tbody .btn-info, #userTable tbody .btn-outline-primary { background: var(--um-info-soft); color: var(--um-info); }
    #userTable tbody .btn-warning, #userTable tbody .btn-outline-warning { background: var(--um-warn-soft); color: var(--um-warn); }
    #userTable tbody .btn-danger, #userTable tbody .btn-outline-danger { background: var(--um-danger-soft); color: var(--um-danger); }
    #userTable tbody .btn-primary:hover, #userTable tbody .btn-info:hover, #userTable tbody .btn-outline-primary:hover { background: var(--um-info); color: #fff; }
    #userTable tbody .btn-warning:hover, #userTable tbody .btn-outline-warning:hover { background: var(--um-warn); color: #fff; }
    #userTable tbody .btn-danger:hover, #userTable tbody .btn-outline-danger:hover { background: var(--um-danger); color: #fff; }

    .um-state { text-align: center; padding: 48px 20px; color: var(--um-muted); }
    .um-state i { font-size: 2rem; display: block; margin-bottom: 10px; color: #cbd5e1; }

    /* Modals */
    .modal-content { border: 0; border-radius: 18px; box-shadow: 0 24px 60px rgba(15,23,42,.25); overflow: hidden; }
    .modal-header { border-bottom: 1px solid var(--um-border); padding: 20px 24px; background: #fff !important; color: var(--um-text) !important; }
    .modal-title { font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 10px; }
    .modal-title .mi { width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; background: var(--um-primary-soft); color: var(--um-primary); }
    .modal-body { padding: 24px; }
    .modal-footer { border-top: 1px solid var(--um-border); padding: 16px 24px; background: #fafbfd !important; }
    .modal .form-label { font-size: .82rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
    .modal .form-control, .modal .form-select { border-radius: 10px; border: 1px solid var(--um-border); padding: 10px 14px; }
    .modal .form-control:focus, .modal .form-select:focus { border-color: var(--um-primary); box-shadow: 0 0 0 4px rgba(79,70,229,.12); }
    .pw-wrap { position: relative; }
    .pw-toggle { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: var(--um-muted); padding: 6px 10px; }
</style>

<div class="um-page">

    <div class="um-head">
        <div>
            <h1>User Management</h1>
            <p>Create accounts, assign roles, and control who has access.</p>
        </div>
        <button class="um-btn um-btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus"></i> Add User
        </button>
    </div>

    <div class="um-stats">
        <div class="um-stat">
            <div class="um-stat-icon primary"><i class="fas fa-users"></i></div>
            <div><div class="um-stat-label">Total Users</div><div class="um-stat-value" id="statTotal">–</div></div>
        </div>
        <div class="um-stat">
            <div class="um-stat-icon ok"><i class="fas fa-user-check"></i></div>
            <div><div class="um-stat-label">Active</div><div class="um-stat-value" id="statActive">–</div></div>
        </div>
        <div class="um-stat">
            <div class="um-stat-icon danger"><i class="fas fa-user-slash"></i></div>
            <div><div class="um-stat-label">Inactive</div><div class="um-stat-value" id="statInactive">–</div></div>
        </div>
        <div class="um-stat">
            <div class="um-stat-icon warn"><i class="fas fa-user-shield"></i></div>
            <div><div class="um-stat-label">Admins</div><div class="um-stat-value" id="statAdmins">–</div></div>
        </div>
    </div>

    <div class="um-panel">
        <div class="um-toolbar">
            <div class="um-search">
                <i class="fas fa-search"></i>
                <input type="text" id="umSearch" class="um-field" placeholder="Search name, username or email…">
            </div>
            <select id="umRole" class="um-field um-select">
                <option value="">All roles</option>
                <?php foreach ($roles as $val => $label): ?>
                    <option value="<?= htmlspecialchars(strtolower($val)) ?>"><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="umStatus" class="um-field um-select">
                <option value="">All statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <span class="um-count" id="umCount"></span>
        </div>

        <div class="um-table-wrap">
            <table id="userTable" class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="userTableBody">
                    <tr>
                        <td colspan="8" class="um-state">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading users…
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- =================== ADD USER MODAL =================== -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="addUserForm" class="modal-content" novalidate>
            <div class="modal-header">
                <h5 class="modal-title"><span class="mi"><i class="fas fa-user-plus"></i></span>Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                        <div class="invalid-feedback">Please provide a first name.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                        <div class="invalid-feedback">Please provide a last name.</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" autocomplete="off" required>
                    <div class="invalid-feedback">Please choose a username.</div>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                    <div class="invalid-feedback">Please provide a valid email.</div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="pw-wrap">
                        <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" required minlength="6">
                        <button type="button" class="pw-toggle" onclick="togglePassword()" tabindex="-1" aria-label="Show password"><i class="fas fa-eye" id="pwIcon"></i></button>
                        <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                    </div>
                </div>
                <div class="mb-1">
                    <label for="role" class="form-label">Role</label>
                    <select name="role" id="role" class="form-select" required>
                        <option value="">Select role</option>
                        <?php foreach ($roles as $val => $label): ?>
                            <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Please select a role.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="um-btn um-btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="um-btn um-btn-primary">
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    Save User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- =================== EDIT USER MODAL =================== -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editUserForm" class="modal-content" novalidate>
            <div class="modal-header">
                <h5 class="modal-title"><span class="mi"><i class="fas fa-user-edit"></i></span>Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit_user_id" name="id">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="edit_first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="edit_first_name" name="first_name" required>
                        <div class="invalid-feedback">Please provide a first name.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="edit_last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="edit_last_name" name="last_name" required>
                        <div class="invalid-feedback">Please provide a last name.</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="edit_username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="edit_username" name="username" required>
                    <div class="invalid-feedback">Please choose a username.</div>
                </div>
                <div class="mb-3">
                    <label for="edit_email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="edit_email" name="email" required>
                    <div class="invalid-feedback">Please provide a valid email.</div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-1">
                        <label for="edit_role" class="form-label">Role</label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <?php foreach ($roles as $val => $label): ?>
                                <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-1">
                        <label for="edit_is_active" class="form-label">Status</label>
                        <select name="is_active" id="edit_is_active" class="form-select" required>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="um-btn um-btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="um-btn um-btn-primary">
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    Update User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ===== Scripts ===== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
const $ = id => document.getElementById(id);
const modal = id => bootstrap.Modal.getOrCreateInstance($(id));

const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true });
function showAlert(msg, type) {
    Toast.fire({ icon: type === 'success' ? 'success' : 'error', title: String(msg) });
}

function stateRow(icon, text) {
    return `<tr><td colspan="8" class="um-state"><i class="fas ${icon}"></i>${text}</td></tr>`;
}

/* ---------- Table enhancement (works on rows rendered by user_action.php) ---------- */
const AVATAR_COLORS = ['#4f46e5', '#0891b2', '#059669', '#d97706', '#db2777', '#7c3aed', '#2563eb'];

function enhanceRows() {
    document.querySelectorAll('#userTableBody tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');
        if (cells.length < 6) return;

        // Avatar + name
        const nameCell = cells[1];
        if (!nameCell.querySelector('.um-user')) {
            const name = nameCell.textContent.trim();
            const initials = name.split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase() || '?';
            const color = AVATAR_COLORS[(parseInt(cells[0].textContent, 10) || name.length) % AVATAR_COLORS.length];
            nameCell.innerHTML = `<div class="um-user"><span class="um-avatar" style="background:${color}"></span><span></span></div>`;
            nameCell.querySelector('.um-avatar').textContent = initials;
            nameCell.querySelector('.um-user span:last-child').textContent = name;
        }

        // Plain-text role / status become badges
        [[4, 'role'], [5, 'status']].forEach(([i, kind]) => {
            const cell = cells[i];
            if (cell.children.length) return;
            const text = cell.textContent.trim();
            const key = text.toLowerCase().replace(/\s+/g, '_');
            cell.innerHTML = `<span class="um-badge ${kind === 'status' ? 'status' : ''} ${key}"></span>`;
            cell.firstChild.textContent = text;
        });
    });
}

function updateStats(rows) {
    let active = 0, inactive = 0, admins = 0;
    rows.forEach(tr => {
        const c = tr.querySelectorAll('td');
        const role = c[4].textContent.trim().toLowerCase();
        const status = c[5].textContent.trim().toLowerCase();
        status.includes('inactive') ? inactive++ : active++;
        if (role === 'admin') admins++;
    });
    $('statTotal').textContent = rows.length;
    $('statActive').textContent = active;
    $('statInactive').textContent = inactive;
    $('statAdmins').textContent = admins;
}

function applyFilters() {
    const q = $('umSearch').value.trim().toLowerCase();
    const role = $('umRole').value;
    const status = $('umStatus').value;
    const rows = Array.from(document.querySelectorAll('#userTableBody tr')).filter(tr => tr.querySelectorAll('td').length >= 6);
    let shown = 0;

    rows.forEach(tr => {
        const c = tr.querySelectorAll('td');
        const rRole = c[4].textContent.trim().toLowerCase().replace(/\s+/g, '_');
        const rStatus = c[5].textContent.trim().toLowerCase().includes('inactive') ? 'inactive' : 'active';
        const ok = tr.textContent.toLowerCase().includes(q)
                && (!role || rRole === role)
                && (!status || rStatus === status);
        tr.style.display = ok ? '' : 'none';
        if (ok) shown++;
    });

    $('umCount').textContent = rows.length ? `Showing ${shown} of ${rows.length}` : '';
    document.querySelectorAll('#userTableBody .um-filter-empty').forEach(n => n.remove());
    if (rows.length && !shown) {
        $('userTableBody').insertAdjacentHTML('beforeend',
            stateRow('fa-user-slash', 'No users match your filters').replace('<tr>', '<tr class="um-filter-empty">'));
    }
}

/* ---------- Data ---------- */
function loadUsers() {
    fetch('user_action.php?action=list')
        .then(res => { if (!res.ok) throw new Error(); return res.text(); })
        .then(html => {
            $('userTableBody').innerHTML = html.trim() || stateRow('fa-users', 'No users found');
            enhanceRows();
            const rows = Array.from(document.querySelectorAll('#userTableBody tr')).filter(tr => tr.querySelectorAll('td').length >= 6);
            updateStats(rows);
            applyFilters();
        })
        .catch(() => {
            $('userTableBody').innerHTML = stateRow('fa-triangle-exclamation', 'Error loading users');
        });
}

function populateEditForm(user) {
    $('edit_user_id').value = user.id;
    $('edit_first_name').value = user.first_name || '';
    $('edit_last_name').value = user.last_name || '';
    $('edit_username').value = user.username || '';
    $('edit_email').value = user.email || '';
    $('edit_role').value = user.role || 'user';
    $('edit_is_active').value = (user.is_active ?? 1).toString();
}

async function editUser(id) {
    try {
        const res = await fetch(`user_action.php?action=get&id=${encodeURIComponent(id)}`);
        if (!res.ok) throw new Error();
        populateEditForm(await res.json());
        $('editUserForm').classList.remove('was-validated');
        modal('editUserModal').show();
    } catch {
        showAlert('Failed to load user details', 'danger');
    }
}

async function deleteUser(id) {
    const confirm = await Swal.fire({
        title: 'Delete this user?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, delete'
    });
    if (!confirm.isConfirmed) return;

    const formData = new FormData();
    formData.append('id', id);
    formData.append('csrf_token', csrfToken);

    try {
        const res = await fetch('user_action.php?action=delete', { method: 'POST', body: formData });
        const result = (await res.text()).trim();
        if (result === 'success') { showAlert('User deleted successfully', 'success'); loadUsers(); }
        else showAlert(result, 'danger');
    } catch {
        showAlert('Server error', 'danger');
    }
}

async function submitForm(form, action, modalId, okMessage, resetAfter) {
    if (!form.checkValidity()) { form.classList.add('was-validated'); return; }

    const btn = form.querySelector('button[type="submit"]');
    const spinner = btn.querySelector('.spinner-border');
    spinner.classList.remove('d-none'); btn.disabled = true;

    const fd = new FormData(form);
    fd.append('csrf_token', csrfToken);

    try {
        const res = await fetch(`user_action.php?action=${action}`, { method: 'POST', body: fd });
        const result = (await res.text()).trim();
        if (result === 'success') {
            showAlert(okMessage, 'success');
            modal(modalId).hide();
            if (resetAfter) { form.reset(); form.classList.remove('was-validated'); }
            loadUsers();
        } else showAlert(result, 'danger');
    } catch {
        showAlert('Server error', 'danger');
    } finally {
        spinner.classList.add('d-none'); btn.disabled = false;
    }
}

function togglePassword() {
    const input = $('password'), icon = $('pwIcon');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
}

document.addEventListener('DOMContentLoaded', () => {
    loadUsers();

    $('umSearch').addEventListener('input', applyFilters);
    $('umRole').addEventListener('change', applyFilters);
    $('umStatus').addEventListener('change', applyFilters);

    $('addUserForm').addEventListener('submit', e => {
        e.preventDefault();
        submitForm(e.target, 'add', 'addUserModal', 'User added successfully', true);
    });
    $('editUserForm').addEventListener('submit', e => {
        e.preventDefault();
        submitForm(e.target, 'update', 'editUserModal', 'User updated successfully', false);
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>