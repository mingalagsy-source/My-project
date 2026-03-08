<?php
session_start();
$page_title = 'Users';
require_once '../../includes/header.php';

// Only Admin can access
if (!hasRole(['Admin'])) {
    echo '<div class="alert alert-danger"><i class="bi bi-shield-x me-2"></i>Access denied. Admin only.</div>';
    require_once '../../includes/footer.php';
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $fullname = sanitize($conn, $_POST['fullname']);
    $username = sanitize($conn, $_POST['username']);
    $email = sanitize($conn, $_POST['email']);
    $role = sanitize($conn, $_POST['role']);
    $status = sanitize($conn, $_POST['status']);

    if ($action === 'add') {
        $password = $_POST['password'] ?? '';
        if (empty($fullname) || empty($username) || empty($email) || empty($password)) {
            $message = 'All fields are required.';
            $message_type = 'danger';
        } else {
            $check = $conn->query("SELECT user_id FROM users WHERE username='$username' OR email='$email'");
            if ($check->num_rows > 0) {
                $message = 'Username or email already exists.';
                $message_type = 'danger';
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $conn->query("INSERT INTO users (fullname, username, password, role, email, status, last_login) VALUES ('$fullname', '$username', '$hashed', '$role', '$email', '$status', '0000-00-00 00:00:00')");
                logAction($conn, $_SESSION['user_id'], 'CREATE_USER', "Created new user: $username ($role)");
                $message = 'User created successfully!';
                $message_type = 'success';
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['user_id'];
        $password = $_POST['password'] ?? '';
        if (empty($fullname) || empty($username) || empty($email)) {
            $message = 'Name, username, and email are required.';
            $message_type = 'danger';
        } else {
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $conn->query("UPDATE users SET fullname='$fullname', username='$username', email='$email', role='$role', status='$status', password='$hashed' WHERE user_id=$id");
            } else {
                $conn->query("UPDATE users SET fullname='$fullname', username='$username', email='$email', role='$role', status='$status' WHERE user_id=$id");
            }
            logAction($conn, $_SESSION['user_id'], 'EDIT_USER', "Updated user ID: $id ($username)");
            $message = 'User updated successfully!';
            $message_type = 'success';
        }
    }
} elseif (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id === (int)$_SESSION['user_id']) {
        $message = 'You cannot delete your own account.';
        $message_type = 'danger';
    } else {
        $conn->query("UPDATE users SET status='Inactive' WHERE user_id=$id");
        logAction($conn, $_SESSION['user_id'], 'DELETE_USER', "Deactivated user ID: $id");
        $message = 'User deactivated successfully!';
        $message_type = 'success';
    }
}

$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-person-gear me-2 text-primary"></i>Users</h4>
        <p class="text-muted mb-0">Manage system users</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i>Add User
    </button>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible alert-auto fade show">
        <i class="bi bi-<?= $message_type === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card content-card">
    <div class="card-header">
        <i class="bi bi-list-ul me-2"></i>All Users
        <span class="badge bg-primary ms-2"><?= $users->num_rows ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                                         style="width:32px;height:32px;font-size:0.8rem;font-weight:600;flex-shrink:0;">
                                        <?= strtoupper(substr($user['fullname'], 0, 1)) ?>
                                    </div>
                                    <span class="fw-semibold"><?= htmlspecialchars($user['fullname']) ?></span>
                                </div>
                            </td>
                            <td><code><?= htmlspecialchars($user['username']) ?></code></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <?php
                                $role_colors = ['Admin' => 'danger', 'Manager' => 'warning', 'Cashier' => 'info', 'Storekeeper' => 'secondary'];
                                $rc = $role_colors[$user['role']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $rc ?>"><?= $user['role'] ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $user['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $user['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?= $user['last_login'] && $user['last_login'] !== '0000-00-00 00:00:00'
                                    ? date('M d, Y H:i', strtotime($user['last_login']))
                                    : '<span class="text-muted">Never</span>' ?>
                            </td>
                            <td>
                                <?php if ($user['user_id'] !== (int)$_SESSION['user_id']): ?>
                                    <button class="btn btn-sm btn-outline-primary" onclick="editUser(<?= htmlspecialchars(json_encode($user)) ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger"
                                            onclick="confirmDelete('index.php?delete=<?= $user['user_id'] ?>', '<?= addslashes($user['fullname']) ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="fullname" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Role</label>
                            <select class="form-select" name="role">
                                <option value="Admin">Admin</option>
                                <option value="Manager">Manager</option>
                                <option value="Cashier">Cashier</option>
                                <option value="Storekeeper">Storekeeper</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="fullname" id="edit_fullname" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" id="edit_username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">New Password <small class="text-muted">(leave blank to keep)</small></label>
                            <input type="password" class="form-control" name="password" placeholder="Leave blank to keep current">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Role</label>
                            <select class="form-select" name="role" id="edit_role">
                                <option value="Admin">Admin</option>
                                <option value="Manager">Manager</option>
                                <option value="Cashier">Cashier</option>
                                <option value="Storekeeper">Storekeeper</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra_js = <<<JS
<script>
function editUser(u) {
    document.getElementById('edit_id').value = u.user_id;
    document.getElementById('edit_fullname').value = u.fullname;
    document.getElementById('edit_username').value = u.username;
    document.getElementById('edit_email').value = u.email;
    document.getElementById('edit_role').value = u.role;
    document.getElementById('edit_status').value = u.status;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
JS;
require_once '../../includes/footer.php';
?>
