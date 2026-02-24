<?php
session_start();
require_once('../includes/db_config.php');

// Check pharmacy admin access
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT pa.*, p.* FROM pharmacy_admins pa JOIN pharmacies p ON pa.pharmacy_id = p.id WHERE pa.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pharmacy_admin = $stmt->get_result()->fetch_assoc();

if (!$pharmacy_admin) {
    die("Access Denied");
}

$pharmacy_id = $pharmacy_admin['pharmacy_id'];
$success = '';
$error = '';

// Add Medicine to Master List
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_medicine'])) {
    $name = trim($_POST['name']);
    $generic_name = trim($_POST['generic_name']);
    $manufacturer = trim($_POST['manufacturer']);
    $category = trim($_POST['category']);
    $strength = trim($_POST['strength']);
    $unit_type = $_POST['unit_type'];
    $description = trim($_POST['description']);
    
    $stmt = $conn->prepare("INSERT INTO medicines (name, generic_name, manufacturer, category, strength, unit_type, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $name, $generic_name, $manufacturer, $category, $strength, $unit_type, $description);
    
    if ($stmt->execute()) {
        $success = "Medicine added to master list successfully!";
    } else {
        $error = "Failed to add medicine: " . $stmt->error;
    }
    $stmt->close();
}

// Add Stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_stock'])) {
    $medicine_id = (int)$_POST['medicine_id'];
    $quantity = (int)$_POST['quantity'];
    $price_per_piece = (float)$_POST['price_per_piece'];
    $reorder_level = (int)$_POST['reorder_level'];
    $batch_number = trim($_POST['batch_number']);
    $expiry_date = $_POST['expiry_date'];
    
    // Check if stock exists for this medicine and batch
    $check = $conn->prepare("SELECT id, quantity FROM pharmacy_stock WHERE pharmacy_id = ? AND medicine_id = ? AND batch_number = ?");
    $check->bind_param("iis", $pharmacy_id, $medicine_id, $batch_number);
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();
    
    if ($existing) {
        // Update existing stock
        $new_quantity = $existing['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE pharmacy_stock SET quantity = ?, price_per_piece = ?, reorder_level = ?, expiry_date = ? WHERE id = ?");
        $stmt->bind_param("idisi", $new_quantity, $price_per_piece, $reorder_level, $expiry_date, $existing['id']);
    } else {
        // Insert new stock
        $stmt = $conn->prepare("INSERT INTO pharmacy_stock (pharmacy_id, medicine_id, quantity, price_per_piece, reorder_level, batch_number, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiidiis", $pharmacy_id, $medicine_id, $quantity, $price_per_piece, $reorder_level, $batch_number, $expiry_date);
    }
    
    if ($stmt->execute()) {
        $success = "Stock added successfully!";
    } else {
        $error = "Failed to add stock: " . $stmt->error;
    }
    $stmt->close();
}

// Update Stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $stock_id = (int)$_POST['stock_id'];
    $quantity = (int)$_POST['quantity'];
    $price_per_piece = (float)$_POST['price_per_piece'];
    $reorder_level = (int)$_POST['reorder_level'];
    
    $stmt = $conn->prepare("UPDATE pharmacy_stock SET quantity = ?, price_per_piece = ?, reorder_level = ? WHERE id = ? AND pharmacy_id = ?");
    $stmt->bind_param("idiii", $quantity, $price_per_piece, $reorder_level, $stock_id, $pharmacy_id);
    
    if ($stmt->execute()) {
        $success = "Stock updated successfully!";
    } else {
        $error = "Failed to update stock: " . $stmt->error;
    }
    $stmt->close();
}

// Delete Stock
if (isset($_GET['delete_stock'])) {
    $stock_id = (int)$_GET['delete_stock'];
    $del_stmt = $conn->prepare("DELETE FROM pharmacy_stock WHERE id = ? AND pharmacy_id = ?");
    $del_stmt->bind_param("ii", $stock_id, $pharmacy_id);
    $del_stmt->execute();
    $del_stmt->close();
    $success = "Stock deleted successfully!";
}

// Fetch all medicines
$all_medicines = $conn->query("SELECT id, name, generic_name, manufacturer, category, strength, unit_type FROM medicines ORDER BY name");

