<?php
// ============================================================
// KADILI HOTSPOT - Beem Africa SMS & OTP Service
// ============================================================

require_once __DIR__ . '/config.php';

class BeemSMS {

    private string $apiKey;
    private string $secretKey;
    private string $senderId;
    private bool   $enabled;

    public function __construct() {
        $this->apiKey    = getSetting('beem_sms_api_key');
        $this->secretKey = getSetting('beem_sms_secret_key');
        $this->senderId  = getSetting('beem_sms_sender_id', 'KadiliNet');
        $this->enabled   = getSetting('beem_sms_enabled') === '1';
    }

    /**
     * Send SMS to one or more recipients
     * @param string|array $phones  Single phone or array of phones (Tanzania format 255...)
     * @param string       $message Message body
     * @param string       $type    Log type: payment|alert|announcement|report
     */
    public function send($phones, string $message, string $type = 'alert'): array {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'Bulk SMS is disabled in settings.'];
        }

        if (is_string($phones)) $phones = [$phones];

        $recipients = [];
        foreach ($phones as $i => $phone) {
            $recipients[] = [
                'recipient_id' => $i + 1,
                'dest_addr'    => formatPhone($phone),
            ];
        }

        $payload = [
            'source_addr'   => $this->senderId,
            'schedule_time' => '',
            'encoding'      => 0,
            'message'       => $message,
            'recipients'    => $recipients,
        ];

        $authHeader = 'Basic ' . base64_encode($this->apiKey . ':' . $this->secretKey);

        $ch = curl_init('https://apisms.beem.africa/v1/send');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $authHeader,
                'Content-Type: application/json',
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        $result = json_decode($response, true);

        // Log each recipient
        $db = getDB();
        foreach ($phones as $phone) {
            $status    = ($httpCode === 200 && !empty($result['successful'])) ? 'sent' : 'failed';
            $requestId = $result['request_id'] ?? null;
            $errMsg    = $error ?: ($result['message'] ?? null);
            $stmt = $db->prepare("INSERT INTO sms_logs (recipient, message, type, beem_request_id, status, error_message) VALUES (?,?,?,?,?,?)");
            $stmt->execute([formatPhone($phone), $message, $type, $requestId, $status, $status === 'failed' ? $errMsg : null]);
        }

        if ($httpCode === 200 && !empty($result['successful'])) {
            return ['success' => true, 'request_id' => $result['request_id'] ?? null, 'message' => 'SMS sent successfully.'];
        }

        return ['success' => false, 'error' => $result['message'] ?? 'SMS sending failed. HTTP ' . $httpCode, 'raw' => $result];
    }

    /**
     * Check Beem SMS balance
     */
    public function getBalance(): array {
        $authHeader = 'Basic ' . base64_encode($this->apiKey . ':' . $this->secretKey);

        $ch = curl_init('https://apisms.beem.africa/public/v1/vendors/balance');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: ' . $authHeader, 'Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 15,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);
        if ($httpCode === 200 && isset($result['data']['credit_balance'])) {
            return ['success' => true, 'balance' => $result['data']['credit_balance']];
        }
        return ['success' => false, 'balance' => 0, 'error' => 'Unable to fetch balance.'];
    }

    // ─── Pre-built message templates ─────────────────────────

    public function sendPaymentConfirmation(string $phone, string $voucherCode, float $amount, string $duration): array {
        $msg = "Kadili Hotspot: Payment of " . formatMoney($amount) . " received. Your voucher code is: $voucherCode. Valid for $duration. Enjoy your internet!";
        return $this->send($phone, $msg, 'payment');
    }

    public function sendLowBalanceAlert(string $phone, string $resellerName, float $balance): array {
        $msg = "Kadili Hotspot Alert: Dear $resellerName, your wallet balance is low (" . formatMoney($balance) . "). Please top up to continue selling vouchers. Contact: 0618240534";
        return $this->send($phone, $msg, 'alert');
    }

    public function sendSubscriptionExpiry(string $phone, string $name, string $expireDate): array {
        $msg = "Kadili Hotspot: Dear $name, your router subscription expires on $expireDate. Renew at Tsh 12,000/month to avoid service interruption. Contact: 0618240534";
        return $this->send($phone, $msg, 'alert');
    }

    public function sendDailySalesReport(string $phone, string $name, int $sales, float $revenue): array {
        $msg = "Kadili Hotspot Daily Report: Dear $name, today's sales: $sales vouchers sold, total revenue: " . formatMoney($revenue) . ". Have a great day!";
        return $this->send($phone, $msg, 'report');
    }

    public function sendAnnouncement(array $phones, string $message): array {
        return $this->send($phones, $message, 'announcement');
    }
}

