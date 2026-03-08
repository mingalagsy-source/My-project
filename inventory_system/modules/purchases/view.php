<?php
session_start();
$page_title = 'View Purchase';
require_once '../../includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

$purchase = $conn->query("SELECT p.*, s.supplier_name, s.phone as sup_phone, s.email as sup_email, s.address as sup_address, u.fullname as created_by FROM purchases p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id LEFT JOIN users u ON p.user_id=u.user_id WHERE p.purchase_id=$id")->fetch_assoc();
if (!$purchase) redirect('index.php');

$items = $conn->query("SELECT pi.*, m.material_name, m.material_code, m.unit FROM purchase_items pi LEFT JOIN materials m ON pi.material_id=m.material_id WHERE pi.purchase_id=$id");

$success = isset($_GET['success']);
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-file-earmark-text me-2 text-primary"></i>
            Purchase Order: PO-<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?>
        </h4>
        <p class="text-muted mb-0">Purchase order details</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary">
            <i class="bi bi-printer me-1"></i>Print
        </button>
        <a href="index.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-auto alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>Purchase order created successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card content-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-list-check me-2"></i>Purchase Items</span>
                <span class="badge bg-<?= $purchase['status'] === 'Completed' ? 'success' : ($purchase['status'] === 'Pending' ? 'warning' : 'danger') ?>">
                    <?= $purchase['status'] ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Code</th>
                                <th>Material</th>
                                <th>Unit</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; while ($item = $items->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><code><?= htmlspecialchars($item['material_code'] ?? '-') ?></code></td>
                                    <td><?= htmlspecialchars($item['material_name'] ?? 'Unknown') ?></td>
                                    <td><?= htmlspecialchars($item['unit'] ?? '-') ?></td>
                                    <td><?= number_format($item['quantity']) ?></td>
                                    <td>ETB <?= formatCurrency($item['unit_price']) ?></td>
                                    <td class="fw-semibold">ETB <?= formatCurrency($item['subtotal']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="6" class="text-end fw-bold">Total Amount:</td>
                                <td class="fw-bold text-primary fs-6">ETB <?= formatCurrency($purchase['total_amount']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card content-card mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Order Info</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">PO Number:</td>
                        <td class="fw-semibold">PO-<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Date:</td>
                        <td><?= date('M d, Y', strtotime($purchase['purchase_date'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Status:</td>
                        <td><span class="badge bg-<?= $purchase['status'] === 'Completed' ? 'success' : 'warning' ?>"><?= $purchase['status'] ?></span></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Created By:</td>
                        <td><?= htmlspecialchars($purchase['created_by'] ?? '-') ?></td>
                    </tr>
                    <?php if ($purchase['remarks']): ?>
                    <tr>
                        <td class="text-muted">Remarks:</td>
                        <td><?= htmlspecialchars($purchase['remarks']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="card content-card">
            <div class="card-header"><i class="bi bi-truck me-2"></i>Supplier Info</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">Name:</td>
                        <td class="fw-semibold"><?= htmlspecialchars($purchase['supplier_name'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Phone:</td>
                        <td><?= htmlspecialchars($purchase['sup_phone'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Email:</td>
                        <td><?= htmlspecialchars($purchase['sup_email'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Address:</td>
                        <td><?= htmlspecialchars($purchase['sup_address'] ?? '-') ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
