<?php
session_start();
$page_title = 'Activity Logs';
require_once '../../includes/header.php';

if (!hasRole(['Admin', 'Manager'])) {
    echo '<div class="alert alert-danger"><i class="bi bi-shield-x me-2"></i>Access denied.</div>';
    require_once '../../includes/footer.php';
    exit;
}

$from_date = $_GET['from_date'] ?? date('Y-m-d');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
$user_filter = (int)($_GET['user_id'] ?? 0);

$from = sanitize($conn, $from_date);
$to = sanitize($conn, $to_date);

$where = "WHERE DATE(l.created_at) BETWEEN '$from' AND '$to'";
if ($user_filter > 0) {
    $where .= " AND l.user_id=$user_filter";
}

$logs = $conn->query("SELECT l.*, u.fullname, u.username FROM user_logs l LEFT JOIN users u ON l.user_id=u.user_id $where ORDER BY l.created_at DESC");
$users = $conn->query("SELECT user_id, fullname, username FROM users ORDER BY fullname");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-journal-text me-2 text-primary"></i>Activity Logs</h4>
        <p class="text-muted mb-0">System activity and audit trail</p>
    </div>
</div>

<!-- Filter -->
<div class="card content-card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold">From Date</label>
                <input type="date" class="form-control" name="from_date" value="<?= $from_date ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">To Date</label>
                <input type="date" class="form-control" name="to_date" value="<?= $to_date ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">User</label>
                <select class="form-select" name="user_id">
                    <option value="0">All Users</option>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <option value="<?= $u['user_id'] ?>" <?= $user_filter === (int)$u['user_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['fullname']) ?> (<?= htmlspecialchars($u['username']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card content-card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-list-ul me-2"></i>Activity Log</span>
        <span class="badge bg-primary"><?= $logs->num_rows ?> records</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>IP Address</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($log = $logs->fetch_assoc()):
                        $action_colors = [
                            'LOGIN' => 'success', 'LOGOUT' => 'secondary',
                            'CREATE_PURCHASE' => 'primary', 'CREATE_SALE' => 'info',
                            'ADD_MATERIAL' => 'success', 'EDIT_MATERIAL' => 'warning',
                            'DELETE_MATERIAL' => 'danger', 'STOCK_ADJUSTMENT' => 'warning',
                            'CREATE_USER' => 'primary', 'EDIT_USER' => 'warning',
                            'DELETE_USER' => 'danger', 'DELETE_PURCHASE' => 'danger',
                            'DELETE_SALE' => 'danger',
                        ];
                        $ac = $action_colors[$log['action']] ?? 'secondary';
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($log['fullname'] ?? 'Unknown') ?></div>
                                <small class="text-muted"><?= htmlspecialchars($log['username'] ?? '') ?></small>
                            </td>
                            <td><span class="badge bg-<?= $ac ?>"><?= htmlspecialchars($log['action']) ?></span></td>
                            <td><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                            <td><code><?= htmlspecialchars($log['ip_address'] ?? '-') ?></code></td>
                            <td><?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
