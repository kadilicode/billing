<?php
require_once '../../includes/config.php';
requireLogin();
$pageTitle = 'Transactions';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$isAdmin   = $_SESSION['role'] === 'admin';

$where = $isAdmin ? '' : 'WHERE t.user_id = ' . $userId . ' OR t.router_id IN (SELECT id FROM routers WHERE user_id=' . $userId . ')';
$txs   = $db->query("SELECT t.*, r.name as router_name FROM transactions t LEFT JOIN routers r ON t.router_id=r.id $where ORDER BY t.created_at DESC LIMIT 300")->fetchAll();

$total = array_sum(array_column(array_filter($txs, fn($t) => $t['status']==='completed'), 'amount'));

require_once '../includes/header.php';
?>
<div style="display:flex;gap:16px;margin-bottom:20px;flex-wrap:wrap">
    <div class="stat-card" style="flex:1;min-width:160px">
        <div class="stat-icon green"><i class="fa fa-check-circle"></i></div>
        <div><div class="stat-label">Total Revenue</div><div class="stat-value"><?= formatMoney($total) ?></div></div>
    </div>
    <div class="stat-card" style="flex:1;min-width:160px">
        <div class="stat-icon blue"><i class="fa fa-receipt"></i></div>
        <div><div class="stat-label">Total Transactions</div><div class="stat-value"><?= count($txs) ?></div></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">All Transactions</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Type</th><th>Router</th><th>Phone</th><th>Gateway</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($txs)): ?>
                <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted)">No transactions yet.</td></tr>
                <?php else: foreach ($txs as $t): ?>
                <tr>
                    <td style="font-size:12px;color:var(--muted)"><?= date('d M Y H:i', strtotime($t['created_at'])) ?></td>
                    <td style="font-size:12px"><?= ucfirst(str_replace('_',' ',$t['type'])) ?></td>
                    <td style="font-size:12px"><?= sanitize($t['router_name'] ?? '—') ?></td>
                    <td style="font-size:12px"><?= sanitize($t['phone'] ?? '—') ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($t['gateway']) ?></span></td>
                    <td style="font-weight:700"><?= formatMoney((float)$t['amount']) ?></td>
                    <td><span class="badge badge-<?= $t['status']==='completed'?'success':($t['status']==='pending'?'warning':'danger') ?>"><?= ucfirst($t['status']) ?></span></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
