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
?>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-users me-2 text-success"></i>User Management</h1>
        <button class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus"></i> Add User
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" id="userTable">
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
                            <td colspan="8" class="text-center text-muted py-3">
                                <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                                Loading users...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- =================== ADD USER MODAL =================== -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="addUserForm" class="modal-content shadow-lg" novalidate>
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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
                    <input type="text" class="form-control" id="username" name="username" required>
                    <div class="invalid-feedback">Please choose a username.</div>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                    <div class="invalid-feedback">Please provide a valid email.</div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="6">
                    <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                </div>
                <div class="mb-3">
                    <label for="role" class="form-label">Role</label>
                    <select name="role" id="role" class="form-select" required>
                        <option value="">Select Role</option>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                        <option value="validator">Validator</option>
                        <option value="viewer">Viewer</option>
                          <option value="FCA_Admin">FCA_admin</option>
                           <option value="Agri">Agri</option>
                    </select>
                    <div class="invalid-feedback">Please select a role.</div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    Save User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- =================== EDIT USER MODAL =================== -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editUserForm" class="modal-content shadow-lg" novalidate>
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Edit User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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
                <div class="mb-3">
                    <label for="edit_role" class="form-label">Role</label>
                    <select name="role" id="edit_role" class="form-select">
                        <<option value="user">User</option>
                        <option value="admin">Admin</option>
                        <option value="validator">Validator</option>
                        <option value="viewer">Viewer</option>
                          <option value="FCA_Admin">FCA_admin</option>
                           <option value="Agri">Agri</option>
                    </select>
                    <div class="invalid-feedback">Please select a role.</div>
                </div>
                <div class="mb-3">
                    <label for="edit_is_active" class="form-label">Status</label>
                    <select name="is_active" id="edit_is_active" class="form-select" required>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                    <div class="invalid-feedback">Please select a status.</div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    Update User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ===== Scripts ===== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrfToken = '<?php echo $_SESSION["csrf_token"] ?? ""; ?>';

// Load Users
function loadUsers() {
    fetch('user_action.php?action=list')
        .then(res => res.text())
        .then(html => {
            document.getElementById('userTableBody').innerHTML = html.trim() ||
                '<tr><td colspan="8" class="text-center text-muted py-3">No users found</td></tr>';
        })
        .catch(() => {
            document.getElementById('userTableBody').innerHTML = '<tr><td colspan="8" class="text-center text-danger py-3">Error loading users</td></tr>';
        });
}

// Populate Edit Form
function populateEditForm(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_first_name').value = user.first_name || '';
    document.getElementById('edit_last_name').value = user.last_name || '';
    document.getElementById('edit_username').value = user.username || '';
    document.getElementById('edit_email').value = user.email || '';
    document.getElementById('edit_role').value = user.role || 'user';
    document.getElementById('edit_is_active').value = user.is_active?.toString() || '1';
}

// Edit User
async function editUser(id) {
    const res = await fetch(`user_action.php?action=get&id=${id}`);
    const user = await res.json();
    populateEditForm(user);
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

// Delete User
async function deleteUser(id) {
    if (!confirm('Are you sure you want to delete this user?')) return;

    const formData = new FormData();
    formData.append('id', id);
    formData.append('csrf_token', csrfToken);

    const res = await fetch('user_action.php?action=delete', { method: 'POST', body: formData });
    const result = await res.text();
    if (result === 'success') {
        showAlert('User deleted successfully!', 'success');
        loadUsers();
    } else showAlert(result, 'danger');
}

// Update User
async function updateUser() {
    const form = document.getElementById('editUserForm');
    const btn = form.querySelector('button[type="submit"]');
    const spinner = btn.querySelector('.spinner-border');

    spinner.classList.remove('d-none'); btn.disabled = true;
    const formData = new FormData(form); formData.append('csrf_token', csrfToken);

    const res = await fetch('user_action.php?action=update', { method: 'POST', body: formData });
    const result = await res.text();

    if (result === 'success') {
        showAlert('User updated successfully!', 'success');
        loadUsers();
        bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
    } else showAlert(result, 'danger');

    spinner.classList.add('d-none'); btn.disabled = false;
}

// Alerts
function showAlert(msg, type) {
    document.querySelectorAll('.alert.position-fixed').forEach(a => a.remove());
    const div = document.createElement('div');
    div.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    div.style = 'top:20px;right:20px;z-index:9999;min-width:300px;';
    div.innerHTML = `${msg}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 5000);
}

// Form Actions
document.addEventListener('DOMContentLoaded', () => {
    loadUsers();

    // Add User
    const addForm = document.getElementById('addUserForm');
    addForm.addEventListener('submit', async e => {
        e.preventDefault();
        if (!addForm.checkValidity()) { addForm.classList.add('was-validated'); return; }

        const btn = addForm.querySelector('button[type="submit"]');
        const spinner = btn.querySelector('.spinner-border');
        spinner.classList.remove('d-none'); btn.disabled = true;

        const fd = new FormData(addForm);
        fd.append('csrf_token', csrfToken);
        const res = await fetch('user_action.php?action=add', { method: 'POST', body: fd });
        const result = await res.text();

        if (result === 'success') {
            showAlert('User added successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('addUserModal')).hide();
            addForm.reset();
            loadUsers();
        } else showAlert(result, 'danger');

        spinner.classList.add('d-none'); btn.disabled = false;
    });

    // Edit User
    document.getElementById('editUserForm').addEventListener('submit', e => {
        e.preventDefault();
        updateUser();
    });
});
</script>

<!-- ===== Custom Styles ===== -->
<style>
body {
    background-color: #f8f9fc;
    font-family: 'Inter', system-ui, sans-serif;
}
.table thead {
    background: linear-gradient(90deg, #198754 0%, #20c997 100%);
    color: #fff;
}
.table tbody tr:hover {
    background-color: #f1f3f6;
}
.badge-role { font-size: 0.75rem; padding: 0.4em 0.65em; border-radius: 50rem; }
.badge-role.user { background:#0d6efd1a; color:#0d6efd; }
.badge-role.admin { background:#dc35451a; color:#dc3545; }
.badge-role.validator { background:#fd7e141a; color:#fd7e14; }
.badge-role.viewer { background:#6c757d1a; color:#6c757d; }
.badge-status.active { background:#d1e7dd; color:#0f5132; }
.badge-status.inactive { background:#f8d7da; color:#842029; }
.modal-content { border-radius: 1rem; }
.alert.position-fixed { animation: fadeInDown 0.4s ease; }
@keyframes fadeInDown { from{opacity:0;transform:translateY(-15px);} to{opacity:1;transform:translateY(0);} }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
