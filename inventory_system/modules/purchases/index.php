<?php
session_start();
$page_title = 'Purchases';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Get purchase items to reverse stock
    $items = $conn->query("SELECT * FROM purchase_items WHERE purchase_id=$id");
    while ($item = $items->fetch_assoc()) {
        $mid = $item['material_id'];
        $qty = $item['quantity'];
        $conn->query("UPDATE materials SET stock = stock - $qty WHERE material_id=$mid AND stock >= $qty");
    }
    $conn->query("DELETE FROM purchase_items WHERE purchase_id=$id");
    $conn->query("DELETE FROM purchases WHERE purchase_id=$id");
    logAction($conn, $_SESSION['user_id'], 'DELETE_PURCHASE', "Deleted purchase ID: $id");
    $message = 'Purchase deleted successfully!';
    $message_type = 'success';
}

$purchases = $conn->query("SELECT p.*, s.supplier_name, u.fullname as created_by FROM purchases p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id LEFT JOIN users u ON p.user_id=u.user_id ORDER BY p.created_at DESC");
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY supplier_name");
$materials = $conn->query("SELECT * FROM materials WHERE status='Active' ORDER BY material_name");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-cart-plus me-2 text-primary"></i>Purchases</h4>
        <p class="text-muted mb-0">Manage purchase orders</p>
    </div>
    <a href="create.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Purchase
    </a>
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
        <i class="bi bi-list-ul me-2"></i>All Purchases
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>PO #</th>
                        <th>Supplier</th>
                        <th>Date</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th>Remarks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pur = $purchases->fetch_assoc()): ?>
                        <tr>
                            <td><span class="badge bg-light text-dark fw-bold">PO-<?= str_pad($pur['purchase_id'], 4, '0', STR_PAD_LEFT) ?></span></td>
                            <td class="fw-semibold"><?= htmlspecialchars($pur['supplier_name'] ?? '-') ?></td>
                            <td><?= date('M d, Y', strtotime($pur['purchase_date'])) ?></td>
                            <td class="fw-semibold">ETB <?= formatCurrency($pur['total_amount']) ?></td>
                            <td>
                                <?php
                                $badge = match($pur['status']) {
                                    'Completed' => 'success',
                                    'Pending' => 'warning',
                                    'Cancelled' => 'danger',
                                    default => 'secondary'
                                };
                                ?>
                                <span class="badge bg-<?= $badge ?>"><?= $pur['status'] ?></span>
                            </td>
                            <td><?= htmlspecialchars($pur['created_by'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($pur['remarks'] ?? '-') ?></td>
                            <td>
                                <a href="view.php?id=<?= $pur['purchase_id'] ?>" class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete('index.php?delete=<?= $pur['purchase_id'] ?>', 'PO-<?= str_pad($pur['purchase_id'], 4, '0', STR_PAD_LEFT) ?>')">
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

<?php require_once '../../includes/footer.php'; ?>