// Fetch pharmacy stock with medicine details
$stock_stmt = $conn->prepare("
    SELECT ps.id, ps.quantity, ps.price_per_piece, ps.reorder_level, ps.batch_number, ps.expiry_date,
           m.name, m.generic_name, m.category, m.strength, m.unit_type,
           CASE 
               WHEN ps.quantity <= 0 THEN 'Out of Stock'
               WHEN ps.quantity <= ps.reorder_level THEN 'Low Stock'
               WHEN ps.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 MONTH) THEN 'Expiring Soon'
               WHEN ps.expiry_date <= CURDATE() THEN 'Expired'
               ELSE 'Available'
           END AS stock_status
    FROM pharmacy_stock ps
    JOIN medicines m ON ps.medicine_id = m.id
    WHERE ps.pharmacy_id = ?
    ORDER BY stock_status DESC, m.name
");
$stock_stmt->bind_param("i", $pharmacy_id);
$stock_stmt->execute();
$stock = $stock_stmt->get_result();

include_once('includes/header.php');
?>


    <!-- Page Header -->
    <div class="page-header">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:15px;">
            <div>
                <h1>💊 Medicines & Stock Management</h1>
                <p><?= htmlspecialchars($pharmacy_admin['name']) ?> - Inventory Control</p>
            </div>
            <div style="display: flex; gap: 12px;">
                <button class="btn btn-secondary" onclick="openAddMedicineModal()">
                    ➕ Add Medicine
                </button>
                <button class="btn btn-primary" onclick="openAddStockModal()">
                    📦 Add Stock
                </button>
            </div>
        </div>
    </div>

    <?php if($success): ?>
        <div class="success-msg">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Stock Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3>📦 Current Inventory</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>Medicine Name</th>
                            <th>Category</th>
                            <th>Batch</th>
                            <th>Quantity</th>
                            <th>Price/Piece</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($stock && $stock->num_rows > 0): ?>
                            <?php while($s = $stock->fetch_assoc()): 
                                $status_class = '';
                                if ($s['stock_status'] === 'Out of Stock') $status_class = 'status-out';
                                elseif ($s['stock_status'] === 'Low Stock') $status_class = 'status-low';
                                elseif ($s['stock_status'] === 'Expired') $status_class = 'status-expired';
                                elseif ($s['stock_status'] === 'Expiring Soon') $status_class = 'status-warning';
                                else $status_class = 'status-active';
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($s['name']) ?></strong><br>
                                    <small style="color: #636e72;"><?= htmlspecialchars($s['generic_name']) ?> - <?= htmlspecialchars($s['strength']) ?></small>
                                </td>
                                <td><span class="badge badge-info"><?= htmlspecialchars($s['category']) ?></span></td>
                                <td><code style="background: #f1f2f6; padding: 4px 8px; border-radius: 4px; font-size: 12px; color: #2d3436;"><?= htmlspecialchars($s['batch_number']) ?></code></td>
                                <td>
                                    <strong><?= $s['quantity'] ?></strong> <?= $s['unit_type'] ?><br>
                                    <small style="color: #636e72;">Reorder: <?= $s['reorder_level'] ?></small>
                                </td>
                                <td><strong style="color: #27ae60;">৳<?= number_format($s['price_per_piece'], 2) ?></strong></td>
                                <td><?= date('d M Y', strtotime($s['expiry_date'])) ?></td>
                                <td><span class="status-badge <?= $status_class ?>"><?= $s['stock_status'] ?></span></td>
                                <td>
                                    <button class="btn-action btn-edit" onclick='editStock(<?= json_encode($s) ?>)'>✏️ Edit</button>
                                    <a href="?delete_stock=<?= $s['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Delete this stock?')">🗑️ Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 50px; color: #b2bec3;">
                                    📦 No stock available. Add medicines to your inventory!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


<!-- Add Medicine Modal -->
<div id="addMedicineModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>💊 Add New Medicine</h3>
            <span class="close-btn" onclick="closeAddMedicineModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="add_medicine" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Medicine Name *</label>
                        <input type="text" name="name" required placeholder="e.g., Napa">
                    </div>
                    <div class="form-group">
                        <label>Generic Name *</label>
                        <input type="text" name="generic_name" required placeholder="e.g., Paracetamol">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Manufacturer</label>
                        <input type="text" name="manufacturer" placeholder="e.g., Beximco">
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="Tablet">💊 Tablet</option>
                            <option value="Capsule">💊 Capsule</option>
                            <option value="Syrup">🧪 Syrup</option>
                            <option value="Injection">💉 Injection</option>
                            <option value="Cream">🧴 Cream</option>
                            <option value="Drops">👁️ Drops</option>
                            <option value="Other">📦 Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Strength</label>
                        <input type="text" name="strength" placeholder="e.g., 500mg">
                    </div>
                    <div class="form-group">
                        <label>Unit Type *</label>
                        <select name="unit_type" required>
                            <option value="Piece">📄 Piece</option>
                            <option value="Strip">📋 Strip</option>
                            <option value="Box">📦 Box</option>
                            <option value="Bottle">🧴 Bottle</option>
                            <option value="Vial">💉 Vial</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Medicine description..."></textarea>
                </div>

                <div class="modal-actions">
                    <button type="button" onclick="closeAddMedicineModal()" class="btn btn-cancel">Cancel</button>
                    <button type="submit" class="btn btn-primary">➕ Add Medicine</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Stock Modal -->
