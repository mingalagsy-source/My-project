<?php
session_start();
$page_title = 'Categories';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = sanitize($conn, $_POST['category_name']);
        $desc = sanitize($conn, $_POST['description']);
        if (empty($name)) {
            $message = 'Category name is required.';
            $message_type = 'danger';
        } else {
            $check = $conn->query("SELECT category_id FROM categories WHERE category_name='$name'");
            if ($check->num_rows > 0) {
                $message = 'Category name already exists.';
                $message_type = 'danger';
            } else {
                $conn->query("INSERT INTO categories (category_name, description) VALUES ('$name', '$desc')");
                logAction($conn, $_SESSION['user_id'], 'ADD_CATEGORY', "Added category: $name");
                $message = 'Category added successfully!';
                $message_type = 'success';
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['category_id'];
        $name = sanitize($conn, $_POST['category_name']);
        $desc = sanitize($conn, $_POST['description']);
        if (empty($name)) {
            $message = 'Category name is required.';
            $message_type = 'danger';
        } else {
            $conn->query("UPDATE categories SET category_name='$name', description='$desc' WHERE category_id=$id");
            logAction($conn, $_SESSION['user_id'], 'EDIT_CATEGORY', "Updated category ID: $id");
            $message = 'Category updated successfully!';
            $message_type = 'success';
        }
    }
} elseif (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Check if category has materials
    $check = $conn->query("SELECT COUNT(*) as cnt FROM materials WHERE category_id=$id");
    if ($check->fetch_assoc()['cnt'] > 0) {
        $message = 'Cannot delete: This category has associated materials.';
        $message_type = 'danger';
    } else {
        $conn->query("DELETE FROM categories WHERE category_id=$id");
        logAction($conn, $_SESSION['user_id'], 'DELETE_CATEGORY', "Deleted category ID: $id");
        $message = 'Category deleted successfully!';
        $message_type = 'success';
    }
}

$categories = $conn->query("SELECT c.*, COUNT(m.material_id) as material_count FROM categories c LEFT JOIN materials m ON c.category_id=m.category_id GROUP BY c.category_id ORDER BY c.created_at DESC");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-tags me-2 text-primary"></i>Categories</h4>
        <p class="text-muted mb-0">Manage product categories</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i>Add Category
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
        <i class="bi bi-list-ul me-2"></i>All Categories
        <span class="badge bg-primary ms-2"><?= $categories->num_rows ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Materials</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($cat = $categories->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($cat['category_name']) ?></td>
                            <td><?= htmlspecialchars($cat['description'] ?? '-') ?></td>
                            <td><span class="badge bg-info"><?= $cat['material_count'] ?></span></td>
                            <td><?= date('M d, Y', strtotime($cat['created_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary"
                                        onclick="editCategory(<?= $cat['category_id'] ?>, '<?= addslashes($cat['category_name']) ?>', '<?= addslashes($cat['description'] ?? '') ?>')">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete('index.php?delete=<?= $cat['category_id'] ?>', '<?= addslashes($cat['category_name']) ?>')">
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
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="category_name" required placeholder="Enter category name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Optional description"></textarea>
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
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="category_id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="category_name" id="edit_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" name="description" id="edit_desc" rows="3"></textarea>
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
function editCategory(id, name, desc) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_desc').value = desc;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
JS;
require_once '../../includes/footer.php';
?>
