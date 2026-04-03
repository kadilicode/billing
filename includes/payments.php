<?php
// ============================================================
// KADILI HOTSPOT - PalmPesa Payment Gateway
// ============================================================

require_once __DIR__ . '/config.php';

class PalmPesa {

    private string $apiToken;
    private string $callbackUrl;
    private bool   $enabled;
    private string $apiUrl = 'https://palmpesa.drmlelwa.co.tz/api/palmpesa/initiate';

    public function __construct() {
        $this->apiToken    = getSetting('palmpesa_api_token');
        $this->callbackUrl = getSetting('palmpesa_callback_url', APP_URL . '/api/callback_palmpesa.php');
        $this->enabled     = getSetting('palmpesa_enabled') === '1';
    }

    /**
     * Initiate STK Push payment
     */
    public function initiatePayment(array $params): array {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'PalmPesa is disabled in settings.'];
        }

        $transactionId = $params['transaction_id'] ?? 'KH' . time() . rand(100, 999);

        $payload = [
            'name'           => $params['name']    ?? 'Customer',
            'email'          => $params['email']   ?? 'customer@kadili.net',
            'phone'          => formatPhone($params['phone']),
            'amount'         => (int)$params['amount'],
            'transaction_id' => $transactionId,
            'address'        => $params['address'] ?? 'Tanzania',
            'postcode'       => '11111',
            'callback_url'   => $this->callbackUrl,
        ];

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['success' => false, 'error' => 'Connection error: ' . $curlErr];
        }

        $result = json_decode($response, true);

        if ($httpCode === 200 && isset($result['order_id'])) {
            // Log transaction
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO transactions (router_id, user_id, voucher_id, type, amount, gateway, phone, transaction_id, order_id, status) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $params['router_id']  ?? null,
                $params['user_id']    ?? null,
                $params['voucher_id'] ?? null,
                $params['type']       ?? 'voucher_sale',
                $params['amount'],
                'palmpesa',
                formatPhone($params['phone']),
                $transactionId,
                $result['order_id'],
                'pending',
            ]);

            return [
                'success'        => true,
                'order_id'       => $result['order_id'],
                'transaction_id' => $transactionId,
                'message'        => $result['message'] ?? 'Payment initiated. Please check your phone.',
            ];
        }

        return ['success' => false, 'error' => $result['message'] ?? 'Payment initiation failed. HTTP ' . $httpCode, 'raw' => $result];
    }

    /**
     * Handle PalmPesa callback (webhook)
     * Called from api/callback_palmpesa.php
     */
    public static function handleCallback(array $payload): array {
        $orderId       = $payload['order_id']       ?? '';
        $paymentStatus = $payload['payment_status'] ?? '';

        if (empty($orderId)) {
            return ['success' => false, 'error' => 'Missing order_id'];
        }

        // Log raw callback
        $raw = json_encode($payload);
        $db  = getDB();

        // Find transaction
        $stmt = $db->prepare("SELECT * FROM transactions WHERE order_id = ? LIMIT 1");
        $stmt->execute([$orderId]);
        $transaction = $stmt->fetch();

        if (!$transaction) {
            return ['success' => false, 'error' => 'Transaction not found: ' . $orderId];
        }

        // Ignore PENDING callbacks
        if ($paymentStatus === 'PENDING') {
            $db->prepare("UPDATE transactions SET raw_callback = ? WHERE order_id = ?")->execute([$raw, $orderId]);
            return ['success' => true, 'message' => 'PENDING ignored'];
        }

        if ($paymentStatus === 'COMPLETED' || $paymentStatus === 'SUCCESS') {
            // Mark transaction completed
            $db->prepare("UPDATE transactions SET status = 'completed', raw_callback = ? WHERE order_id = ?")->execute([$raw, $orderId]);

            // Handle based on type
            if ($transaction['type'] === 'voucher_sale') {
                self::activateVoucher($transaction, $db);
            } elseif ($transaction['type'] === 'registration') {
                $db->prepare("UPDATE users SET registration_fee_paid = 1, status = 'active' WHERE id = ?")->execute([$transaction['user_id']]);
            } elseif ($transaction['type'] === 'subscription') {
                $expires = date('Y-m-d', strtotime('+1 month'));
                $db->prepare("UPDATE routers SET subscription_status = 'active', subscription_expires = ? WHERE id = ?")->execute([$expires, $transaction['router_id']]);
            }

            return ['success' => true, 'message' => 'Payment confirmed'];
        }

        if ($paymentStatus === 'FAILED' || $paymentStatus === 'CANCELLED') {
            $db->prepare("UPDATE transactions SET status = 'failed', raw_callback = ? WHERE order_id = ?")->execute([$raw, $orderId]);
            return ['success' => true, 'message' => 'Payment failed/cancelled recorded'];
        }

        return ['success' => true, 'message' => 'Status noted: ' . $paymentStatus];
    }

    private static function activateVoucher(array $transaction, PDO $db): void {
        if (empty($transaction['voucher_id'])) return;

        $stmt = $db->prepare("SELECT * FROM vouchers WHERE id = ? LIMIT 1");
        $stmt->execute([$transaction['voucher_id']]);
        $voucher = $stmt->fetch();
        if (!$voucher) return;

        // Get profile for duration
        $stmt = $db->prepare("SELECT * FROM hotspot_profiles WHERE id = ?");
        $stmt->execute([$voucher['profile_id']]);
        $profile = $stmt->fetch();

        $activatedAt = date('Y-m-d H:i:s');
        $expiresAt   = null;
        if ($profile) {
            $unit = $profile['duration_unit'];
            $val  = (int)$profile['duration_value'];
            $map  = ['minutes' => '+' . $val . ' minutes', 'hours' => '+' . $val . ' hours', 'days' => '+' . $val . ' days'];
            $expiresAt = date('Y-m-d H:i:s', strtotime($map[$unit] ?? '+1 day'));
        }

        $db->prepare("UPDATE vouchers SET status = 'sold', activated_at = ?, expires_at = ?, payment_method = 'palmpesa', transaction_id = ?, order_id = ? WHERE id = ?")
           ->execute([$activatedAt, $expiresAt, $transaction['transaction_id'], $transaction['order_id'], $transaction['voucher_id']]);

        // Send SMS confirmation
        if ($voucher['buyer_phone'] && $profile) {
            require_once __DIR__ . '/beem.php';
            $beem     = new BeemSMS();
            $duration = $profile['duration_value'] . ' ' . $profile['duration_unit'];
            $beem->sendPaymentConfirmation($voucher['buyer_phone'], $voucher['code'], (float)$transaction['amount'], $duration);
        }
    }
}

