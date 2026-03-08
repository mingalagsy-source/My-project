<?php
session_start();
$page_title = 'Reports';
require_once '../../includes/header.php';

// Date filters
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
$report_type = $_GET['report_type'] ?? 'sales';

$from = sanitize($conn, $from_date);
$to = sanitize($conn, $to_date);
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Reports</h4>
        <p class="text-muted mb-0">Business analytics and reports</p>
    </div>
</div>

<!-- Filter Form -->
<div class="card content-card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Report Type</label>
                <select class="form-select" name="report_type">
                    <option value="sales" <?= $report_type === 'sales' ? 'selected' : '' ?>>Sales Report</option>
                    <option value="purchases" <?= $report_type === 'purchases' ? 'selected' : '' ?>>Purchases Report</option>
                    <option value="stock" <?= $report_type === 'stock' ? 'selected' : '' ?>>Stock Report</option>
                    <option value="movements" <?= $report_type === 'movements' ? 'selected' : '' ?>>Stock Movements</option>
                    <option value="profit" <?= $report_type === 'profit' ? 'selected' : '' ?>>Profit Analysis</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">From Date</label>
                <input type="date" class="form-control" name="from_date" value="<?= $from_date ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">To Date</label>
                <input type="date" class="form-control" name="to_date" value="<?= $to_date ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i>Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($report_type === 'sales'): ?>
    <?php
    $total_res = $conn->query("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as total FROM sales WHERE sale_date BETWEEN '$from' AND '$to'");
    $totals = $total_res->fetch_assoc();
    $data = $conn->query("SELECT s.*, c.customer_name, u.fullname FROM sales s LEFT JOIN customers c ON s.customer_id=c.customer_id LEFT JOIN users u ON s.user_id=u.user_id WHERE s.sale_date BETWEEN '$from' AND '$to' ORDER BY s.sale_date DESC");
    ?>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card stat-card border-start border-success border-4">
                <div class="card-body">
                    <div class="text-muted small">Total Sales</div>
                    <div class="fs-4 fw-bold text-success"><?= number_format($totals['cnt']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card border-start border-primary border-4">
                <div class="card-body">
                    <div class="text-muted small">Total Revenue</div>
                    <div class="fs-4 fw-bold text-primary">ETB <?= formatCurrency($totals['total']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card border-start border-info border-4">
                <div class="card-body">
                    <div class="text-muted small">Average Sale</div>
                    <div class="fs-4 fw-bold text-info">ETB <?= $totals['cnt'] > 0 ? formatCurrency($totals['total'] / $totals['cnt']) : '0.00' ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="card content-card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span><i class="bi bi-bag-check me-2"></i>Sales Report: <?= date('M d, Y', strtotime($from)) ?> - <?= date('M d, Y', strtotime($to)) ?></span>
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print</button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover data-table">
                    <thead>
                        <tr><th>SO #</th><th>Customer</th><th>Date</th><th>Amount</th><th>Status</th><th>By</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $data->fetch_assoc()): ?>
                            <tr>
                                <td>SO-<?= str_pad($row['sale_id'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td><?= htmlspecialchars($row['customer_name'] ?? 'Walk-in') ?></td>
                                <td><?= date('M d, Y', strtotime($row['sale_date'])) ?></td>
                                <td class="fw-semibold">ETB <?= formatCurrency($row['total_amount']) ?></td>
                                <td><span class="badge bg-<?= $row['payment_status'] === 'Paid' ? 'success' : 'warning' ?>"><?= $row['payment_status'] ?></span></td>
                                <td><?= htmlspecialchars($row['fullname'] ?? '-') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'purchases'): ?>
    <?php
    $total_res = $conn->query("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as total FROM purchases WHERE purchase_date BETWEEN '$from' AND '$to'");
    $totals = $total_res->fetch_assoc();
    $data = $conn->query("SELECT p.*, s.supplier_name, u.fullname FROM purchases p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id LEFT JOIN users u ON p.user_id=u.user_id WHERE p.purchase_date BETWEEN '$from' AND '$to' ORDER BY p.purchase_date DESC");
    ?>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card stat-card border-start border-warning border-4">
                <div class="card-body">
                    <div class="text-muted small">Total Purchases</div>
                    <div class="fs-4 fw-bold text-warning"><?= number_format($totals['cnt']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card border-start border-danger border-4">
                <div class="card-body">
                    <div class="text-muted small">Total Spent</div>
                    <div class="fs-4 fw-bold text-danger">ETB <?= formatCurrency($totals['total']) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="card content-card">
        <div class="card-header"><i class="bi bi-cart-plus me-2"></i>Purchases Report</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover data-table">
                    <thead>
                        <tr><th>PO #</th><th>Supplier</th><th>Date</th><th>Amount</th><th>Status</th><th>By</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $data->fetch_assoc()): ?>
                            <tr>
                                <td>PO-<?= str_pad($row['purchase_id'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td><?= htmlspecialchars($row['supplier_name'] ?? '-') ?></td>
                                <td><?= date('M d, Y', strtotime($row['purchase_date'])) ?></td>
                                <td class="fw-semibold">ETB <?= formatCurrency($row['total_amount']) ?></td>
                                <td><span class="badge bg-<?= $row['status'] === 'Completed' ? 'success' : 'warning' ?>"><?= $row['status'] ?></span></td>
                                <td><?= htmlspecialchars($row['fullname'] ?? '-') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'stock'): ?>
    <?php
    $data = $conn->query("SELECT m.*, c.category_name FROM materials m LEFT JOIN categories c ON m.category_id=c.category_id ORDER BY m.stock ASC");
    ?>
    <div class="card content-card">
        <div class="card-header"><i class="bi bi-boxes me-2"></i>Current Stock Report</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover data-table">
                    <thead>
                        <tr><th>Code</th><th>Name</th><th>Category</th><th>Unit</th><th>Stock</th><th>Reorder Level</th><th>Cost Price</th><th>Selling Price</th><th>Stock Value</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $data->fetch_assoc()): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($row['material_code']) ?></code></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row['material_name']) ?></td>
                                <td><?= htmlspecialchars($row['category_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['unit']) ?></td>
                                <td><span class="badge <?= $row['stock'] == 0 ? 'bg-danger' : ($row['stock'] <= $row['reorder_level'] ? 'bg-warning text-dark' : 'bg-success') ?>"><?= $row['stock'] ?></span></td>
                                <td><?= $row['reorder_level'] ?></td>
                                <td>ETB <?= formatCurrency($row['cost_price']) ?></td>
                                <td>ETB <?= formatCurrency($row['selling_price']) ?></td>
                                <td class="fw-semibold">ETB <?= formatCurrency($row['stock'] * $row['cost_price']) ?></td>
                                <td><span class="badge <?= $row['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= $row['status'] ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'movements'): ?>
    <?php
    $data = $conn->query("SELECT sm.*, m.material_name, m.material_code, m.unit, u.fullname FROM stock_movements sm LEFT JOIN materials m ON sm.material_id=m.material_id LEFT JOIN users u ON sm.user_id=u.user_id WHERE DATE(sm.created_at) BETWEEN '$from' AND '$to' ORDER BY sm.created_at DESC");
    ?>
    <div class="card content-card">
        <div class="card-header"><i class="bi bi-arrow-left-right me-2"></i>Stock Movements</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover data-table">
                    <thead>
                        <tr><th>Date</th><th>Material</th><th>Type</th><th>Ref #</th><th>Change</th><th>Old Stock</th><th>New Stock</th><th>By</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $data->fetch_assoc()): ?>
                            <tr>
                                <td><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                <td><?= htmlspecialchars($row['material_name'] ?? '-') ?></td>
                                <td><span class="badge bg-<?= $row['reference_type'] === 'Purchase' ? 'primary' : ($row['reference_type'] === 'Sale' ? 'success' : 'warning') ?>"><?= $row['reference_type'] ?></span></td>
                                <td>#<?= $row['reference_id'] ?></td>
                                <td><span class="badge <?= $row['quantity_change'] > 0 ? 'bg-success' : 'bg-danger' ?>"><?= $row['quantity_change'] > 0 ? '+' : '' ?><?= $row['quantity_change'] ?></span></td>
                                <td><?= $row['old_stock'] ?></td>
                                <td><?= $row['new_stock'] ?></td>
                                <td><?= htmlspecialchars($row['fullname'] ?? '-') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'profit'): ?>
    <?php
    $sales_total = $conn->query("SELECT COALESCE(SUM(si.subtotal),0) as revenue, COALESCE(SUM(si.quantity * m.cost_price),0) as cost FROM sale_items si LEFT JOIN materials m ON si.material_id=m.material_id LEFT JOIN sales s ON si.sale_id=s.sale_id WHERE s.sale_date BETWEEN '$from' AND '$to'")->fetch_assoc();
    $revenue = $sales_total['revenue'];
    $cost = $sales_total['cost'];
    $profit = $revenue - $cost;
    $margin = $revenue > 0 ? ($profit / $revenue) * 100 : 0;

    $top_products = $conn->query("SELECT m.material_name, m.material_code, SUM(si.quantity) as qty_sold, SUM(si.subtotal) as revenue, SUM(si.quantity * m.cost_price) as cost FROM sale_items si LEFT JOIN materials m ON si.material_id=m.material_id LEFT JOIN sales s ON si.sale_id=s.sale_id WHERE s.sale_date BETWEEN '$from' AND '$to' GROUP BY si.material_id ORDER BY revenue DESC LIMIT 10");
    ?>
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card stat-card border-start border-success border-4">
                <div class="card-body">
                    <div class="text-muted small">Total Revenue</div>
                    <div class="fs-5 fw-bold text-success">ETB <?= formatCurrency($revenue) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-start border-danger border-4">
                <div class="card-body">
                    <div class="text-muted small">Total Cost</div>
                    <div class="fs-5 fw-bold text-danger">ETB <?= formatCurrency($cost) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-start border-primary border-4">
                <div class="card-body">
                    <div class="text-muted small">Gross Profit</div>
                    <div class="fs-5 fw-bold text-primary">ETB <?= formatCurrency($profit) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-start border-info border-4">
                <div class="card-body">
                    <div class="text-muted small">Profit Margin</div>
                    <div class="fs-5 fw-bold text-info"><?= number_format($margin, 1) ?>%</div>
                </div>
            </div>
        </div>
    </div>
    <div class="card content-card">
        <div class="card-header"><i class="bi bi-trophy me-2"></i>Top Products by Revenue</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover data-table">
                    <thead>
                        <tr><th>Code</th><th>Product</th><th>Qty Sold</th><th>Revenue</th><th>Cost</th><th>Profit</th><th>Margin</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $top_products->fetch_assoc()):
                            $p = $row['revenue'] - $row['cost'];
                            $m = $row['revenue'] > 0 ? ($p / $row['revenue']) * 100 : 0;
                        ?>
                            <tr>
                                <td><code><?= htmlspecialchars($row['material_code'] ?? '-') ?></code></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row['material_name'] ?? '-') ?></td>
                                <td><?= number_format($row['qty_sold']) ?></td>
                                <td>ETB <?= formatCurrency($row['revenue']) ?></td>
                                <td>ETB <?= formatCurrency($row['cost']) ?></td>
                                <td class="fw-semibold text-<?= $p >= 0 ? 'success' : 'danger' ?>">ETB <?= formatCurrency($p) ?></td>
                                <td><?= number_format($m, 1) ?>%</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
