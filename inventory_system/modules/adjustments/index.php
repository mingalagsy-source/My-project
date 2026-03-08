<?php
session_start();
$page_title = 'Stock Adjustments';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $material_id = (int)$_POST['material_id'];
    $quantity_change = (int)$_POST['quantity_change'];
    $reason = sanitize($conn, $_POST['reason']);
    $adjustment_type = $_POST['adjustment_type'] ?? 'add';

    if ($material_id <= 0 || $quantity_change <= 0 || empty($reason)) {
        $message = 'All fields are required.';
        $message_type = 'danger';
    } else {
        $mat = $conn->query("SELECT * FROM materials WHERE material_id=$material_id")->fetch_assoc();
        if (!$mat) {
            $message = 'Material not found.';
            $message_type = 'danger';
        } else {
            $old_stock = $mat['stock'];
            if ($adjustment_type === 'subtract') {
                if ($old_stock < $quantity_change) {
                    $message = "Cannot subtract $quantity_change from current stock of $old_stock.";
                    $message_type = 'danger';
                } else {
                    $new_stock = $old_stock - $quantity_change;
                    $qty_change = -$quantity_change;
                }
            } else {
                $new_stock = $old_stock + $quantity_change;
                $qty_change = $quantity_change;
            }

            if ($message_type !== 'danger') {
                $user_id = $_SESSION['user_id'];
                $conn->query("UPDATE materials SET stock=$new_stock WHERE material_id=$material_id");
                $conn->query("INSERT INTO adjustments (material_id, user_id, quantity_change, reason) VALUES ($material_id, $user_id, $qty_change, '$reason')");
                $adj_id = $conn->insert_id;

                // Log stock movement
                $conn->query("INSERT INTO stock_movements (material_id, reference_type, reference_id, quantity_change, old_stock, new_stock, user_id) VALUES ($material_id, 'Adjustment', $adj_id, $qty_change, $old_stock, $new_stock, $user_id)");

                logAction($conn, $user_id, 'STOCK_ADJUSTMENT', "Adjusted stock for material ID: $material_id. Change: $qty_change. Reason: $reason");
                $message = 'Stock adjusted successfully!';
                $message_type = 'success';
            }
        }
    }
}

$adjustments = $conn->query("SELECT a.*, m.material_name, m.material_code, m.unit, u.fullname FROM adjustments a LEFT JOIN materials m ON a.material_id=m.material_id LEFT JOIN users u ON a.user_id=u.user_id ORDER BY a.created_at DESC");
$materials = $conn->query("SELECT * FROM materials WHERE status='Active' ORDER BY material_name");
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-sliders me-2 text-primary"></i>Stock Adjustments</h4>
        <p class="text-muted mb-0">Manually adjust stock levels</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#adjustModal">
        <i class="bi bi-plus-lg me-1"></i>New Adjustment
    </button>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible alert-auto fade show">
        <i class="bi bi-<?= $message_type === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Current Stock Overview -->
<div class="card content-card mb-3">
    <div class="card-header"><i class="bi bi-boxes me-2"></i>Current Stock Levels</div>
    <div class="card-body">
        <div class="row g-2">
            <?php
            $stock_items = $conn->query("SELECT m.*, c.category_name FROM materials m LEFT JOIN categories c ON m.category_id=c.category_id WHERE m.status='Active' ORDER BY m.stock ASC LIMIT 12");
            while ($item = $stock_items->fetch_assoc()):
                $pct = $item['reorder_level'] > 0 ? min(100, ($item['stock'] / ($item['reorder_level'] * 3)) * 100) : 100;
                $color = $item['stock'] == 0 ? 'danger' : ($item['stock'] <= $item['reorder_level'] ? 'warning' : 'success');
            ?>
                <div class="col-md-3 col-sm-6">
                    <div class="border rounded p-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="fw-semibold text-truncate"><?= htmlspecialchars($item['material_name']) ?></small>
                            <span class="badge bg-<?= $color ?> ms-1"><?= $item['stock'] ?></span>
                        </div>
                        <div class="progress" style="height:4px;">
                            <div class="progress-bar bg-<?= $color ?>" style="width:<?= $pct ?>%"></div>
                        </div>
                        <small class="text-muted">Min: <?= $item['reorder_level'] ?> <?= htmlspecialchars($item['unit']) ?></small>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<div class="card content-card">
    <div class="card-header"><i class="bi bi-clock-history me-2"></i>Adjustment History</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Material</th>
                        <th>Code</th>
                        <th>Change</th>
                        <th>Reason</th>
                        <th>Adjusted By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($adj = $adjustments->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($adj['material_name'] ?? '-') ?></td>
                            <td><code><?= htmlspecialchars($adj['material_code'] ?? '-') ?></code></td>
                            <td>
                                <span class="badge <?= $adj['quantity_change'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $adj['quantity_change'] > 0 ? '+' : '' ?><?= $adj['quantity_change'] ?> <?= htmlspecialchars($adj['unit'] ?? '') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($adj['reason']) ?></td>
                            <td><?= htmlspecialchars($adj['fullname'] ?? '-') ?></td>
                            <td><?= date('M d, Y H:i', strtotime($adj['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Adjustment Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-sliders me-2"></i>Stock Adjustment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Material <span class="text-danger">*</span></label>
                        <select class="form-select" name="material_id" id="adj_material" onchange="showStock()" required>
                            <option value="">-- Select Material --</option>
                            <?php
                            $materials->data_seek(0);
                            while ($m = $materials->fetch_assoc()):
                            ?>
                                <option value="<?= $m['material_id'] ?>" data-stock="<?= $m['stock'] ?>" data-unit="<?= htmlspecialchars($m['unit']) ?>">
                                    <?= htmlspecialchars($m['material_name']) ?> (Stock: <?= $m['stock'] ?> <?= htmlspecialchars($m['unit']) ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <div id="currentStockInfo" class="mt-1 text-muted small" style="display:none;">
                            Current Stock: <strong id="currentStockVal"></strong>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Adjustment Type <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="adjustment_type" value="add" id="typeAdd" checked>
                                <label class="form-check-label text-success fw-semibold" for="typeAdd">
                                    <i class="bi bi-plus-circle me-1"></i>Add Stock
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="adjustment_type" value="subtract" id="typeSubtract">
                                <label class="form-check-label text-danger fw-semibold" for="typeSubtract">
                                    <i class="bi bi-dash-circle me-1"></i>Remove Stock
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Quantity <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="quantity_change" min="1" required placeholder="Enter quantity">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="reason" rows="3" required placeholder="Explain the reason for adjustment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Apply Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra_js = <<<JS
<script>
function showStock() {
    const sel = document.getElementById('adj_material');
    const opt = sel.options[sel.selectedIndex];
    const info = document.getElementById('currentStockInfo');
    const val = document.getElementById('currentStockVal');
    if (opt.value) {
        val.textContent = opt.dataset.stock + ' ' + opt.dataset.unit;
        info.style.display = 'block';
    } else {
        info.style.display = 'none';
    }
}
</script>
JS;
require_once '../../includes/footer.php';
?>
