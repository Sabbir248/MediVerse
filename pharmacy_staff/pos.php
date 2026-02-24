<?php
session_start();
require_once('../includes/db_config.php');

// Check pharmacy staff access
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("
    SELECT ps.*, p.* 
    FROM pharmacy_staff ps
    JOIN pharmacies p ON ps.pharmacy_id = p.id
    WHERE ps.user_id = ? AND ps.status = 'Active'
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$staff_data = $stmt->get_result()->fetch_assoc();

if (!$staff_data) {
    die("Access Denied: You are not an active pharmacy staff member.");
}

$pharmacy_id = $staff_data['pharmacy_id'];
$pharmacy_name = $staff_data['name'];

$success = '';
$error = '';

// Generate Invoice Number
function generateInvoiceNumber($pharmacy_id) {
    global $conn;
    $prefix = "INV-" . $pharmacy_id . "-";
    $date = date('Ymd');
    $random = rand(1000, 9999);
    return $prefix . $date . "-" . $random;
}

// Process Invoice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_invoice'])) {
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    $payment_method = $_POST['payment_method'];
    $discount = (float)($_POST['discount'] ?? 0);
    $items = json_decode($_POST['items_json'], true);
    
    if (empty($items)) {
        $error = "Please add at least one medicine to the invoice!";
    } else {
        $conn->begin_transaction();
        try {
            // Calculate totals
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += $item['total'];
            }
            $tax = 0;
            $total_amount = $subtotal - $discount + $tax;
            
            // Create invoice
            $invoice_number = generateInvoiceNumber($pharmacy_id);
            $stmt = $conn->prepare("
                INSERT INTO pharmacy_invoices 
                (invoice_number, pharmacy_id, created_by, customer_name, customer_phone, subtotal, discount, tax, total_amount, payment_method, payment_status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Paid')
            ");
            $stmt->bind_param("siissdddss", $invoice_number, $pharmacy_id, $user_id, $customer_name, $customer_phone, $subtotal, $discount, $tax, $total_amount, $payment_method);
            $stmt->execute();
            $invoice_id = $conn->insert_id;
            $stmt->close();
            
            // Add invoice items and update stock
            foreach ($items as $item) {
                // Add invoice items
                $stmt = $conn->prepare("
                    INSERT INTO pharmacy_invoice_items 
                    (invoice_id, medicine_id, batch_number, quantity, unit_price, total_price) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("iisidd", $invoice_id, $item['medicine_id'], $item['batch'], $item['quantity'], $item['price'], $item['total']);
                $stmt->execute();
                $stmt->close();
                
                // Update stock using the unique stock record ID (from ps.id)
                $stmt = $conn->prepare("
                    UPDATE pharmacy_stock 
                    SET quantity = quantity - ? 
                    WHERE id = ? AND pharmacy_id = ?
                ");
                $stmt->bind_param("iii", $item['quantity'], $item['stock_id'], $pharmacy_id);
                $stmt->execute();
                $stmt->close();
            }
            
            $conn->commit();
            header("Location: print_invoice.php?invoice_id=$invoice_id");
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to create invoice: " . $e->getMessage();
        }
    }
}

// Fetch available stock
$stock = $conn->query("
    SELECT ps.*, m.name, m.generic_name, m.category, m.strength, m.unit_type
    FROM pharmacy_stock ps
    JOIN medicines m ON ps.medicine_id = m.id
    WHERE ps.pharmacy_id = $pharmacy_id AND ps.quantity > 0
    ORDER BY m.name
");

include_once('includes/header.php');
?>

<style>
/* POS Page Styles */
.pos-page {
    background: #f8fafc;
    min-height: calc(100vh - 70px);
    padding: 25px;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.page-header-info h1 {
    font-size: 26px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 5px 0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.page-header-info p {
    font-size: 14px;
    color: #718096;
    margin: 0;
}

.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    background: white;
    color: #5a6c7d;
    text-decoration: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.btn-back:hover {
    background: #27ae60;
    color: white;
}

/* POS Container */
.pos-container {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 25px;
    height: calc(100vh - 200px);
}

/* Left Side - Medicine Selection */
.pos-left {
    background: white;
    border-radius: 20px;
    padding: 25px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.pos-left h2 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 20px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.search-box {
    position: relative;
    margin-bottom: 20px;
}

.search-box::before {
    content: '🔍';
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 16px;
}

.search-box input {
    width: 100%;
    padding: 16px 50px 16px 50px;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.search-box input:focus {
    outline: none;
    border-color: #27ae60;
    box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1);
}

/* Medicine Grid */
.medicine-grid {
    flex: 1;
    overflow-y: auto;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 15px;
    padding-right: 10px;
}

.medicine-grid::-webkit-scrollbar {
    width: 6px;
}

.medicine-grid::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.medicine-grid::-webkit-scrollbar-thumb {
    background: #27ae60;
    border-radius: 3px;
}

.medicine-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px;
    border: 2px solid #f0f0f0;
    border-radius: 14px;
    transition: all 0.3s ease;
    cursor: pointer;
}

.medicine-card:hover {
    border-color: #27ae60;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(39, 174, 96, 0.12);
}

.medicine-info {
    flex: 1;
}

.medicine-info h4 {
    font-size: 15px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 5px 0;
}

.medicine-info p {
    font-size: 13px;
    color: #718096;
    margin: 0 0 10px 0;
}

.medicine-meta {
    display: flex;
    gap: 10px;
    align-items: center;
}

.badge-cat {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    color: #1565c0;
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
}

.stock-qty {
    font-size: 12px;
    font-weight: 600;
    color: #27ae60;
}

.medicine-price {
    text-align: right;
    min-width: 80px;
}

.medicine-price strong {
    display: block;
    font-size: 18px;
    font-weight: 800;
    color: #27ae60;
    margin-bottom: 8px;
}

.btn-add {
    padding: 10px 18px;
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 700;
    font-size: 13px;
    transition: all 0.3s ease;
}

.btn-add:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.35);
}

/* Right Side - Cart */
.pos-right {
    background: white;
    border-radius: 20px;
    padding: 25px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.cart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.cart-header h3 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-clear {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #c0392b;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 12px;
    transition: all 0.3s ease;
}

.btn-clear:hover {
    background: #e74c3c;
    color: white;
}

.cart-items {
    flex: 1;
    overflow-y: auto;
    margin-bottom: 20px;
}

.empty-cart {
    text-align: center;
    color: #a0aec0;
    padding: 50px 20px;
}

.empty-cart-icon {
    font-size: 48px;
    margin-bottom: 15px;
}

.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: #f8fafc;
    border-radius: 12px;
    margin-bottom: 10px;
    transition: all 0.3s ease;
}

.cart-item:hover {
    background: #e8f5e9;
}

.cart-item-info {
    flex: 1;
}

.cart-item-info strong {
    display: block;
    font-size: 14px;
    color: #1a1a2e;
    margin-bottom: 4px;
}

.cart-item-info small {
    font-size: 12px;
    color: #718096;
}

.cart-item-controls {
    display: flex;
    align-items: center;
    gap: 12px;
}

.qty-control {
    display: flex;
    align-items: center;
    gap: 8px;
    background: white;
    border-radius: 8px;
    padding: 4px;
    border: 1px solid #e2e8f0;
}

.qty-control button {
    width: 28px;
    height: 28px;
    border: none;
    background: #27ae60;
    color: white;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 700;
    transition: all 0.2s ease;
}

.qty-control button:hover {
    background: #1e8449;
}

.qty-control input {
    width: 40px;
    text-align: center;
    border: none;
    font-size: 14px;
    font-weight: 700;
    color: #1a1a2e;
}

.cart-item-price {
    text-align: right;
    min-width: 80px;
}

.cart-item-price span {
    display: block;
    font-size: 11px;
    color: #718096;
}

.cart-item-price strong {
    font-size: 15px;
    font-weight: 800;
    color: #27ae60;
}

.btn-remove {
    width: 32px;
    height: 32px;
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #c0392b;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 18px;
    font-weight: 700;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-remove:hover {
    background: #e74c3c;
    color: white;
}

/* Cart Summary */
.cart-summary {
    background: #f8fafc;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 20px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
}

.summary-row:not(:last-child) {
    border-bottom: 1px solid #e2e8f0;
}

.summary-row span {
    font-size: 14px;
    color: #5a6c7d;
    font-weight: 600;
}

.summary-row strong {
    font-size: 15px;
    color: #1a1a2e;
}

.summary-row.discount-row {
    background: #fef3c7;
    margin: 10px -10px -10px;
    padding: 15px;
    border-radius: 0 0 14px 14px;
}

.discount-input {
    display: flex;
    align-items: center;
    gap: 10px;
    justify-content: flex-end;
}

.discount-input label {
    font-size: 13px;
    color: #5a6c7d;
    font-weight: 600;
}

.discount-input input {
    width: 80px;
    padding: 8px 12px;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 700;
    text-align: right;
    color: #1a1a2e;
}

.discount-input input:focus {
    outline: none;
    border-color: #27ae60;
}

.total-row {
    background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
    margin: 15px -20px -20px;
    padding: 20px;
    border-radius: 0 0 20px 20px;
}

.total-row span,
.total-row strong {
    color: white !important;
    font-size: 18px !important;
}

/* Customer Info */
.customer-info {
    margin-bottom: 20px;
}

.customer-info input,
.customer-info select {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 12px;
    box-sizing: border-box;
    transition: all 0.3s ease;
}

.customer-info input:focus,
.customer-info select:focus {
    outline: none;
    border-color: #27ae60;
    box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1);
}

.customer-info input::placeholder {
    color: #a0aec0;
}

/* Checkout Button */
.btn-checkout {
    width: 100%;
    padding: 18px;
    background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
    color: white;
    border: none;
    border-radius: 14px;
    font-size: 17px;
    font-weight: 800;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.btn-checkout::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.btn-checkout:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(39, 174, 96, 0.4);
}

.btn-checkout:hover::before {
    left: 100%;
}

/* Error Message */
.error-msg {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #991b1b;
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-weight: 600;
    border: 1px solid #f87171;
}

/* Responsive */
@media (max-width: 1024px) {
    .pos-container {
        grid-template-columns: 1fr;
        height: auto;
    }
    
    .pos-left {
        max-height: 500px;
    }
    
    .medicine-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    }
}

@media (max-width: 600px) {
    .pos-page {
        padding: 15px;
    }
    
    .page-header {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .medicine-grid {
        grid-template-columns: 1fr;
    }
    
    .medicine-card {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .medicine-price {
        text-align: center;
    }
}
</style>

<div class="pos-page">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-info">
            <h1>🛒 Point of Sale</h1>
            <p>Create new invoice for <?= htmlspecialchars($pharmacy_name) ?></p>
        </div>
        <a href="dashboard.php" class="btn-back">
            ← Back to Dashboard
        </a>
    </div>

    <?php if($error): ?>
        <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- POS Container -->
    <div class="pos-container">
        <!-- Medicine Selection -->
        <div class="pos-left">
            <h2>💊 Select Medicines</h2>
            
            <div class="search-box">
                <input type="text" id="searchMedicine" placeholder="Search medicine by name or generic name..." onkeyup="filterMedicines()">
            </div>

            <div class="medicine-grid" id="medicineGrid">
                <?php if($stock && $stock->num_rows > 0): ?>
                    <?php while($med = $stock->fetch_assoc()): ?>
                    <div class="medicine-card" data-name="<?= strtolower($med['name'] . ' ' . $med['generic_name']) ?>">
                        <div class="medicine-info">
                            <h4><?= htmlspecialchars($med['name']) ?></h4>
                            <p><?= htmlspecialchars($med['generic_name']) ?> - <?= htmlspecialchars($med['strength']) ?></p>
                            <div class="medicine-meta">
                                <span class="badge-cat"><?= htmlspecialchars($med['category']) ?></span>
                                <span class="stock-qty">Stock: <?= $med['quantity'] ?></span>
                            </div>
                        </div>
                        <div class="medicine-price">
                            <strong>৳<?= number_format($med['price_per_piece'], 2) ?></strong>
                            <button class="btn-add" onclick='addToCart(<?= json_encode($med) ?>)'>
                                ➕ Add
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-cart">
                        <div class="empty-cart-icon">📦</div>
                        <p>No medicines in stock</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cart & Checkout -->
        <div class="pos-right">
            <div class="cart-header">
                <h3>🛒 Cart</h3>
                <button onclick="clearCart()" class="btn-clear">Clear All</button>
            </div>

            <div class="cart-items" id="cartItems">
                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <p>Cart is empty.<br>Add medicines to start.</p>
                </div>
            </div>

            <div class="cart-summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong id="subtotal">৳0.00</strong>
                </div>
                <div class="summary-row discount-row">
                    <div class="discount-input">
                        <label>Discount:</label>
                        <input type="number" id="discount" value="0" min="0" step="1" onchange="updateTotal()">
                    </div>
                </div>
                <div class="summary-row total-row">
                    <span>Total:</span>
                    <strong id="total">৳0.00</strong>
                </div>
            </div>

            <div class="customer-info">
                <input type="text" id="customerName" placeholder="Customer Name (Optional)">
                <input type="tel" id="customerPhone" placeholder="Customer Phone (Optional)">
                <select id="paymentMethod">
                    <option value="Cash">💵 Cash</option>
                    <option value="Card">💳 Card</option>
                    <option value="Mobile Banking">📱 Mobile Banking</option>
                </select>
            </div>

            <button class="btn-checkout" onclick="checkout()">
                ✅ Complete Sale
            </button>
        </div>
    </div>
</div>

<form id="invoiceForm" method="POST" style="display: none;">
    <input type="hidden" name="create_invoice" value="1">
    <input type="hidden" name="customer_name" id="formCustomerName">
    <input type="hidden" name="customer_phone" id="formCustomerPhone">
    <input type="hidden" name="payment_method" id="formPaymentMethod">
    <input type="hidden" name="discount" id="formDiscount">
    <input type="hidden" name="items_json" id="formItemsJson">
</form>

<script>
let cart = [];

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    
    Object.assign(toast.style, {
        position: 'fixed',
        bottom: '20px',
        right: '20px',
        padding: '12px 24px',
        background: type === 'success' ? '#27ae60' : '#c0392b',
        color: 'white',
        borderRadius: '8px',
        boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
        zIndex: '1000',
        fontWeight: '600',
        animation: 'slideIn 0.3s ease-out'
    });

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease-in forwards';
        setTimeout(() => toast.remove(), 300);
    }, 2000);
}

// Add CSS for animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
`;
document.head.appendChild(style);

function addToCart(medicine) {
    const existingIndex = cart.findIndex(item => 
        item.stock_id === medicine.id
    );
    
    if (existingIndex >= 0) {
        if (cart[existingIndex].quantity < medicine.quantity) {
            cart[existingIndex].quantity++;
            cart[existingIndex].total = cart[existingIndex].quantity * cart[existingIndex].price;
            showToast(`Added another ${medicine.name}`);
        } else {
            showToast('Stock limit reached!', 'error');
            return;
        }
    } else {
        cart.push({
            stock_id: medicine.id,
            medicine_id: medicine.medicine_id,
            name: medicine.name,
            generic: medicine.generic_name,
            batch: medicine.batch_number,
            price: parseFloat(medicine.price_per_piece),
            quantity: 1,
            max_stock: medicine.quantity,
            total: parseFloat(medicine.price_per_piece)
        });
        showToast(`${medicine.name} added to cart`);
    }
    
    renderCart();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    renderCart();
}

function updateQuantity(index, newQty) {
    // Handle empty input nicely
    if (newQty === '') return;

    let qty = parseInt(newQty);
    
    if (qty <= 0) {
        removeFromCart(index);
        return;
    }
    
    if (qty > cart[index].max_stock) {
        showToast(`Only ${cart[index].max_stock} items in stock`, 'error');
        qty = cart[index].max_stock;
        // Reset input value if we exceed stock
        setTimeout(() => renderCart(), 100); 
    }
    
    cart[index].quantity = qty;
    cart[index].total = cart[index].quantity * cart[index].price;
    renderCart();
}

function renderCart() {
    const cartContainer = document.getElementById('cartItems');
    
    if (cart.length === 0) {
        cartContainer.innerHTML = `
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <p>Cart is empty.<br>Add medicines to start.</p>
            </div>
        `;
        updateTotal();
        return;
    }
    
    let html = '';
    cart.forEach((item, index) => {
        html += `
            <div class="cart-item">
                <div class="cart-item-info">
                    <strong>${item.name}</strong>
                    <small>${item.generic} • Batch: ${item.batch}</small>
                </div>
                <div class="cart-item-controls">
                    <div class="qty-control">
                        <button onclick="updateQuantity(${index}, ${item.quantity - 1})">−</button>
                        <input type="number" value="${item.quantity}" min="1" max="${item.max_stock}" 
                               oninput="updateQuantity(${index}, this.value)">
                        <button onclick="updateQuantity(${index}, ${item.quantity + 1})">+</button>
                    </div>
                </div>
                <div class="cart-item-price">
                    <span>৳${item.price.toFixed(2)} × ${item.quantity}</span>
                    <strong>৳${item.total.toFixed(2)}</strong>
                </div>
                <button class="btn-remove" onclick="removeFromCart(${index})" title="Remove">×</button>
            </div>
        `;
    });
    
    cartContainer.innerHTML = html;
    updateTotal();
}

function updateTotal() {
    const subtotal = cart.reduce((sum, item) => sum + item.total, 0);
    const discountInput = document.getElementById('discount');
    let discount = parseFloat(discountInput.value) || 0;
    
    if (discount < 0) discount = 0;
    
    const total = subtotal - discount;
    
    document.getElementById('subtotal').textContent = '৳' + subtotal.toFixed(2);
    document.getElementById('total').textContent = '৳' + (total > 0 ? total.toFixed(2) : '0.00');
}

function clearCart() {
    if (cart.length > 0 && confirm('Clear all items from cart?')) {
        cart = [];
        renderCart();
        showToast('Cart cleared', 'error');
    }
}

let isSubmitting = false;

function checkout() {
    if (isSubmitting) return;

    if (cart.length === 0) {
        showToast('Cart is empty!', 'error');
        return;
    }
    
    if (!confirm('Complete this sale?')) {
        return;
    }
    
    isSubmitting = true;
    const btn = document.querySelector('.btn-checkout');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '⏳ Processing...';
    }

    document.getElementById('formCustomerName').value = document.getElementById('customerName').value;
    document.getElementById('formCustomerPhone').value = document.getElementById('customerPhone').value;
    document.getElementById('formPaymentMethod').value = document.getElementById('paymentMethod').value;
    document.getElementById('formDiscount').value = document.getElementById('discount').value;
    document.getElementById('formItemsJson').value = JSON.stringify(cart);
    
    document.getElementById('invoiceForm').submit();
}

function filterMedicines() {
    const search = document.getElementById('searchMedicine').value.toLowerCase();
    const cards = document.querySelectorAll('.medicine-card');
    
    cards.forEach(card => {
        const name = card.getAttribute('data-name');
        if (name.includes(search)) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

// Attach event listener for discount input for real-time updates
document.getElementById('discount').addEventListener('input', updateTotal);

// Initialize
renderCart();
</script>

<?php include_once('includes/footer.php'); ?>
