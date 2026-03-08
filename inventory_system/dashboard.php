<?php
session_start();
$page_title = 'Dashboard';
require_once 'includes/header.php';

// Stats
$total_materials = $conn->query("SELECT COUNT(*) as cnt FROM materials WHERE status='Active'")->fetch_assoc()['cnt'];
$total_categories = $conn->query("SELECT COUNT(*) as cnt FROM categories")->fetch_assoc()['cnt'];
$total_suppliers = $conn->query("SELECT COUNT(*) as cnt FROM suppliers")->fetch_assoc()['cnt'];
$total_customers = $conn->query("SELECT COUNT(*) as cnt FROM customers")->fetch_assoc()['cnt'];

$today_sales = $conn->query("SELECT COALESCE(SUM(total_amount),0) as total FROM sales WHERE sale_date = CURDATE()")->fetch_assoc()['total'];
$today_purchases = $conn->query("SELECT COALESCE(SUM(total_amount),0) as total FROM purchases WHERE purchase_date = CURDATE()")->fetch_assoc()['total'];
$month_sales = $conn->query("SELECT COALESCE(SUM(total_amount),0) as total FROM sales WHERE MONTH(sale_date)=MONTH(NOW()) AND YEAR(sale_date)=YEAR(NOW())")->fetch_assoc()['total'];
$month_purchases = $conn->query("SELECT COALESCE(SUM(total_amount),0) as total FROM purchases WHERE MONTH(purchase_date)=MONTH(NOW()) AND YEAR(purchase_date)=YEAR(NOW())")->fetch_assoc()['total'];

// Low stock items
$low_stock = $conn->query("SELECT m.*, c.category_name FROM materials m LEFT JOIN categories c ON m.category_id=c.category_id WHERE m.stock <= m.reorder_level AND m.status='Active' ORDER BY m.stock ASC LIMIT 10");

// Recent sales
$recent_sales = $conn->query("SELECT s.*, c.customer_name FROM sales s LEFT JOIN customers c ON s.customer_id=c.customer_id ORDER BY s.created_at DESC LIMIT 8");

// Monthly sales chart data
$chart_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month_result = $conn->query("SELECT COALESCE(SUM(total_amount),0) as total, DATE_FORMAT(DATE_SUB(NOW(), INTERVAL $i MONTH), '%b %Y') as month_label FROM sales WHERE MONTH(sale_date)=MONTH(DATE_SUB(NOW(), INTERVAL $i MONTH)) AND YEAR(sale_date)=YEAR(DATE_SUB(NOW(), INTERVAL $i MONTH))");
    $row = $month_result->fetch_assoc();
    $chart_data[] = $row;
}
?>

<!-- Page Header -->
<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</h4>
        <p class="text-muted mb-0">Welcome back, <?= htmlspecialchars($_SESSION['fullname']) ?>! Here's what's happening today.</p>
    </div>
    <div class="text-muted small">
        <i class="bi bi-calendar3 me-1"></i><?= date('l, F j, Y') ?>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10">
                    <i class="bi bi-box-seam text-primary"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Products</div>
                    <div class="fs-4 fw-bold"><?= number_format($total_materials) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10">
                    <i class="bi bi-bag-check text-success"></i>
                </div>
                <div>
                    <div class="text-muted small">Today's Sales</div>
                    <div class="fs-4 fw-bold">ETB <?= formatCurrency($today_sales) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning bg-opacity-10">
                    <i class="bi bi-cart-plus text-warning"></i>
                </div>
                <div>
                    <div class="text-muted small">Today's Purchases</div>
                    <div class="fs-4 fw-bold">ETB <?= formatCurrency($today_purchases) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-info bg-opacity-10">
                    <i class="bi bi-people text-info"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Customers</div>
                    <div class="fs-4 fw-bold"><?= number_format($total_customers) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Second Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-start border-primary border-4">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Monthly Sales</div>
                <div class="fs-5 fw-bold text-primary">ETB <?= formatCurrency($month_sales) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-start border-warning border-4">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Monthly Purchases</div>
                <div class="fs-5 fw-bold text-warning">ETB <?= formatCurrency($month_purchases) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-start border-success border-4">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Suppliers</div>
                <div class="fs-5 fw-bold text-success"><?= number_format($total_suppliers) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-start border-info border-4">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Categories</div>
                <div class="fs-5 fw-bold text-info"><?= number_format($total_categories) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Sales Chart -->
    <div class="col-xl-8">
        <div class="card content-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Sales Overview (Last 6 Months)</span>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-xl-4">
        <div class="card content-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock Alert</span>
                <span class="badge bg-warning text-dark"><?= $low_stock->num_rows ?></span>
            </div>
            <div class="card-body p-0">
                <?php if ($low_stock->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($item = $low_stock->fetch_assoc()): ?>
                            <div class="list-group-item d-flex align-items-center justify-content-between py-3">
                                <div>
                                    <div class="fw-semibold small"><?= htmlspecialchars($item['material_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($item['material_code']) ?></div>
                                </div>
                                <div class="text-end">
                                    <span class="badge <?= $item['stock'] == 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                        <?= $item['stock'] ?> <?= htmlspecialchars($item['unit']) ?>
                                    </span>
                                    <div class="text-muted" style="font-size:0.7rem;">Min: <?= $item['reorder_level'] ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-check-circle fs-2 text-success"></i>
                        <p class="mt-2 mb-0">All items are well stocked!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Sales -->
    <div class="col-12">
        <div class="card content-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-2 text-primary"></i>Recent Sales</span>
                <a href="modules/sales/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sale ID</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($sale = $recent_sales->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark">#<?= $sale['sale_id'] ?></span></td>
                                    <td><?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer') ?></td>
                                    <td><?= date('M d, Y', strtotime($sale['sale_date'])) ?></td>
                                    <td class="fw-semibold">ETB <?= formatCurrency($sale['total_amount']) ?></td>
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
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$chart_labels = json_encode(array_column($chart_data, 'month_label'));
$chart_values = json_encode(array_column($chart_data, 'total'));

$extra_js = <<<JS
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: $chart_labels,
        datasets: [{
            label: 'Sales (ETB)',
            data: $chart_values,
            backgroundColor: 'rgba(78, 115, 223, 0.8)',
            borderColor: 'rgba(78, 115, 223, 1)',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'ETB ' + value.toLocaleString();
                    }
                }
            }
        }
    }
});
</script>
JS;

require_once 'includes/footer.php';
?>
