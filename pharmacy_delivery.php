<?php
session_start();
require_once('includes/db_config.php');

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$pharmacy_id = (int)($_GET['pharmacy_id'] ?? 0);

if (!$pharmacy_id) {
    die("Invalid Pharmacy ID.");
}

// Fetch pharmacy details
$stmt = $conn->prepare("
    SELECT p.*, hb.branch_name, h.name as hospital_name, d.name as district_name
    FROM pharmacies p
    LEFT JOIN hospital_branches hb ON p.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    LEFT JOIN upazilas u ON hb.upazila_id = u.id
    LEFT JOIN districts d ON u.district_id = d.id
    WHERE p.id = ? AND p.status = 'Active'
");
$stmt->bind_param("i", $pharmacy_id);
$stmt->execute();
$pharmacy = $stmt->get_result()->fetch_assoc();

if (!$pharmacy) {
    die("Pharmacy not found or inactive.");
}

// Handle Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $user_id = $_SESSION['user_id'];
    $items = json_decode($_POST['items_json'], true);
    $total_amount = (float)$_POST['total_amount'];
    $delivery_address = trim($_POST['delivery_address']);
    $contact_number = trim($_POST['contact_number']);

    if (empty($items)) {
        $error = "Your cart is empty!";
    } elseif (empty($delivery_address) || empty($contact_number)) {
        $error = "Detailed address and contact number are required.";
    } else {
        $conn->begin_transaction();
        try {
            // Create the order (without items_json)
            $stmt = $conn->prepare("INSERT INTO pharmacy_orders (pharmacy_id, user_id, total_amount, delivery_address, contact_number, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
            $stmt->bind_param("iidss", $pharmacy_id, $user_id, $total_amount, $delivery_address, $contact_number);
            $stmt->execute();
            $order_id = $stmt->insert_id;
            $stmt->close();

            // Insert each item into the normalized pharmacy_order_items table
            $item_stmt = $conn->prepare("INSERT INTO pharmacy_order_items (order_id, medicine_id, medicine_name, quantity, unit_price) VALUES (?, ?, ?, ?, ?)");
            foreach ($items as $item) {
                $item_stmt->bind_param("iisid", $order_id, $item['id'], $item['name'], $item['quantity'], $item['price']);
                $item_stmt->execute();
            }
            $item_stmt->close();

            $conn->commit();
            header("Location: pharmacy_delivery.php?pharmacy_id=$pharmacy_id&success=1&order_id=$order_id");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to place order. Please try again.";
        }
    }
}

// Fetch medicines
$medicines = $conn->query("
    SELECT m.*, ps.quantity as stock, ps.price_per_piece
    FROM pharmacy_stock ps
    JOIN medicines m ON ps.medicine_id = m.id
    WHERE ps.pharmacy_id = $pharmacy_id AND ps.quantity > 0
    ORDER BY m.name
");

include_once('includes/header.php');
?>

<style>
/* Pharmacy Delivery Page Styles */
.pharmacy-delivery-page {
    background: linear-gradient(135deg, #fff5f5 0%, #fef2f2 100%);
    min-height: 100vh;
    padding: 40px 20px;
}

.pharmacy-delivery-container {
    max-width: 1200px;
    margin: 0 auto;
}

/* Back Link */
.back-link {
    margin-bottom: 25px;
}

.back-link a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #e74c3c;
    text-decoration: none;
    font-weight: 600;
    padding: 10px 18px;
    background: #fff;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.back-link a:hover {
    background: #e74c3c;
    color: #fff;
}

/* Page Header */
.delivery-header {
    text-align: center;
    margin-bottom: 35px;
}

.delivery-header h1 {
    font-size: 36px;
    font-weight: 800;
    color: #1a1a2e;
    margin: 0 0 10px 0;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

.delivery-header p {
    color: #5a6c7d;
    font-size: 16px;
    margin: 0;
}

.delivery-header p strong {
    color: #e74c3c;
}

/* Success Message */
.success-message {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border: 1px solid #28a745;
    border-radius: 20px;
    padding: 50px 40px;
    text-align: center;
    margin-bottom: 30px;
}

.success-message i {
    font-size: 64px;
    color: #28a745;
    margin-bottom: 20px;
}

.success-message h2 {
    font-size: 28px;
    font-weight: 700;
    color: #155724;
    margin: 0 0 10px 0;
}

.success-message p {
    color: #155724;
    margin: 0 0 25px 0;
}

.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 16px 28px;
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: #fff;
    text-decoration: none;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 700;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(40, 167, 69, 0.35);
    color: #fff;
}

/* Delivery Layout */
.delivery-layout {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 30px;
    align-items: start;
}

/* Medicine Selection Card */
.medicine-selection-card {
    background: #fff;
    border-radius: 24px;
    padding: 30px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
}

.medicine-selection-card h2 {
    font-size: 22px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 25px 0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.medicine-selection-card h2::before {
    content: '💊';
}

/* Mini Medicine List */
.medicine-list-mini {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 500px;
    overflow-y: auto;
    padding-right: 10px;
}

.medicine-list-mini::-webkit-scrollbar {
    width: 6px;
}

.medicine-list-mini::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.medicine-list-mini::-webkit-scrollbar-thumb {
    background: #e74c3c;
    border-radius: 3px;
}

.med-item-mini {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 20px;
    background: #f8fafc;
    border-radius: 14px;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.med-item-mini:hover {
    background: #fff;
    border-color: #e74c3c;
    box-shadow: 0 5px 20px rgba(231, 76, 60, 0.1);
}

.med-info {
    flex: 1;
}

.med-info strong {
    display: block;
    font-size: 15px;
    color: #1a1a2e;
    margin-bottom: 4px;
}

.med-info span {
    font-size: 14px;
    color: #27ae60;
    font-weight: 700;
}

.btn-add-cart {
    padding: 10px 20px;
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 6px;
}

.btn-add-cart:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 20px rgba(231, 76, 60, 0.35);
}

/* Checkout Card */
.checkout-card {
    background: #fff;
    border-radius: 24px;
    padding: 30px;
    box-shadow: 0 10px 40px rgba(231, 76, 60, 0.1);
    position: sticky;
    top: 20px;
}

.checkout-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, #e74c3c, #ff6b6b);
    border-radius: 24px 24px 0 0;
}

.checkout-card h2 {
    font-size: 22px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 20px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Cart Items */
.cart-items-list {
    max-height: 250px;
    overflow-y: auto;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #f0f0f0;
}

.cart-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #f8fafc;
}

.cart-item:last-child {
    border-bottom: none;
}

.cart-item-info {
    flex: 1;
}

.cart-item-name {
    font-size: 14px;
    font-weight: 600;
    color: #1a1a2e;
}

.cart-item-price {
    font-size: 13px;
    color: #27ae60;
}

.cart-item-controls {
    display: flex;
    align-items: center;
    gap: 10px;
}

.qty-btn {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #fff;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.qty-btn:hover {
    background: #e74c3c;
    color: #fff;
    border-color: #e74c3c;
}

.qty-value {
    font-size: 14px;
    font-weight: 700;
    min-width: 24px;
    text-align: center;
}

.empty-cart-text {
    text-align: center;
    color: #718096;
    padding: 30px;
    font-style: italic;
}

/* Cart Summary */
.cart-summary {
    margin-bottom: 25px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    font-size: 15px;
    color: #5a6c7d;
}

.summary-row.total {
    border-top: 2px dashed #e2e8f0;
    margin-top: 10px;
    padding-top: 15px;
    font-size: 18px;
    font-weight: 800;
    color: #1a1a2e;
}

.summary-row span:last-child {
    font-weight: 700;
}

/* Form Groups */
.checkout-card .form-group {
    margin-bottom: 18px;
}

.checkout-card label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #5a6c7d;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.checkout-card textarea,
.checkout-card input[type="tel"] {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.checkout-card textarea:focus,
.checkout-card input[type="tel"]:focus {
    outline: none;
    border-color: #e74c3c;
    box-shadow: 0 0 0 4px rgba(231, 76, 60, 0.1);
}

.checkout-card textarea {
    min-height: 100px;
    resize: vertical;
}

/* Error Message */
.error-msg {
    padding: 12px 16px;
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #991b1b;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 15px;
    border: 1px solid #f87171;
}

/* Submit Button */
.btn-place-order {
    width: 100%;
    padding: 18px;
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
    border: none;
    border-radius: 14px;
    font-size: 17px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.btn-place-order::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.btn-place-order:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(231, 76, 60, 0.4);
}

.btn-place-order:hover:not(:disabled)::before {
    left: 100%;
}

.btn-place-order:disabled {
    background: #cbd5e0;
    cursor: not-allowed;
}

.payment-note {
    text-align: center;
    font-size: 13px;
    color: #718096;
    margin-top: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

/* Responsive */
@media (max-width: 968px) {
    .delivery-layout {
        grid-template-columns: 1fr;
    }
    
    .checkout-card {
        position: static;
    }
}

@media (max-width: 600px) {
    .pharmacy-delivery-page {
        padding: 25px 15px;
    }
    
    .delivery-header h1 {
        font-size: 28px;
    }
    
    .medicine-selection-card,
    .checkout-card {
        padding: 20px;
    }
}
</style>

<div class="pharmacy-delivery-page">
    <div class="pharmacy-delivery-container">
        <!-- Back Link -->
        <div class="back-link">
            <a href="pharmacy_visit.php?id=<?= $pharmacy_id ?>">← Back to Pharmacy</a>
        </div>

        <!-- Page Header -->
        <div class="delivery-header">
            <h1>🚚 Home Delivery</h1>
            <p>Order medicines from <strong><?= htmlspecialchars($pharmacy['name']) ?></strong></p>
        </div>

        <?php if(isset($_GET['success'])): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <h2>✅ Order Placed Successfully!</h2>
                <p>Your order #<?= $_GET['order_id'] ?> has been received. The pharmacy will contact you soon.</p>
                <a href="pharmacies.php" class="btn-primary">🏥 Find More Pharmacies</a>
            </div>
        <?php else: ?>

        <div class="delivery-layout">
            <!-- Medicine Selection -->
            <div class="medicine-selection-card">
                <h2>💊 Select Medicines</h2>
                <div class="medicine-list-mini">
                    <?php if($medicines && $medicines->num_rows > 0): ?>
                        <?php while($med = $medicines->fetch_assoc()): ?>
                            <div class="med-item-mini" data-id="<?= $med['id'] ?>" data-name="<?= htmlspecialchars($med['name']) ?>" data-price="<?= $med['price_per_piece'] ?>" data-stock="<?= $med['stock'] ?>">
                                <div class="med-info">
                                    <strong><?= htmlspecialchars($med['name']) ?></strong>
                                    <span>৳<?= number_format($med['price_per_piece'], 2) ?> (Stock: <?= $med['stock'] ?>)</span>
                                </div>
                                <button type="button" class="btn-add-cart" onclick="addToCart(<?= $med['id'] ?>, '<?= addslashes($med['name']) ?>', <?= $med['price_per_piece'] ?>, <?= $med['stock'] ?>)">
                                    ➕ Add
                                </button>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #718096; padding: 30px;">No medicines available for delivery.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Cart & Checkout -->
            <div class="checkout-card">
                <h2>🛒 Your Order</h2>
                
                <div id="cart-items" class="cart-items-list">
                    <p class="empty-cart-text">No items added yet.</p>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="subtotal">৳0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Delivery Fee</span>
                        <span>৳50.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="grand-total">৳50.00</span>
                    </div>
                </div>

                <form method="POST" id="order-form" onsubmit="return validateOrder()">
                    <input type="hidden" name="items_json" id="items_json">
                    <input type="hidden" name="total_amount" id="form_total_amount" value="50">
                    
                    <div class="form-group">
                        <label for="delivery_address">Delivery Address</label>
                        <textarea name="delivery_address" id="delivery_address" placeholder="House/Flat No, Area, Landmark..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="contact_number">Contact Number</label>
                        <input type="tel" name="contact_number" id="contact_number" placeholder="017XXXXXXXX" required>
                    </div>

                    <?php if(isset($error)): ?>
                        <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <button type="submit" name="place_order" class="btn-place-order" id="submit-btn" disabled>
                        🚚 Place Order
                    </button>
                    <p class="payment-note"><i class="fas fa-info-circle"></i> Cash on Delivery only</p>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
let cart = [];
const deliveryFee = 50;

function addToCart(id, name, price, stock) {
    const existing = cart.find(item => item.id === id);
    if (existing) {
        if (existing.quantity < stock) {
            existing.quantity++;
        } else {
            alert('Insufficient stock!');
        }
    } else {
        cart.push({ id, name, price, quantity: 1, stock });
    }
    renderCart();
}

function updateQuantity(id, delta) {
    const item = cart.find(item => item.id === id);
    if (item) {
        const newQty = item.quantity + delta;
        if (newQty > 0 && newQty <= item.stock) {
            item.quantity = newQty;
        } else if (newQty === 0) {
            cart = cart.filter(it => it.id !== id);
        }
    }
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cart-items');
    const itemsJsonInput = document.getElementById('items_json');
    const submitBtn = document.getElementById('submit-btn');
    const subtotalEl = document.getElementById('subtotal');
    const grandTotalEl = document.getElementById('grand-total');
    const formTotalInput = document.getElementById('form_total_amount');
    
    if (cart.length === 0) {
        container.innerHTML = '<p class="empty-cart-text">No items added yet.</p>';
        submitBtn.disabled = true;
        subtotalEl.textContent = '৳0.00';
        grandTotalEl.textContent = '৳' + deliveryFee.toFixed(2);
        formTotalInput.value = deliveryFee;
    } else {
        container.innerHTML = cart.map(item => `
            <div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-price">৳${item.price.toFixed(2)} × ${item.quantity}</div>
                </div>
                <div class="cart-item-controls">
                    <button class="qty-btn" onclick="updateQuantity(${item.id}, -1)">−</button>
                    <span class="qty-value">${item.quantity}</span>
                    <button class="qty-btn" onclick="updateQuantity(${item.id}, 1)">+</button>
                </div>
            </div>
        `).join('');
        
        submitBtn.disabled = false;
    }
    
    // Calculate totals
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const grandTotal = subtotal + deliveryFee;
    
    subtotalEl.textContent = '৳' + subtotal.toFixed(2);
    grandTotalEl.textContent = '৳' + grandTotal.toFixed(2);
    formTotalInput.value = grandTotal;
    
    // Update hidden input
    itemsJsonInput.value = JSON.stringify(cart);
}

function validateOrder() {
    if (cart.length === 0) {
        alert('Please add at least one medicine to your cart.');
        return false;
    }
    return true;
}

// Initialize cart
renderCart();
</script>

<?php
$stmt->close();
$conn->close();
include_once('includes/footer.php');
?>
