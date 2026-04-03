<?php
require_once '../../includes/config.php';
requireLogin();
$pageTitle = 'Vouchers';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$isAdmin   = $_SESSION['role'] === 'admin';
$routerId  = (int)($_GET['router_id'] ?? 0);
$message   = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'generate') {
        $rId      = (int)$_POST['router_id'];
        $profId   = (int)$_POST['profile_id'];
        $qty      = min((int)$_POST['qty'], 100);
        for ($i = 0; $i < $qty; $i++) {
            $code = generateVoucherCode(8);
            $user = strtolower(generateVoucherCode(6));
            $pass = generateVoucherCode(8);
            $db->prepare("INSERT INTO vouchers (router_id,profile_id,code,username,password,status,type) VALUES (?,?,?,?,?,'unused','manual')")
               ->execute([$rId, $profId, $code, $user, $pass]);
        }
        $message = $qty . ' vouchers generated successfully.';
    }
    elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM vouchers WHERE id = ? AND status = 'unused'")->execute([$id]);
        $message = 'Voucher deleted.';
    }
}

// Routers for this user
$rWhere  = $isAdmin ? '' : 'WHERE user_id = ' . $userId;
$routers = $db->query("SELECT * FROM routers $rWhere ORDER BY name")->fetchAll();

// Profiles for selected router
$profiles = [];
if ($routerId) {
    $stmt = $db->prepare("SELECT * FROM hotspot_profiles WHERE router_id = ? AND is_active = 1 ORDER BY price");
    $stmt->execute([$routerId]);
    $profiles = $stmt->fetchAll();
}

// Vouchers
$vWhere = $routerId ? 'WHERE v.router_id = ' . $routerId : ($isAdmin ? '' : 'WHERE r.user_id = ' . $userId);
$vouchers = $db->query("SELECT v.*, p.display_name as plan_name, r.name as router_name FROM vouchers v LEFT JOIN hotspot_profiles p ON v.profile_id=p.id LEFT JOIN routers r ON v.router_id=r.id $vWhere ORDER BY v.created_at DESC LIMIT 200")->fetchAll();

require_once '../includes/header.php';
?>
<?php if ($message): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start">

<!-- Generate Form -->
<div class="card">
    <div class="card-header"><span class="card-title"><i class="fa fa-plus" style="color:var(--primary);margin-right:6px"></i> Generate Vouchers</span></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="generate">
            <div class="form-group">
                <label>Select Router</label>
                <select name="router_id" class="form-control" onchange="this.form.submit()" id="routerSel">
                    <option value="">-- Select --</option>
                    <?php foreach ($routers as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= $routerId==$r['id']?'selected':'' ?>><?= sanitize($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($routerId && !empty($profiles)): ?>
            <div class="form-group">
                <label>Plan / Profile</label>
                <select name="profile_id" class="form-control">
                    <?php foreach ($profiles as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= sanitize($p['display_name']) ?> — <?= formatMoney((float)$p['price']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Quantity (max 100)</label>
                <input type="number" name="qty" class="form-control" value="10" min="1" max="100">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%"><i class="fa fa-ticket-alt"></i> Generate</button>
            <?php elseif ($routerId): ?>
            <div class="alert alert-warning">No plans found for this router. <a href="router_detail.php?id=<?= $routerId ?>">Add plans first.</a></div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Vouchers Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Vouchers (<?= count($vouchers) ?>)</span>
        <?php if (!empty($vouchers)): ?>
        <button class="btn btn-outline btn-sm" onclick="printVouchers()"><i class="fa fa-print"></i> Print Unused</button>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Code</th><th>Plan</th><th>Router</th><th>Status</th><th>Buyer</th><th>Date</th><th></th></tr></thead>
                <tbody>
                <?php if (empty($vouchers)): ?>
                <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted)">No vouchers yet.</td></tr>
                <?php else: foreach ($vouchers as $v): ?>
                <tr>
                    <td><code style="background:var(--bg);padding:3px 8px;border-radius:5px;font-weight:700;letter-spacing:.05em"><?= sanitize($v['code']) ?></code></td>
                    <td style="font-size:12px"><?= sanitize($v['plan_name'] ?? '—') ?></td>
                    <td style="font-size:12px"><?= sanitize($v['router_name'] ?? '—') ?></td>
                    <td><span class="badge badge-<?= $v['status']==='sold'?'success':($v['status']==='unused'?'info':($v['status']==='active'?'warning':'muted')) ?>"><?= ucfirst($v['status']) ?></span></td>
                    <td style="font-size:12px"><?= sanitize($v['buyer_phone'] ?? '—') ?></td>
                    <td style="font-size:11px;color:var(--muted)"><?= date('d M H:i', strtotime($v['created_at'])) ?></td>
                    <td>
                        <?php if ($v['status'] === 'unused'): ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $v['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>

<!-- Print Template (hidden) -->
<div id="printArea" style="display:none">
    <style>
    .v-ticket{border:2px dashed #333;border-radius:8px;padding:12px;margin:8px;display:inline-block;width:200px;text-align:center;font-family:monospace;}
    .v-code{font-size:20px;font-weight:900;letter-spacing:.1em;margin:6px 0;}
    .v-plan{font-size:11px;color:#666;}
    </style>
    <?php foreach ($vouchers as $v): if ($v['status']==='unused'): ?>
    <div class="v-ticket">
        <div style="font-size:10px;font-weight:700">KADILI HOTSPOT</div>
        <div class="v-code"><?= sanitize($v['code']) ?></div>
        <div class="v-plan"><?= sanitize($v['plan_name'] ?? '') ?></div>
        <div style="font-size:9px;color:#999">Support: <?= getSetting('admin_phone','0618240534') ?></div>
    </div>
    <?php endif; endforeach; ?>
</div>

<script>
function printVouchers() {
    const content = document.getElementById('printArea').innerHTML;
    const w = window.open('','','width=800,height=600');
    w.document.write('<html><head><title>Vouchers</title></head><body>'+content+'</body></html>');
    w.document.close(); w.print();
}
document.getElementById('routerSel')?.addEventListener('change', function() {
    window.location.href = 'vouchers.php?router_id=' + this.value;
});
</script>
<?php require_once '../includes/footer.php'; ?>