<div id="addStockModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>📦 Add Stock</h3>
            <span class="close-btn" onclick="closeAddStockModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="add_stock" value="1">
                
                <div class="form-group">
                    <label>Select Medicine *</label>
                    <select name="medicine_id" required>
                        <option value="">-- Select Medicine --</option>
                        <?php if($all_medicines): $all_medicines->data_seek(0); while($m = $all_medicines->fetch_assoc()): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['generic_name']) ?>)</option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity *</label>
                        <input type="number" name="quantity" required min="1" placeholder="Quantity">
                    </div>
                    <div class="form-group">
                        <label>Price per Piece *</label>
                        <input type="number" name="price_per_piece" required min="0" step="0.01" placeholder="৳ Price">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Batch Number *</label>
                        <input type="text" name="batch_number" required placeholder="Batch Number">
                    </div>
                    <div class="form-group">
                        <label>Reorder Level</label>
                        <input type="number" name="reorder_level" value="10" min="0" placeholder="10">
                    </div>
                </div>

                <div class="form-group">
                    <label>Expiry Date *</label>
                    <input type="date" name="expiry_date" required>
                </div>

                <div class="modal-actions">
                    <button type="button" onclick="closeAddStockModal()" class="btn btn-cancel">Cancel</button>
                    <button type="submit" class="btn btn-primary">📦 Add Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Stock Modal -->
<div id="editStockModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Edit Stock</h3>
            <span class="close-btn" onclick="closeEditStockModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" id="editStockForm">
                <input type="hidden" name="update_stock" value="1">
                <input type="hidden" name="stock_id" id="edit_stock_id">
                
                <div class="form-group">
                    <label>Medicine</label>
                    <input type="text" id="edit_medicine_name" readonly style="background: #f0f0f0;">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity *</label>
                        <input type="number" name="quantity" id="edit_quantity" required min="0">
                    </div>
                    <div class="form-group">
                        <label>Price per Piece *</label>
                        <input type="number" name="price_per_piece" id="edit_price" required min="0" step="0.01">
                    </div>
                </div>

                <div class="form-group">
                    <label>Reorder Level</label>
                    <input type="number" name="reorder_level" id="edit_reorder" min="0">
                </div>

                <div class="modal-actions">
                    <button type="button" onclick="closeEditStockModal()" class="btn btn-cancel">Cancel</button>
                    <button type="submit" class="btn btn-primary">💾 Update Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Modal Functions
function openAddMedicineModal() {
    const modal = document.getElementById('addMedicineModal');
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('active'), 10);
    }
}

function closeAddMedicineModal() {
    const modal = document.getElementById('addMedicineModal');
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => modal.style.display = 'none', 300);
    }
}

function openAddStockModal() {
    const modal = document.getElementById('addStockModal');
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('active'), 10);
    }
}

function closeAddStockModal() {
    const modal = document.getElementById('addStockModal');
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => modal.style.display = 'none', 300);
    }
}

function editStock(stock) {
    document.getElementById('edit_stock_id').value = stock.id;
    document.getElementById('edit_medicine_name').value = stock.name + ' (' + stock.generic_name + ')';
    document.getElementById('edit_quantity').value = stock.quantity;
    document.getElementById('edit_price').value = stock.price_per_piece;
    document.getElementById('edit_reorder').value = stock.reorder_level;
    
    const modal = document.getElementById('editStockModal');
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('active'), 10);
    }
}

function closeEditStockModal() {
    const modal = document.getElementById('editStockModal');
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => modal.style.display = 'none', 300);
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('active');
        setTimeout(() => event.target.style.display = 'none', 300);
    }
}
</script>

<?php include_once('includes/footer.php'); ?>
