<?php
session_start();
$page_title = 'View Sale';
require_once '../../includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

$sale = $conn->query("SELECT s.*, c.customer_name, c.phone as cust_phone, c.email as cust_email, c.address as cust_address, u.fullname as created_by FROM sales s LEFT JOIN customers c ON s.customer_id=c.customer_id LEFT JOIN users u ON s.user_id=u.user_id WHERE s.sale_id=$id")->fetch_assoc();
if (!$sale) redirect('index.php');

$items = $conn->query("SELECT si.*, m.material_name, m.material_code, m.unit FROM sale_items si LEFT JOIN materials m ON si.material_id=m.material_id WHERE si.sale_id=$id");

$success = isset($_GET['success']);
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-receipt me-2 text-primary"></i>
            Sale Order: SO-<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?>
        </h4>
        <p class="text-muted mb-0">Sale order details</p>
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
        <i class="bi bi-check-circle me-2"></i>Sale order created successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card content-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-list-check me-2"></i>Sale Items</span>
                <?php
                $badge = match($sale['payment_status']) {
                    'Paid' => 'success',
                    'Pending' => 'warning',
                    'Partially Paid' => 'info',
                    default => 'secondary'
                };
                ?>
                <span class="badge bg-<?= $badge ?>"><?= $sale['payment_status'] ?></span>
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
                                <td class="fw-bold text-success fs-6">ETB <?= formatCurrency($sale['total_amount']) ?></td>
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
                        <td class="text-muted">SO Number:</td>
                        <td class="fw-semibold">SO-<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Date:</td>
                        <td><?= date('M d, Y', strtotime($sale['sale_date'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Payment:</td>
                        <td><span class="badge bg-<?= $badge ?>"><?= $sale['payment_status'] ?></span></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Created By:</td>
                        <td><?= htmlspecialchars($sale['created_by'] ?? '-') ?></td>
                    </tr>
                    <?php if ($sale['remarks']): ?>
                    <tr>
                        <td class="text-muted">Remarks:</td>
                        <td><?= htmlspecialchars($sale['remarks']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="card content-card">
            <div class="card-header"><i class="bi bi-person me-2"></i>Customer Info</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">Name:</td>
                        <td class="fw-semibold"><?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Phone:</td>
                        <td><?= htmlspecialchars($sale['cust_phone'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Email:</td>
                        <td><?= htmlspecialchars($sale['cust_email'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Address:</td>
                        <td><?= htmlspecialchars($sale['cust_address'] ?? '-') ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
