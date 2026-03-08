<?php
session_start();
$page_title = 'New Purchase';
require_once '../../includes/header.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = (int)$_POST['supplier_id'];
    $purchase_date = sanitize($conn, $_POST['purchase_date']);
    $status = sanitize($conn, $_POST['status']);
    $remarks = sanitize($conn, $_POST['remarks']);
    $material_ids = $_POST['material_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $unit_prices = $_POST['unit_price'] ?? [];

    if ($supplier_id <= 0) {
        $message = 'Please select a supplier.';
        $message_type = 'danger';
    } elseif (empty($material_ids)) {
        $message = 'Please add at least one item.';
        $message_type = 'danger';
    } else {
        $total_amount = 0;
        $items = [];
        for ($i = 0; $i < count($material_ids); $i++) {
            $mid = (int)$material_ids[$i];
            $qty = (int)$quantities[$i];
            $price = (float)$unit_prices[$i];
            if ($mid > 0 && $qty > 0 && $price >= 0) {
                $subtotal = $qty * $price;
                $total_amount += $subtotal;
                $items[] = ['material_id' => $mid, 'quantity' => $qty, 'unit_price' => $price, 'subtotal' => $subtotal];
            }
        }

        if (empty($items)) {
            $message = 'Please add valid items.';
            $message_type = 'danger';
        } else {
            $user_id = $_SESSION['user_id'];
            $conn->query("INSERT INTO purchases (supplier_id, user_id, purchase_date, total_amount, status, remarks) VALUES ($supplier_id, $user_id, '$purchase_date', $total_amount, '$status', '$remarks')");
            $purchase_id = $conn->insert_id;

            foreach ($items as $item) {
                $mid = $item['material_id'];
                $qty = $item['quantity'];
                $price = $item['unit_price'];
                $sub = $item['subtotal'];
                $conn->query("INSERT INTO purchase_items (purchase_id, material_id, quantity, unit_price, subtotal) VALUES ($purchase_id, $mid, $qty, $price, $sub)");

                // Update stock
                $old_stock_res = $conn->query("SELECT stock FROM materials WHERE material_id=$mid");
                $old_stock = $old_stock_res->fetch_assoc()['stock'];
                $new_stock = $old_stock + $qty;
                $conn->query("UPDATE materials SET stock=$new_stock WHERE material_id=$mid");

                // Log stock movement
                $conn->query("INSERT INTO stock_movements (material_id, reference_type, reference_id, quantity_change, old_stock, new_stock, user_id) VALUES ($mid, 'Purchase', $purchase_id, $qty, $old_stock, $new_stock, $user_id)");
            }

            logAction($conn, $user_id, 'CREATE_PURCHASE', "Created purchase PO-" . str_pad($purchase_id, 4, '0', STR_PAD_LEFT) . " Total: ETB $total_amount");
            redirect("view.php?id=$purchase_id&success=1");
        }
    }
}

