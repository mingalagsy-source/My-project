<?php
session_start();
$page_title = 'Materials / Products';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $category_id = (int)$_POST['category_id'];
        $material_code = sanitize($conn, $_POST['material_code']);
        $material_name = sanitize($conn, $_POST['material_name']);
        $unit = sanitize($conn, $_POST['unit']);
        $cost_price = (float)$_POST['cost_price'];
        $selling_price = (float)$_POST['selling_price'];
        $reorder_level = (int)$_POST['reorder_level'];
        $status = sanitize($conn, $_POST['status']);

        if (empty($material_code) || empty($material_name) || empty($unit)) {
            $message = 'Code, name, and unit are required.';
            $message_type = 'danger';
        } elseif ($cost_price < 0 || $selling_price < 0) {
            $message = 'Prices cannot be negative.';
            $message_type = 'danger';
        } else {
            if ($action === 'add') {
                $check = $conn->query("SELECT material_id FROM materials WHERE material_code='$material_code'");
                if ($check->num_rows > 0) {
                    $message = 'Material code already exists.';
                    $message_type = 'danger';
                } else {
                    $conn->query("INSERT INTO materials (category_id, material_code, material_name, unit, cost_price, selling_price, reorder_level, status) VALUES ($category_id, '$material_code', '$material_name', '$unit', $cost_price, $selling_price, $reorder_level, '$status')");
                    logAction($conn, $_SESSION['user_id'], 'ADD_MATERIAL', "Added material: $material_name ($material_code)");
                    $message = 'Material added successfully!';
                    $message_type = 'success';
                }
            } else {
                $id = (int)$_POST['material_id'];
                $conn->query("UPDATE materials SET category_id=$category_id, material_code='$material_code', material_name='$material_name', unit='$unit', cost_price=$cost_price, selling_price=$selling_price, reorder_level=$reorder_level, status='$status' WHERE material_id=$id");
                logAction($conn, $_SESSION['user_id'], 'EDIT_MATERIAL', "Updated material ID: $id");
                $message = 'Material updated successfully!';
                $message_type = 'success';
            }
        }
    }
} elseif (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("UPDATE materials SET status='Inactive' WHERE material_id=$id");
    logAction($conn, $_SESSION['user_id'], 'DELETE_MATERIAL', "Deactivated material ID: $id");
    $message = 'Material deactivated successfully!';
    $message_type = 'success';
}

$materials = $conn->query("SELECT m.*, c.category_name FROM materials m LEFT JOIN categories c ON m.category_id=c.category_id ORDER BY m.created_at DESC");
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-box-seam me-2 text-primary"></i>Materials / Products</h4>
        <p class="text-muted mb-0">Manage your inventory items</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i>Add Material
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
        <i class="bi bi-list-ul me-2"></i>All Materials
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Cost Price</th>
                        <th>Selling Price</th>
                        <th>Stock</th>
                        <th>Reorder Level</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($mat = $materials->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><code><?= htmlspecialchars($mat['material_code']) ?></code></td>
                            <td class="fw-semibold"><?= htmlspecialchars($mat['material_name']) ?></td>
                            <td><?= htmlspecialchars($mat['category_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($mat['unit']) ?></td>
                            <td>ETB <?= formatCurrency($mat['cost_price']) ?></td>
                            <td>ETB <?= formatCurrency($mat['selling_price']) ?></td>
                            <td>
                                <span class="badge <?= $mat['stock'] <= $mat['reorder_level'] ? ($mat['stock'] == 0 ? 'bg-danger' : 'bg-warning text-dark') : 'bg-success' ?>">
                                    <?= $mat['stock'] ?>
                                </span>
                            </td>
                            <td><?= $mat['reorder_level'] ?></td>
                            <td>
                                <span class="badge <?= $mat['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $mat['status'] ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" onclick="editMaterial(<?= htmlspecialchars(json_encode($mat)) ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete('index.php?delete=<?= $mat['material_id'] ?>', '<?= addslashes($mat['material_name']) ?>')">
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
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Material</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Material Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="material_code" required placeholder="e.g. F001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Material Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="material_name" required placeholder="Product name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category</label>
                            <select class="form-select" name="category_id">
                                <option value="0">-- Select Category --</option>
                                <?php
                                $categories->data_seek(0);
                                while ($cat = $categories->fetch_assoc()):
                                ?>
                                    <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Unit <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="unit" required placeholder="e.g. KG, Pack, Each">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Cost Price (ETB) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="cost_price" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Selling Price (ETB) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="selling_price" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Reorder Level</label>
                            <input type="number" class="form-control" name="reorder_level" value="10" min="0">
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
                <input type="hidden" name="material_id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Material</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Material Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="material_code" id="edit_code" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Material Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="material_name" id="edit_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category</label>
                            <select class="form-select" name="category_id" id="edit_category">
                                <option value="0">-- Select Category --</option>
                                <?php
                                $categories->data_seek(0);
                                while ($cat = $categories->fetch_assoc()):
                                ?>
                                    <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Unit <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="unit" id="edit_unit" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Cost Price (ETB)</label>
                            <input type="number" class="form-control" name="cost_price" id="edit_cost" step="0.01" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Selling Price (ETB)</label>
                            <input type="number" class="form-control" name="selling_price" id="edit_selling" step="0.01" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Reorder Level</label>
                            <input type="number" class="form-control" name="reorder_level" id="edit_reorder" min="0">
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
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra_js = <<<JS
<script>
function editMaterial(mat) {
    document.getElementById('edit_id').value = mat.material_id;
    document.getElementById('edit_code').value = mat.material_code;
    document.getElementById('edit_name').value = mat.material_name;
    document.getElementById('edit_category').value = mat.category_id || 0;
    document.getElementById('edit_unit').value = mat.unit;
    document.getElementById('edit_cost').value = mat.cost_price;
    document.getElementById('edit_selling').value = mat.selling_price;
    document.getElementById('edit_reorder').value = mat.reorder_level;
    document.getElementById('edit_status').value = mat.status;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
JS;
require_once '../../includes/footer.php';
?>
