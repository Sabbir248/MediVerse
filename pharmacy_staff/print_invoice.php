<?php
session_start();
require_once('../includes/db_config.php');

$user_id = $_SESSION['user_id'] ?? 0;
$invoice_id = (int)($_GET['invoice_id'] ?? 0);

// Fetch invoice details
$stmt = $conn->prepare("
    SELECT pi.invoice_number, pi.created_at, pi.customer_name, pi.customer_phone, pi.payment_method, pi.subtotal, pi.discount, pi.tax, pi.total_amount, p.name as pharmacy_name, p.address as pharmacy_address, p.phone as pharmacy_phone, p.email as pharmacy_email
    FROM pharmacy_invoices pi
    JOIN pharmacies p ON pi.pharmacy_id = p.id
    WHERE pi.id = ? AND pi.created_by = ?
");
$stmt->bind_param("ii", $invoice_id, $user_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();

if (!$invoice) {
    die("Invoice not found or access denied.");
}

// Fetch invoice items
$items_stmt = $conn->prepare("
    SELECT m.name as medicine_name, pii.batch_number, pii.unit_price, pii.quantity, pii.total_price 
    FROM pharmacy_invoice_items pii
    JOIN medicines m ON pii.medicine_id = m.id
    WHERE pii.invoice_id = ?
");
$items_stmt->bind_param("i", $invoice_id);
$items_stmt->execute();
$items = $items_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= htmlspecialchars($invoice['invoice_number']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', sans-serif; 
            background: #f1f5f9; 
            color: var(--text-dark);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .invoice-wrapper {
            max-width: 850px;
            margin: 40px auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .invoice-header {
            padding: 40px;
            background: white;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .brand-section h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .brand-section p {
            color: var(--text-gray);
            font-size: 13px;
            line-height: 1.5;
            max-width: 300px;
        }

        .invoice-meta {
            text-align: right;
        }

        .invoice-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-gray);
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .invoice-number {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .invoice-date {
            font-size: 14px;
            color: var(--text-gray);
        }

        .invoice-body {
            padding: 40px;
        }

        .bill-to-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            padding: 25px;
            background: var(--bg-light);
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .customer-info h3 {
            font-size: 12px;
            text-transform: uppercase;
            color: var(--text-gray);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .customer-info p {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .customer-info span {
            display: block;
            font-size: 14px;
            color: var(--text-gray);
            font-weight: 400;
        }

        .payment-info {
            text-align: right;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            background: #dcfce7;
            color: #166534;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th {
            text-align: left;
            padding: 15px;
            background: var(--bg-light);
            color: var(--text-gray);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            border-bottom: 1px solid var(--border-color);
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
            color: var(--text-dark);
        }

        .col-qty, .col-price, .col-total {
            text-align: right;
        }

        .amount-section {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            padding-top: 10px;
        }

        .amount-row {
            display: flex;
            justify-content: space-between;
            width: 250px;
            margin-bottom: 10px;
            font-size: 14px;
            color: var(--text-gray);
        }

        .amount-row.total {
            border-top: 2px solid var(--text-dark);
            padding-top: 15px;
            margin-top: 5px;
            color: var(--text-dark);
            font-weight: 700;
            font-size: 18px;
        }

        .footer-note {
            margin-top: 60px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
            text-align: center;
            color: var(--text-gray);
            font-size: 13px;
        }

        .hidden-print {
            text-align: center;
            margin: 30px 0;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            cursor: pointer;
            border: none;
            font-size: 15px;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-secondary {
            background: white;
            color: var(--text-dark);
            border: 1px solid var(--border-color);
            margin-right: 15px;
        }

        @media print {
            body { background: white; margin: 0; }
            .invoice-wrapper { box-shadow: none; margin: 0; max-width: 100%; border-radius: 0; }
            .hidden-print { display: none; }
            .bill-to-section { background: white !important; border: 1px solid #eee; }
            th { background: #f8fafc !important; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    <div class="hidden-print">
        <a href="pos.php" class="btn btn-secondary">← Back to POS</a>
        <button onclick="window.print()" class="btn btn-primary">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
            </svg>
            Print Invoice
        </button>
    </div>

    <div class="invoice-wrapper">
        <div class="invoice-header">
            <div class="brand-section">
                <h1><?= htmlspecialchars($invoice['pharmacy_name']) ?></h1>
                <p><?= htmlspecialchars($invoice['pharmacy_address']) ?></p>
                <p>Phone: <?= htmlspecialchars($invoice['pharmacy_phone']) ?></p>
                <?php if(!empty($invoice['pharmacy_email'])): ?>
                    <p>Email: <?= htmlspecialchars($invoice['pharmacy_email']) ?></p>
                <?php endif; ?>
            </div>
            <div class="invoice-meta">
                <div class="invoice-title">Invoice</div>
                <div class="invoice-number"><?= htmlspecialchars($invoice['invoice_number']) ?></div>
                <div class="invoice-date"><?= date('F d, Y', strtotime($invoice['created_at'])) ?></div>
                <div class="invoice-date"><?= date('h:i A', strtotime($invoice['created_at'])) ?></div>
            </div>
        </div>

        <div class="invoice-body">
            <div class="bill-to-section">
                <div class="customer-info">
                    <h3>Bill To</h3>
                    <p><?= htmlspecialchars($invoice['customer_name'] ?: 'Walk-in Customer') ?></p>
                    <?php if($invoice['customer_phone']): ?>
                        <span><?= htmlspecialchars($invoice['customer_phone']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="payment-info">
                    <h3>Payment Method</h3>
                    <p><?= htmlspecialchars($invoice['payment_method']) ?></p>
                    <div style="margin-top: 8px;">
                        <span class="status-badge">Paid</span>
                    </div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Medicine Description</th>
                        <th>Batch</th>
                        <th class="col-price">Unit Price</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-total">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $items->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($item['medicine_name']) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($item['batch_number']) ?></td>
                        <td class="col-price">৳<?= number_format($item['unit_price'], 2) ?></td>
                        <td class="col-qty"><?= $item['quantity'] ?></td>
                        <td class="col-total">৳<?= number_format($item['total_price'], 2) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="amount-section">
                <div class="amount-row">
                    <span>Subtotal</span>
                    <span>৳<?= number_format($invoice['subtotal'], 2) ?></span>
                </div>
                <?php if($invoice['discount'] > 0): ?>
                <div class="amount-row" style="color: #166534;">
                    <span>Discount</span>
                    <span>-৳<?= number_format($invoice['discount'], 2) ?></span>
                </div>
                <?php endif; ?>
                <?php if($invoice['tax'] > 0): ?>
                <div class="amount-row">
                    <span>Tax / VAT</span>
                    <span>৳<?= number_format($invoice['tax'], 2) ?></span>
                </div>
                <?php endif; ?>
                <div class="amount-row total">
                    <span>Total Amount</span>
                    <span>৳<?= number_format($invoice['total_amount'], 2) ?></span>
                </div>
            </div>

            <div class="footer-note">
                <p>Thank you for choosing <?= htmlspecialchars($invoice['pharmacy_name']) ?>. We hope to see you again soon!</p>
                <p style="margin-top: 5px; font-size: 11px;">This is a computer-generated invoice and valid without signature.</p>
            </div>
        </div>
    </div>

</body>
</html>