// ============================================================
// Beem OTP Service
// ============================================================
class BeemOTP {

    private string $apiKey;
    private string $secretKey;
    private bool   $enabled;

    public function __construct() {
        $this->apiKey    = getSetting('beem_otp_api_key');
        $this->secretKey = getSetting('beem_otp_secret_key');
        $this->enabled   = getSetting('beem_otp_enabled') === '1';
    }

    /**
     * Send OTP via Beem to a phone number
     */
    public function sendOTP(string $phone): array {
        if (!$this->enabled) {
            // Fallback: generate local OTP
            return $this->generateLocalOTP($phone);
        }

        $formattedPhone = formatPhone($phone);
        $otp            = generateOTP(6);
        $expiresAt      = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        $payload = [
            'mobile'     => $formattedPhone,
            'source_addr'=> getSetting('beem_sms_sender_id', 'KadiliNet'),
            'message'    => "Your Kadili Hotspot verification code is: $otp. Valid for 5 minutes. Do not share this code.",
        ];

        $authHeader = 'Basic ' . base64_encode($this->apiKey . ':' . $this->secretKey);

        $ch = curl_init('https://apisms.beem.africa/v1/send');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'source_addr'   => getSetting('beem_sms_sender_id', 'KadiliNet'),
                'schedule_time' => '',
                'encoding'      => 0,
                'message'       => "Your Kadili Hotspot OTP is: $otp. Valid 5 mins.",
                'recipients'    => [['recipient_id' => 1, 'dest_addr' => $formattedPhone]],
            ]),
            CURLOPT_HTTPHEADER     => ['Authorization: ' . $authHeader, 'Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);

        // Store OTP in DB
        $db = getDB();
        $db->prepare("INSERT INTO otp_logs (phone, otp_code, beem_request_id, status, expires_at) VALUES (?,?,?,?,?)")
           ->execute([$formattedPhone, $otp, $result['request_id'] ?? null, 'sent', $expiresAt]);

        // Also store in user record if phone matches
        $db->prepare("UPDATE users SET otp_code = ?, otp_expires = ? WHERE phone = ? OR phone = ?")
           ->execute([$otp, $expiresAt, $phone, $formattedPhone]);

        if ($httpCode === 200) {
            return ['success' => true, 'message' => 'OTP sent to ' . $formattedPhone, 'otp' => $otp]; // remove otp in production
        }
        return ['success' => false, 'error' => 'Failed to send OTP. Please try again.'];
    }

    /**
     * Verify OTP against DB
     */
    public function verifyOTP(string $phone, string $otp): array {
        $formattedPhone = formatPhone($phone);
        $db = getDB();

        $stmt = $db->prepare("SELECT * FROM otp_logs WHERE phone = ? AND otp_code = ? AND status = 'sent' AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$formattedPhone, $otp]);
        $record = $stmt->fetch();

        if ($record) {
            $db->prepare("UPDATE otp_logs SET status = 'verified' WHERE id = ?")->execute([$record['id']]);
            $db->prepare("UPDATE users SET otp_verified = 1, otp_code = NULL, otp_expires = NULL WHERE phone = ? OR phone = ?")->execute([$phone, $formattedPhone]);
            return ['success' => true, 'message' => 'Phone verified successfully.'];
        }

        return ['success' => false, 'error' => 'Invalid or expired OTP. Please request a new one.'];
    }

    private function generateLocalOTP(string $phone): array {
        $otp       = generateOTP(6);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        $db        = getDB();
        $formatted = formatPhone($phone);

        $db->prepare("INSERT INTO otp_logs (phone, otp_code, status, expires_at) VALUES (?,?,?,?)")
           ->execute([$formatted, $otp, 'sent', $expiresAt]);
        $db->prepare("UPDATE users SET otp_code = ?, otp_expires = ? WHERE phone = ? OR phone = ?")
           ->execute([$otp, $expiresAt, $phone, $formatted]);

        return ['success' => true, 'message' => 'OTP generated (SMS disabled). Check admin logs.', 'otp' => $otp];
    }
}
