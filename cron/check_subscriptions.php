<?php
// Cron: Check subscription expirations and send SMS alerts
// Run daily at 8am: 0 8 * * * php /path/to/cron/check_subscriptions.php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/beem.php';

$db   = getDB();
$beem = new BeemSMS();

// Routers expiring in 3 days
$stmt = $db->query("SELECT r.*, u.name as owner_name, u.phone as owner_phone FROM routers r JOIN users u ON r.user_id=u.id WHERE r.subscription_status='active' AND r.subscription_expires BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY)");
$expiring = $stmt->fetchAll();

foreach ($expiring as $router) {
    if ($router['owner_phone']) {
        $beem->sendSubscriptionExpiry($router['owner_phone'], $router['owner_name'], $router['subscription_expires']);
        echo "SMS sent to {$router['owner_name']} for router {$router['name']}\n";
    }
}

// Expire overdue routers
$db->query("UPDATE routers SET subscription_status='expired' WHERE subscription_status='active' AND subscription_expires < CURDATE()");
echo "Subscription check complete.\n";
