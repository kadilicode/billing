<?php
require_once '../../includes/config.php';
requireAdmin();
$pageTitle = 'Withdrawal Requests';
$db        = getDB();
$message   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)$_POST['id'];
    $action = $_POST['action'] ?? '';
    $note   = trim($_POST['note'] ?? '');
    if ($action === 'approve') {
        $db->prepare("UPDATE withdrawals SET status='approved', admin_note=? WHERE id=?")->execute([$note,$id]);
        $message = 'Withdrawal approved.';
    } elseif ($action === 'paid') {
        $db->prepare("UPDATE withdrawals SET status='paid', admin_note=? WHERE id=?")->execute([$note,$id]);
        $message = 'Marked as paid.';
    } elseif ($action === 'reject') {
        // Refund wallet
        $w = $db->prepare("SELECT * FROM withdrawals WHERE id=?")->execute([$id])->fetch();
        if (!$w) { $stmt = $db->prepare("SELECT * FROM withdrawals WHERE id=?"); $stmt->execute([$id]); $w = $stmt->fetch(); }
        if ($w) { $db->prepare("UPDATE users SET wallet_balance=wallet_balance+? WHERE id=?")->execute([$w['amount'],$w['user_id']]); }
        $db->prepare("UPDATE withdrawals SET status='rejected', admin_note=? WHERE id=?")->execute([$note,$id]);
        $message = 'Withdrawal rejected and amount refunded.';
    }
}

$withdrawals = $db->query("SELECT w.*, u.name as user_name, u.email as user_email FROM withdrawals w LEFT JOIN users u ON w.user_id=u.id ORDER BY w.created_at DESC LIMIT 200")->fetchAll();

require_once '../includes/header.php';
?>
<?php if ($message): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>
<div class="card">
    <div class="card-header"><span class="card-title">Withdrawal Requests (<?= count($withdrawals) ?>)</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Reseller</th><th>Amount</th><th>Fee</th><th>Net</th><th>Phone/Method</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (empty($withdrawals)): ?>
                <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--muted)">No withdrawal requests.</td></tr>
                <?php else: foreach ($withdrawals as $w): ?>
                <tr>
                    <td style="font-size:11px;color:var(--muted)"><?= date('d M Y', strtotime($w['created_at'])) ?></td>
                    <td><div style="font-weight:600;font-size:13px"><?= sanitize($w['user_name']) ?></div><div style="font-size:11px;color:var(--muted)"><?= sanitize($w['user_email']) ?></div></td>
                    <td style="font-weight:700"><?= formatMoney((float)$w['amount']) ?></td>
                    <td style="color:var(--danger);font-size:12px">-<?= formatMoney((float)$w['fee']) ?></td>
                    <td style="font-weight:700;color:var(--success)"><?= formatMoney((float)$w['net_amount']) ?></td>
                    <td style="font-size:12px"><?= sanitize($w['phone']) ?><br><span class="badge badge-muted"><?= ucfirst($w['method']) ?></span></td>
                    <td><span class="badge badge-<?= $w['status']==='paid'?'success':($w['status']==='pending'?'warning':($w['status']==='approved'?'info':'danger')) ?>"><?= ucfirst($w['status']) ?></span></td>
                    <td>
                        <?php if ($w['status'] === 'pending'): ?>
                        <form method="POST" style="display:inline"><input type="hidden" name="id" value="<?= $w['id'] ?>"><input type="hidden" name="action" value="approve"><button type="submit" class="btn btn-success btn-sm">Approve</button></form>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Reject and refund?')"><input type="hidden" name="id" value="<?= $w['id'] ?>"><input type="hidden" name="action" value="reject"><button type="submit" class="btn btn-danger btn-sm">Reject</button></form>
                        <?php elseif ($w['status'] === 'approved'): ?>
                        <form method="POST" style="display:inline"><input type="hidden" name="id" value="<?= $w['id'] ?>"><input type="hidden" name="action" value="paid"><button type="submit" class="btn btn-primary btn-sm">Mark Paid</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
