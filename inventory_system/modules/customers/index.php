<?php
session_start();
$page_title = 'Customers';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $customer_name = sanitize($conn, $_POST['customer_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $email = sanitize($conn, $_POST['email']);
    $address = sanitize($conn, $_POST['address']);

    if (empty($customer_name)) {
        $message = 'Customer name is required.';
        $message_type = 'danger';
    } else {
        if ($action === 'add') {
            $conn->query("INSERT INTO customers (customer_name, phone, email, address) VALUES ('$customer_name', '$phone', '$email', '$address')");
            logAction($conn, $_SESSION['user_id'], 'ADD_CUSTOMER', "Added customer: $customer_name");
            $message = 'Customer added successfully!';
            $message_type = 'success';
        } elseif ($action === 'edit') {
            $id = (int)$_POST['customer_id'];
            $conn->query("UPDATE customers SET customer_name='$customer_name', phone='$phone', email='$email', address='$address' WHERE customer_id=$id");
            logAction($conn, $_SESSION['user_id'], 'EDIT_CUSTOMER', "Updated customer ID: $id");
            $message = 'Customer updated successfully!';
            $message_type = 'success';
        }
    }
} elseif (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $check = $conn->query("SELECT COUNT(*) as cnt FROM sales WHERE customer_id=$id");
    if ($check->fetch_assoc()['cnt'] > 0) {
        $message = 'Cannot delete: This customer has sales records.';
        $message_type = 'danger';
    } else {
        $conn->query("DELETE FROM customers WHERE customer_id=$id");
        logAction($conn, $_SESSION['user_id'], 'DELETE_CUSTOMER', "Deleted customer ID: $id");
        $message = 'Customer deleted successfully!';
        $message_type = 'success';
    }
}

$customers = $conn->query("SELECT c.*, COUNT(s.sale_id) as sale_count, COALESCE(SUM(s.total_amount),0) as total_spent FROM customers c LEFT JOIN sales s ON c.customer_id=s.customer_id GROUP BY c.customer_id ORDER BY c.created_at DESC");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-people me-2 text-primary"></i>Customers</h4>
        <p class="text-muted mb-0">Manage your customers</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i>Add Customer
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
        <i class="bi bi-list-ul me-2"></i>All Customers
        <span class="badge bg-primary ms-2"><?= $customers->num_rows ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Total Sales</th>
                        <th>Total Spent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($cust = $customers->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($cust['customer_name']) ?></td>
                            <td><?= htmlspecialchars($cust['phone'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($cust['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($cust['address'] ?? '-') ?></td>
                            <td><span class="badge bg-info"><?= $cust['sale_count'] ?></span></td>
                            <td class="fw-semibold text-success">ETB <?= formatCurrency($cust['total_spent']) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" onclick="editCustomer(<?= htmlspecialchars(json_encode($cust)) ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete('index.php?delete=<?= $cust['customer_id'] ?>', '<?= addslashes($cust['customer_name']) ?>')">
                                    <i class="bi bi-trash"></i>
                                </button>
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
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="customer_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone</label>
                            <input type="text" class="form-control" name="phone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Address</label>
                            <textarea class="form-control" name="address" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save</button>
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
                <input type="hidden" name="customer_id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="customer_name" id="edit_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone</label>
                            <input type="text" class="form-control" name="phone" id="edit_phone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Address</label>
                            <textarea class="form-control" name="address" id="edit_address" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra_js = <<<JS
<script>
function editCustomer(c) {
    document.getElementById('edit_id').value = c.customer_id;
    document.getElementById('edit_name').value = c.customer_name;
    document.getElementById('edit_phone').value = c.phone || '';
    document.getElementById('edit_email').value = c.email || '';
    document.getElementById('edit_address').value = c.address || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
JS;
require_once '../../includes/footer.php';
?>
