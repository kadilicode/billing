<?php
require_once '../../includes/config.php';
requireLogin();
$pageTitle = 'My Wallet';
$db     = getDB();
$userId = $_SESSION['user_id'];
$user   = currentUser();

$txs = $db->prepare("SELECT * FROM transactions WHERE user_id = ? AND status = 'completed' ORDER BY created_at DESC LIMIT 100");
$txs->execute([$userId]);
$txs = $txs->fetchAll();

require_once '../includes/header.php';
?>
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa fa-wallet"></i></div>
        <div><div class="stat-label">Wallet Balance</div><div class="stat-value"><?= formatMoney((float)$user['wallet_balance']) ?></div><div class="stat-sub"><a href="withdraw.php">Withdraw funds</a></div></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Transaction History</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Type</th><th>Gateway</th><th>Amount</th></tr></thead>
                <tbody>
                <?php if (empty($txs)): ?>
                <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--muted)">No transactions yet.</td></tr>
                <?php else: foreach ($txs as $t): ?>
                <tr>
                    <td style="font-size:12px;color:var(--muted)"><?= date('d M Y H:i', strtotime($t['created_at'])) ?></td>
                    <td style="font-size:13px"><?= ucfirst(str_replace('_',' ',$t['type'])) ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($t['gateway']) ?></span></td>
                    <td style="font-weight:700;color:var(--success)">+<?= formatMoney((float)$t['amount']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
