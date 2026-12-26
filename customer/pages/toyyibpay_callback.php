<?php

require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../config/toyyibpay_config.php';

// ToyyibPay sends these as POST fields to billCallbackUrl:
// refno, status (1=success,2=pending,3=fail), reason, billcode, order_id, amount
$refno    = $_POST['refno']    ?? '';
$status   = $_POST['status']   ?? '';
$billcode = $_POST['billcode'] ?? '';
$order_id = $_POST['order_id'] ?? ''; // this is our transaction_ref
$amount   = $_POST['amount']   ?? ''; // in cents

// Log every callback attempt for debugging (helpful for FYP demo/viva)
error_log('[ToyyibPay Callback] ' . json_encode($_POST));

if (empty($billcode) || empty($order_id)) {
    http_response_code(400);
    exit('Missing required parameters');
}

$pdo = getDB();

// ── SECURITY: never trust $_POST['status'] blindly — re-verify the ──
// ── real payment status directly from ToyyibPay's API server-side ───
$transaction = toyyibpay_get_bill_transaction($billcode);

if ($transaction === false) {
    http_response_code(500);
    exit('Unable to verify transaction with ToyyibPay');
}

$verifiedStatus = $transaction['billpaymentStatus'] ?? null; // "1"=success,"2"=pending,"3"=fail,"4"=pending

// Fetch all order rows tied to this transaction
$stmt = $pdo->prepare('SELECT * FROM orders WHERE transaction_ref = ? AND bill_code = ?');
$stmt->execute([$order_id, $billcode]);
$orderRows = $stmt->fetchAll();

if (empty($orderRows)) {
    http_response_code(404);
    exit('Order not found');
}

// Avoid double-processing if callback is sent more than once by ToyyibPay
$alreadyProcessed = $orderRows[0]['order_status'] !== 'pending';

if (!$alreadyProcessed) {
    if ($verifiedStatus === '1') {
        //  Payment confirmed successful — NOW deduct stock (not earlier)
        foreach ($orderRows as $row) {
            $pdo->prepare(
                'UPDATE products SET product_stock = product_stock - ? WHERE product_id = ?'
            )->execute([$row['order_amount'], $row['product_id']]);
        }
        $pdo->prepare(
            'UPDATE orders SET order_status = ?, payment_ref_no = ? WHERE transaction_ref = ?'
        )->execute(['confirmed', $refno, $order_id]);

    } elseif ($verifiedStatus === '3') {
        //  Payment failed — cancel the pending order rows, stock untouched
        $pdo->prepare(
            'UPDATE orders SET order_status = ? WHERE transaction_ref = ?'
        )->execute(['cancelled', $order_id]);
    }
    // status '2' or '4' (pending) — leave as 'pending', ToyyibPay will call back again later
}

// ToyyibPay only needs a 200 OK response — no specific body required
http_response_code(200);
echo 'OK';
