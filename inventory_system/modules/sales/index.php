<?php
session_start();
$page_title = 'Sales';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Reverse stock
    $items = $conn->query("SELECT * FROM sale_items WHERE sale_id=$id");
    while ($item = $items->fetch_assoc()) {
        $mid = $item['material_id'];
        $qty = $item['quantity'];
        $conn->query("UPDATE materials SET stock = stock + $qty WHERE material_id=$mid");
    }
    $conn->query("DELETE FROM sale_items WHERE sale_id=$id");
    $conn->query("DELETE FROM sales WHERE sale_id=$id");
    logAction($conn, $_SESSION['user_id'], 'DELETE_SALE', "Deleted sale ID: $id");
    $message = 'Sale deleted successfully!';
    $message_type = 'success';
}

$sales = $conn->query("SELECT s.*, c.customer_name, u.fullname as created_by FROM sales s LEFT JOIN customers c ON s.customer_id=c.customer_id LEFT JOIN users u ON s.user_id=u.user_id ORDER BY s.created_at DESC");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-bag-check me-2 text-primary"></i>Sales</h4>
        <p class="text-muted mb-0">Manage sales orders</p>
    </div>
    <a href="create.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Sale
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
        <i class="bi bi-list-ul me-2"></i>All Sales
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>Sale #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total Amount</th>
                        <th>Payment Status</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sale = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><span class="badge bg-light text-dark fw-bold">SO-<?= str_pad($sale['sale_id'], 4, '0', STR_PAD_LEFT) ?></span></td>
                            <td class="fw-semibold"><?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer') ?></td>
                            <td><?= date('M d, Y', strtotime($sale['sale_date'])) ?></td>
                            <td class="fw-semibold text-success">ETB <?= formatCurrency($sale['total_amount']) ?></td>
                            <td>
                                <?php
                                $badge = match($sale['payment_status']) {
                                    'Paid' => 'success',
                                    'Pending' => 'warning',
                                    'Partially Paid' => 'info',
                                    default => 'secondary'
                                };
                                ?>
                                <span class="badge bg-<?= $badge ?>"><?= $sale['payment_status'] ?></span>
                            </td>
                            <td><?= htmlspecialchars($sale['created_by'] ?? '-') ?></td>
                            <td>
                                <a href="view.php?id=<?= $sale['sale_id'] ?>" class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete('index.php?delete=<?= $sale['sale_id'] ?>', 'SO-<?= str_pad($sale['sale_id'], 4, '0', STR_PAD_LEFT) ?>')">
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
