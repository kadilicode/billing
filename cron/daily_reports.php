<?php
// Cron: Send daily sales reports to resellers
// Run daily at 9pm: 0 21 * * * php /path/to/cron/daily_reports.php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/beem.php';

if (getSetting('beem_sms_enabled') !== '1') { echo "SMS disabled, skipping.\n"; exit; }

$db   = getDB();
$beem = new BeemSMS();

$resellers = $db->query("
    SELECT u.id, u.name, u.phone,
        (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.user_id=u.id AND DATE(t.created_at)=CURDATE() AND t.status='completed') as revenue,
        (SELECT COUNT(*) FROM transactions t WHERE t.user_id=u.id AND DATE(t.created_at)=CURDATE() AND t.status='completed') as sales_count
    FROM users u WHERE u.role='reseller' AND u.status='active'
")->fetchAll();

foreach ($resellers as $r) {
    if ($r['phone'] && ($r['sales_count'] > 0 || true)) {
        $beem->sendDailySalesReport($r['phone'], $r['name'], (int)$r['sales_count'], (float)$r['revenue']);
        echo "Report sent to {$r['name']}\n";
    }
}
echo "Daily reports complete.\n";
