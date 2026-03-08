<?php
session_start();
$page_title = 'Suppliers';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $supplier_name = sanitize($conn, $_POST['supplier_name']);
    $contact_name = sanitize($conn, $_POST['contact_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $email = sanitize($conn, $_POST['email']);
    $address = sanitize($conn, $_POST['address']);

    if (empty($supplier_name)) {
        $message = 'Supplier name is required.';
        $message_type = 'danger';
    } else {
        if ($action === 'add') {
            $conn->query("INSERT INTO suppliers (supplier_name, contact_name, phone, email, address) VALUES ('$supplier_name', '$contact_name', '$phone', '$email', '$address')");
            logAction($conn, $_SESSION['user_id'], 'ADD_SUPPLIER', "Added supplier: $supplier_name");
            $message = 'Supplier added successfully!';
            $message_type = 'success';
        } elseif ($action === 'edit') {
            $id = (int)$_POST['supplier_id'];
            $conn->query("UPDATE suppliers SET supplier_name='$supplier_name', contact_name='$contact_name', phone='$phone', email='$email', address='$address' WHERE supplier_id=$id");
            logAction($conn, $_SESSION['user_id'], 'EDIT_SUPPLIER', "Updated supplier ID: $id");
            $message = 'Supplier updated successfully!';
            $message_type = 'success';
        }
    }
} elseif (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $check = $conn->query("SELECT COUNT(*) as cnt FROM purchases WHERE supplier_id=$id");
    if ($check->fetch_assoc()['cnt'] > 0) {
        $message = 'Cannot delete: This supplier has purchase records.';
        $message_type = 'danger';
    } else {
        $conn->query("DELETE FROM suppliers WHERE supplier_id=$id");
        logAction($conn, $_SESSION['user_id'], 'DELETE_SUPPLIER', "Deleted supplier ID: $id");
        $message = 'Supplier deleted successfully!';
        $message_type = 'success';
    }
}

$suppliers = $conn->query("SELECT s.*, COUNT(p.purchase_id) as purchase_count FROM suppliers s LEFT JOIN purchases p ON s.supplier_id=p.supplier_id GROUP BY s.supplier_id ORDER BY s.created_at DESC");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-truck me-2 text-primary"></i>Suppliers</h4>
        <p class="text-muted mb-0">Manage your suppliers</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i>Add Supplier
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
        <i class="bi bi-list-ul me-2"></i>All Suppliers
        <span class="badge bg-primary ms-2"><?= $suppliers->num_rows ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Purchases</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($sup = $suppliers->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($sup['supplier_name']) ?></td>
                            <td><?= htmlspecialchars($sup['contact_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($sup['phone'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($sup['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($sup['address'] ?? '-') ?></td>
                            <td><span class="badge bg-info"><?= $sup['purchase_count'] ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" onclick="editSupplier(<?= htmlspecialchars(json_encode($sup)) ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete('index.php?delete=<?= $sup['supplier_id'] ?>', '<?= addslashes($sup['supplier_name']) ?>')">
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
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Supplier Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="supplier_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Contact Person</label>
                            <input type="text" class="form-control" name="contact_name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone</label>
                            <input type="text" class="form-control" name="phone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="col-12">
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
                <input type="hidden" name="supplier_id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Supplier Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="supplier_name" id="edit_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Contact Person</label>
                            <input type="text" class="form-control" name="contact_name" id="edit_contact">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone</label>
                            <input type="text" class="form-control" name="phone" id="edit_phone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email">
                        </div>
                        <div class="col-12">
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
function editSupplier(s) {
    document.getElementById('edit_id').value = s.supplier_id;
    document.getElementById('edit_name').value = s.supplier_name;
    document.getElementById('edit_contact').value = s.contact_name || '';
    document.getElementById('edit_phone').value = s.phone || '';
    document.getElementById('edit_email').value = s.email || '';
    document.getElementById('edit_address').value = s.address || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
JS;
require_once '../../includes/footer.php';
?>
