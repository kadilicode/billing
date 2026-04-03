<?php
require_once '../../includes/config.php';
requireLogin();

$pageTitle = 'Dashboard';
$user      = currentUser();
$db        = getDB();
$userId    = $_SESSION['user_id'];
$isAdmin   = $_SESSION['role'] === 'admin';

// ─── Stats ───────────────────────────────────────────────
$where = $isAdmin ? '' : 'WHERE r.user_id = ' . $userId;

// Net sales today
$stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM transactions WHERE status='completed' AND type='voucher_sale' AND DATE(created_at)=CURDATE()" . ($isAdmin ? '' : ' AND user_id=' . $userId));
$stmt->execute();
$todaySales = (float)$stmt->fetchColumn();

// Net sales this month
$stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM transactions WHERE status='completed' AND type='voucher_sale' AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())" . ($isAdmin ? '' : ' AND user_id=' . $userId));
$stmt->execute();
$monthSales = (float)$stmt->fetchColumn();

// Active routers
$stmt = $db->prepare("SELECT COUNT(*) FROM routers WHERE status='online'" . ($isAdmin ? '' : ' AND user_id=' . $userId));
$stmt->execute();
$onlineRouters = (int)$stmt->fetchColumn();

// Total routers
$stmt = $db->prepare("SELECT COUNT(*) FROM routers" . ($isAdmin ? '' : ' WHERE user_id=' . $userId));
$stmt->execute();
$totalRouters = (int)$stmt->fetchColumn();

// Vouchers sold today
$stmt = $db->prepare("SELECT COUNT(*) FROM vouchers WHERE status='sold' AND DATE(activated_at)=CURDATE()" . ($isAdmin ? '' : ' AND router_id IN (SELECT id FROM routers WHERE user_id=' . $userId . ')'));
$stmt->execute();
$vouchersSold = (int)$stmt->fetchColumn();

// Active vouchers (currently connected)
$stmt = $db->prepare("SELECT COUNT(*) FROM vouchers WHERE status='active'" . ($isAdmin ? '' : ' AND router_id IN (SELECT id FROM routers WHERE user_id=' . $userId . ')'));
$stmt->execute();
$activeVouchers = (int)$stmt->fetchColumn();

// Admin: total resellers
$totalResellers = 0;
if ($isAdmin) {
    $totalResellers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='reseller'")->fetchColumn();
}

// Recent transactions
$tStmt = $db->prepare("SELECT t.*, r.name as router_name FROM transactions t LEFT JOIN routers r ON t.router_id=r.id" . ($isAdmin ? '' : ' WHERE t.user_id=' . $userId) . " ORDER BY t.created_at DESC LIMIT 8");
$tStmt->execute();
$recentTx = $tStmt->fetchAll();

// Routers list
$rStmt = $db->prepare("SELECT * FROM routers" . ($isAdmin ? '' : ' WHERE user_id=' . $userId) . " ORDER BY status DESC, created_at DESC LIMIT 6");
$rStmt->execute();
$routers = $rStmt->fetchAll();

require_once '../includes/header.php';
?>

<?php if (!$user['otp_verified']): ?>
<div class="alert alert-warning">
    <i class="fa fa-shield-alt"></i>
    <div>Your phone number is not verified. <a href="../verify_otp.php" style="font-weight:700">Verify now</a> to unlock all features.</div>
</div>
<?php endif; ?>

