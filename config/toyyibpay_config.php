<?php
// ============================================================
// config/toyyibpay_config.php
// Ko-UKM — ToyyibPay Sandbox Configuration
// ============================================================
// The secret key and category code are set in config.local.php


// --- Sandbox base URL (DO NOT use the live https://toyyibpay.com for FYP testing) ---
define('TOYYIBPAY_BASE_URL', 'https://dev.toyyibpay.com');

// --- URLs ToyyibPay will call/redirect to ---
// IMPORTANT: SITE_URL must be a PUBLICLY REACHABLE URL for the callback to work
// (use ngrok for local XAMPP testing)
define('TOYYIBPAY_RETURN_URL',   SITE_URL . '/customer/pages/toyyibpay_return.php');
define('TOYYIBPAY_CALLBACK_URL', SITE_URL . '/customer/pages/toyyibpay_callback.php');

/**
 * Create a ToyyibPay Bill via API and return the billCode.
 *
 * @param string $billName        Max 30 chars, alphanumeric/space/underscore only
 * @param string $billDescription Max 100 chars
 * @param float  $amountRM        Amount in Ringgit (e.g. 25.50)
 * @param string $referenceNo     Your own unique transaction reference
 * @param string $customerName
 * @param string $customerEmail
 * @param string $customerPhone
 * @return string|false           billCode on success, false on failure
 */
function toyyibpay_create_bill(
    string $billName,
    string $billDescription,
    float  $amountRM,
    string $referenceNo,
    string $customerName,
    string $customerEmail,
    string $customerPhone
) {
    // Sanitise billName/billDescription per ToyyibPay rules (alphanumeric, space, underscore)
    $billName        = substr(preg_replace('/[^A-Za-z0-9 _]/', '', $billName), 0, 30);
    $billDescription = substr(preg_replace('/[^A-Za-z0-9 _]/', '', $billDescription), 0, 100);

    $postData = [
        'userSecretKey'          => TOYYIBPAY_SECRET_KEY,
        'categoryCode'           => TOYYIBPAY_CATEGORY_CODE,
        'billName'               => $billName,
        'billDescription'        => $billDescription,
        'billPriceSetting'       => 1,               // 1 = fixed amount
        'billPayorInfo'          => 1,                // 1 = require payer info
        'billAmount'             => (int) round($amountRM * 100), // amount MUST be in cents
        'billReturnUrl'          => TOYYIBPAY_RETURN_URL,
        'billCallbackUrl'        => TOYYIBPAY_CALLBACK_URL,
        'billExternalReferenceNo'=> $referenceNo,
        'billTo'                 => $customerName,
        'billEmail'              => $customerEmail,
        'billPhone'              => $customerPhone,
        'billPaymentChannel'     => 0,                 // 0 = FPX online banking only (sandbox-friendly)
        'billDisplayMerchant'    => 1,
    ];

    $ch = curl_init(TOYYIBPAY_BASE_URL . '/index.php/api/createBill');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($postData),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        error_log('ToyyibPay createBill cURL error: ' . $curlErr);
        return false;
    }

    $result = json_decode($response, true);

    // API returns an array like [{"BillCode":"abc123"}] on success
    if (is_array($result) && isset($result[0]['BillCode'])) {
        return $result[0]['BillCode'];
    }

    error_log('ToyyibPay createBill unexpected response: ' . $response);
    return false;
}

/**
 * Verify a bill's actual payment status by calling ToyyibPay's
 * getBillTransactions API directly (do NOT trust callback params alone —
 * always re-verify server-to-server for security).
 *
 * @param string $billCode
 * @return array|false  Transaction array on success, false on failure
 */
function toyyibpay_get_bill_transaction(string $billCode) {
    $ch = curl_init(TOYYIBPAY_BASE_URL . '/index.php/api/getBillTransactions');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'billCode'      => $billCode,
            'userSecretKey' => TOYYIBPAY_SECRET_KEY,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    if (is_array($result) && count($result) > 0) {
        return $result[0]; // most recent transaction
    }
    return false;
}