$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY supplier_name");
$materials = $conn->query("SELECT m.*, c.category_name FROM materials m LEFT JOIN categories c ON m.category_id=c.category_id WHERE m.status='Active' ORDER BY m.material_name");
$materials_arr = [];
while ($m = $materials->fetch_assoc()) {
    $materials_arr[] = $m;
}
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h4 class="mb-1 fw-bold"><i class="bi bi-cart-plus me-2 text-primary"></i>New Purchase Order</h4>
        <p class="text-muted mb-0">Create a new purchase order</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" id="purchaseForm">
    <div class="row g-3">
        <div class="col-md-8">
            <!-- Purchase Items -->
            <div class="card content-card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-list-check me-2"></i>Purchase Items</span>
                    <button type="button" class="btn btn-sm btn-success" onclick="addRow()">
                        <i class="bi bi-plus-lg me-1"></i>Add Item
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0" id="itemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Material</th>
                                    <th width="100">Qty</th>
                                    <th width="150">Unit Price (ETB)</th>
                                    <th width="150">Subtotal</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                <tr id="row_0">
                                    <td>
                                        <select class="form-select form-select-sm" name="material_id[]" onchange="updatePrice(0)" required>
                                            <option value="">-- Select Material --</option>
                                            <?php foreach ($materials_arr as $m): ?>
                                                <option value="<?= $m['material_id'] ?>"
                                                        data-price="<?= $m['cost_price'] ?>"
                                                        data-unit="<?= htmlspecialchars($m['unit']) ?>">
                                                    <?= htmlspecialchars($m['material_name']) ?> (<?= htmlspecialchars($m['unit']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="number" class="form-control form-control-sm" name="quantity[]" min="1" value="1" onchange="calcSubtotal(0)" required></td>
                                    <td><input type="number" class="form-control form-control-sm" name="unit_price[]" step="0.01" min="0" value="0" onchange="calcSubtotal(0)" required></td>
                                    <td><input type="text" class="form-control form-control-sm subtotal" id="sub_0" readonly value="0.00"></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(0)"><i class="bi bi-trash"></i></button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <td colspan="3" class="text-end fw-bold">Total Amount:</td>
                                    <td><input type="text" class="form-control form-control-sm fw-bold" id="totalAmount" readonly value="0.00"></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Purchase Details -->
            <div class="card content-card">
                <div class="card-header"><i class="bi bi-info-circle me-2"></i>Purchase Details</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Supplier <span class="text-danger">*</span></label>
                        <select class="form-select" name="supplier_id" required>
                            <option value="">-- Select Supplier --</option>
                            <?php while ($sup = $suppliers->fetch_assoc()): ?>
                                <option value="<?= $sup['supplier_id'] ?>"><?= htmlspecialchars($sup['supplier_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="purchase_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select class="form-select" name="status">
                            <option value="Completed">Completed</option>
                            <option value="Pending">Pending</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Remarks</label>
                        <textarea class="form-control" name="remarks" rows="3" placeholder="Optional notes..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>Save Purchase Order
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$materials_json = json_encode($materials_arr);
$extra_js = <<<JS
<script>
const materials = $materials_json;
let rowCount = 1;

function getMaterialOptions(selectedId = '') {
    let opts = '<option value="">-- Select Material --</option>';
    materials.forEach(m => {
        const sel = m.material_id == selectedId ? 'selected' : '';
        opts += `<option value="\${m.material_id}" data-price="\${m.cost_price}" data-unit="\${m.unit}" \${sel}>\${m.material_name} (\${m.unit})</option>`;
    });
    return opts;
}

function addRow() {
    const idx = rowCount++;
    const row = `<tr id="row_\${idx}">
        <td><select class="form-select form-select-sm" name="material_id[]" onchange="updatePrice(\${idx})" required>\${getMaterialOptions()}</select></td>
        <td><input type="number" class="form-control form-control-sm" name="quantity[]" min="1" value="1" onchange="calcSubtotal(\${idx})" required></td>
        <td><input type="number" class="form-control form-control-sm" name="unit_price[]" step="0.01" min="0" value="0" onchange="calcSubtotal(\${idx})" required></td>
        <td><input type="text" class="form-control form-control-sm subtotal" id="sub_\${idx}" readonly value="0.00"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(\${idx})"><i class="bi bi-trash"></i></button></td>
    </tr>`;
    document.getElementById('itemsBody').insertAdjacentHTML('beforeend', row);
}

function removeRow(idx) {
    const row = document.getElementById('row_' + idx);
    if (row && document.getElementById('itemsBody').children.length > 1) {
        row.remove();
        calcTotal();
    }
}

function updatePrice(idx) {
    const row = document.getElementById('row_' + idx);
    const select = row.querySelector('select[name="material_id[]"]');
    const opt = select.options[select.selectedIndex];
    const priceInput = row.querySelector('input[name="unit_price[]"]');
    priceInput.value = opt.dataset.price || 0;
    calcSubtotal(idx);
}

function calcSubtotal(idx) {
    const row = document.getElementById('row_' + idx);
    const qty = parseFloat(row.querySelector('input[name="quantity[]"]').value) || 0;
    const price = parseFloat(row.querySelector('input[name="unit_price[]"]').value) || 0;
    const sub = qty * price;
    document.getElementById('sub_' + idx).value = sub.toFixed(2);
    calcTotal();
}

function calcTotal() {
    let total = 0;
    document.querySelectorAll('.subtotal').forEach(el => {
        total += parseFloat(el.value) || 0;
    });
    document.getElementById('totalAmount').value = total.toFixed(2);
}
</script>
JS;
require_once '../../includes/footer.php';
?>