<?php if (!$user['registration_fee_paid'] && $user['role'] === 'reseller'): ?>
<div class="alert alert-danger">
    <i class="fa fa-exclamation-circle"></i>
    <div>Your account is inactive. <a href="../pay_registration.php" style="font-weight:700">Pay registration fee (Tsh 150,000)</a> to activate your account.</div>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa fa-chart-line"></i></div>
        <div>
            <div class="stat-label">Today's Sales</div>
            <div class="stat-value"><?= formatMoney($todaySales) ?></div>
            <div class="stat-sub"><?= $vouchersSold ?> vouchers sold</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa fa-calendar-check"></i></div>
        <div>
            <div class="stat-label">Monthly Revenue</div>
            <div class="stat-value"><?= formatMoney($monthSales) ?></div>
            <div class="stat-sub">This month</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa fa-wifi"></i></div>
        <div>
            <div class="stat-label">Online Routers</div>
            <div class="stat-value"><?= $onlineRouters ?> / <?= $totalRouters ?></div>
            <div class="stat-sub">Active hotspots</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa fa-users"></i></div>
        <div>
            <div class="stat-label">Active Sessions</div>
            <div class="stat-value"><?= $activeVouchers ?></div>
            <div class="stat-sub">Live users now</div>
        </div>
    </div>
    <?php if ($isAdmin): ?>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa fa-store"></i></div>
        <div>
            <div class="stat-label">Total Resellers</div>
            <div class="stat-value"><?= $totalResellers ?></div>
            <div class="stat-sub">Registered agents</div>
        </div>
    </div>
    <?php else: ?>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa fa-wallet"></i></div>
        <div>
            <div class="stat-label">Wallet Balance</div>
            <div class="stat-value"><?= formatMoney((float)$user['wallet_balance']) ?></div>
            <div class="stat-sub"><a href="withdraw.php">Withdraw</a></div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px">

    <!-- Routers Status -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa fa-router" style="color:var(--primary);margin-right:6px"></i> Routers Status</span>
            <a href="routers.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding-top:12px">
            <?php if (empty($routers)): ?>
            <div style="text-align:center;padding:24px;color:var(--muted)">
                <i class="fa fa-router" style="font-size:32px;opacity:.3;margin-bottom:10px;display:block"></i>
                No routers yet. <a href="routers.php">Add your first router</a>
            </div>
            <?php else: ?>
            <?php foreach ($routers as $r): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
                <div style="display:flex;align-items:center;gap:10px">
                    <div style="width:10px;height:10px;border-radius:50%;background:<?= $r['status']==='online' ? 'var(--success)' : ($r['status']==='offline' ? 'var(--danger)' : 'var(--warning)') ?>"></div>
                    <div>
                        <div style="font-weight:600;font-size:13px"><?= sanitize($r['name']) ?></div>
                        <div style="font-size:11px;color:var(--muted)"><?= sanitize($r['ip_address']) ?> &bull; <?= $r['hotspot_deployed'] ? 'Deployed' : 'Setup pending' ?></div>
                    </div>
                </div>
                <div style="display:flex;gap:6px">
                    <?php if (!$r['hotspot_deployed']): ?>
                    <a href="onboarding.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">Setup</a>
                    <?php else: ?>
                    <a href="router_detail.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm">Manage</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
            <div style="margin-top:14px">
                <a href="routers.php?action=add" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Router</a>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa fa-receipt" style="color:var(--primary);margin-right:6px"></i> Recent Transactions</span>
            <a href="transactions.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding-top:12px">
            <?php if (empty($recentTx)): ?>
            <div style="text-align:center;padding:24px;color:var(--muted)">No transactions yet.</div>
            <?php else: ?>
            <?php foreach ($recentTx as $tx): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border)">
                <div>
                    <div style="font-size:13px;font-weight:600"><?= ucfirst(str_replace('_', ' ', $tx['type'])) ?></div>
                    <div style="font-size:11px;color:var(--muted)"><?= sanitize($tx['phone'] ?? '—') ?> &bull; <?= timeAgo($tx['created_at']) ?></div>
                </div>
                <div style="text-align:right">
                    <div style="font-weight:700;font-size:13px"><?= formatMoney((float)$tx['amount']) ?></div>
                    <span class="badge badge-<?= $tx['status']==='completed' ? 'success' : ($tx['status']==='pending' ? 'warning' : 'danger') ?>"><?= ucfirst($tx['status']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
