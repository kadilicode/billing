<?php
require_once '../../includes/config.php';
requireLogin();
$pageTitle = 'Withdraw Funds';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$user      = currentUser();
$message   = ''; $error = '';

$minWithdraw = (float)getSetting('withdrawal_min','33000');
$feePercent  = (float)getSetting('withdrawal_fee_percent','10');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)$_POST['amount'];
    $phone  = trim($_POST['phone'] ?? '');
    $method = $_POST['method'] ?? 'mpesa';

    if ($amount < $minWithdraw) { $error = 'Minimum withdrawal is ' . formatMoney($minWithdraw); }
    elseif ($amount > (float)$user['wallet_balance']) { $error = 'Insufficient wallet balance.'; }
    elseif (empty($phone)) { $error = 'Phone number is required.'; }
    else {
        $fee    = $amount * $feePercent / 100;
        $net    = $amount - $fee;
        $db->prepare("INSERT INTO withdrawals (user_id,amount,fee,net_amount,phone,method) VALUES (?,?,?,?,?,?)")
           ->execute([$userId, $amount, $fee, $net, formatPhone($phone), $method]);
        $db->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?")->execute([$amount, $userId]);
        $message = 'Withdrawal request submitted! You will receive ' . formatMoney($net) . ' after ' . $feePercent . '% fee.';
    }
}

$withdrawals = $db->prepare("SELECT * FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$withdrawals->execute([$userId]);
$withdrawals = $withdrawals->fetchAll();

require_once '../includes/header.php';
?>
<?php if ($message): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start">

<div class="card">
    <div class="card-header"><span class="card-title">Request Withdrawal</span></div>
    <div class="card-body">
        <div style="background:var(--bg);border-radius:10px;padding:14px;margin-bottom:16px;text-align:center">
            <div style="font-size:11px;color:var(--muted)">Available Balance</div>
            <div style="font-size:26px;font-weight:800;color:var(--success)"><?= formatMoney((float)$user['wallet_balance']) ?></div>
        </div>
        <div class="alert alert-info" style="font-size:12px">
            Minimum: <?= formatMoney($minWithdraw) ?> &bull; Fee: <?= $feePercent ?>% deducted
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Amount (Tsh)</label>
                <input type="number" name="amount" class="form-control" placeholder="e.g. 50000" min="<?= $minWithdraw ?>" required>
            </div>
            <div class="form-group">
                <label>Payment Method</label>
                <select name="method" class="form-control">
                    <option value="mpesa">M-Pesa</option>
                    <option value="tigopesa">Tigo Pesa</option>
                    <option value="airtel">Airtel Money</option>
                    <option value="halopesa">HaloPesa</option>
                </select>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%"><i class="fa fa-paper-plane"></i> Submit Request</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Withdrawal History</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Amount</th><th>Fee</th><th>Net</th><th>Phone</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($withdrawals)): ?>
                <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted)">No withdrawals yet.</td></tr>
                <?php else: foreach ($withdrawals as $w): ?>
                <tr>
                    <td style="font-size:11px;color:var(--muted)"><?= date('d M Y', strtotime($w['created_at'])) ?></td>
                    <td style="font-weight:600"><?= formatMoney((float)$w['amount']) ?></td>
                    <td style="font-size:12px;color:var(--danger)">-<?= formatMoney((float)$w['fee']) ?></td>
                    <td style="font-weight:700;color:var(--success)"><?= formatMoney((float)$w['net_amount']) ?></td>
                    <td style="font-size:12px"><?= sanitize($w['phone']) ?></td>
                    <td><span class="badge badge-<?= $w['status']==='paid'?'success':($w['status']==='pending'?'warning':($w['status']==='approved'?'info':'danger')) ?>"><?= ucfirst($w['status']) ?></span></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>
<?php require_once '../includes/footer.php'; ?>