// ============================================================
// ZenoPay Payment Gateway
// ============================================================
class ZenoPay {

    private string $apiKey;
    private string $callbackUrl;
    private bool   $enabled;
    private string $apiUrl = 'https://api.zenopay.co.tz/payment/order';

    public function __construct() {
        $this->apiKey      = getSetting('zenopay_api_key');
        $this->callbackUrl = getSetting('zenopay_callback_url', APP_URL . '/api/callback_zenopay.php');
        $this->enabled     = getSetting('zenopay_enabled') === '1';
    }

    public function initiatePayment(array $params): array {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'ZenoPay is disabled in settings.'];
        }

        $transactionId = $params['transaction_id'] ?? 'KH' . time() . rand(100, 999);
        $phone         = formatPhone($params['phone']);

        $payload = [
            'amount'          => (int)$params['amount'],
            'buyer_email'     => $params['email']   ?? 'customer@kadili.net',
            'buyer_name'      => $params['name']    ?? 'Customer',
            'buyer_phone'     => $phone,
            'account_id'      => $this->apiKey,
            'order_id'        => $transactionId,
            'webhook_url'     => $this->callbackUrl,
        ];

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);

        if ($httpCode === 200 && isset($result['order_id'])) {
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO transactions (router_id, user_id, voucher_id, type, amount, gateway, phone, transaction_id, order_id, status) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $params['router_id']  ?? null,
                $params['user_id']    ?? null,
                $params['voucher_id'] ?? null,
                $params['type']       ?? 'voucher_sale',
                $params['amount'],
                'zenopay',
                $phone,
                $transactionId,
                $result['order_id'],
                'pending',
            ]);
            return ['success' => true, 'order_id' => $result['order_id'], 'transaction_id' => $transactionId, 'message' => 'Payment initiated.'];
        }

        return ['success' => false, 'error' => $result['message'] ?? 'ZenoPay initiation failed. HTTP ' . $httpCode];
    }
}
