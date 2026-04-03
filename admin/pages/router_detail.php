<?php
require_once '../../includes/config.php';
require_once '../../includes/mikrotik.php';
requireLogin();
$pageTitle = 'Router Management';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$routerId  = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM routers WHERE id = ?");
$stmt->execute([$routerId]);
$router = $stmt->fetch();
if (!$router || ($router['user_id'] != $userId && $_SESSION['role'] !== 'admin')) { redirect('routers.php'); }

$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_plan') {
        $db->prepare("INSERT INTO hotspot_profiles (router_id,name,display_name,duration_value,duration_unit,price,speed_up,speed_down,shared_users) VALUES (?,?,?,?,?,?,?,?,?)")
           ->execute([$routerId, sanitize($_POST['name']), sanitize($_POST['display_name']), (int)$_POST['duration_value'], $_POST['duration_unit'], (float)$_POST['price'], $_POST['speed_up'], $_POST['speed_down'], (int)$_POST['shared_users']]);
        $message = 'Plan added.';
    }
    elseif ($action === 'delete_plan') {
        $db->prepare("DELETE FROM hotspot_profiles WHERE id = ? AND router_id = ?")->execute([(int)$_POST['plan_id'], $routerId]);
        $message = 'Plan deleted.';
    }
    elseif ($action === 'check_status') {
        $mik = new MikroTikService($router);
        $res = $mik->connect();
        $message = $res['success'] ? 'Router online: ' . $res['identity'] : 'Cannot connect: ' . $res['error'];
        if (!$res['success']) $error = $message;
    }
}

$plans    = $db->prepare("SELECT * FROM hotspot_profiles WHERE router_id = ? ORDER BY price");
$plans->execute([$routerId]);
$plans    = $plans->fetchAll();

$soldToday = (int)$db->prepare("SELECT COUNT(*) FROM vouchers WHERE router_id = ? AND DATE(activated_at) = CURDATE()")->execute([$routerId])->fetchColumn();

require_once '../includes/header.php';
?>
<?php if ($message && !$error): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div><?php endif; ?>

<!-- Router Info Bar -->
<div class="card" style="margin-bottom:20px">
    <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:16px 20px">
        <div style="display:flex;align-items:center;gap:14px">
            <div style="width:14px;height:14px;border-radius:50%;background:<?= $router['status']==='online'?'var(--success)':'var(--danger)' ?>;flex-shrink:0"></div>
            <div>
                <div style="font-weight:700;font-size:16px"><?= sanitize($router['name']) ?></div>
                <div style="font-size:12px;color:var(--muted)"><?= sanitize($router['ip_address']) ?> &bull; <?= sanitize($router['identity'] ?? 'Unknown device') ?></div>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <form method="POST" style="display:inline"><input type="hidden" name="action" value="check_status"><button type="submit" class="btn btn-outline btn-sm"><i class="fa fa-sync"></i> Test Connection</button></form>
            <a href="onboarding.php?id=<?= $routerId ?>" class="btn btn-outline btn-sm"><i class="fa fa-cog"></i> Re-configure</a>
            <a href="vouchers.php?router_id=<?= $routerId ?>" class="btn btn-primary btn-sm"><i class="fa fa-ticket-alt"></i> Vouchers</a>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">

<!-- Plans -->
<div>
    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><span class="card-title">Internet Plans</span></div>
        <div class="card-body" style="padding:0">
            <?php if (empty($plans)): ?>
            <div style="padding:20px;text-align:center;color:var(--muted)">No plans yet. Add one below.</div>
            <?php else: foreach ($plans as $p): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid var(--border)">
                <div>
                    <div style="font-weight:600;font-size:13px"><?= sanitize($p['display_name']) ?></div>
                    <div style="font-size:11px;color:var(--muted)"><?= $p['duration_value'].' '.$p['duration_unit'] ?> &bull; <?= $p['speed_down'] ?> down &bull; <?= $p['shared_users'] ?> user(s)</div>
                </div>
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-weight:800;color:var(--primary)"><?= formatMoney((float)$p['price']) ?></span>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete plan?')">
                        <input type="hidden" name="action" value="delete_plan">
                        <input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                    </form>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- Add Plan -->
    <div class="card">
        <div class="card-header"><span class="card-title"><i class="fa fa-plus" style="color:var(--primary);margin-right:6px"></i> Add Plan</span></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add_plan">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Display Name</label>
                        <input type="text" name="display_name" class="form-control" placeholder="1 Hour Package" required>
                    </div>
                    <div class="form-group">
                        <label>Profile Name (MikroTik)</label>
                        <input type="text" name="name" class="form-control" placeholder="1hr" required>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Duration</label>
                        <input type="number" name="duration_value" class="form-control" value="1" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select name="duration_unit" class="form-control">
                            <option value="hours">Hours</option>
                            <option value="minutes">Minutes</option>
                            <option value="days">Days</option>
                        </select>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Price (Tsh)</label>
                        <input type="number" name="price" class="form-control" placeholder="1000" required>
                    </div>
                    <div class="form-group">
                        <label>Speed (Down)</label>
                        <input type="text" name="speed_down" class="form-control" value="2M">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Speed (Up)</label>
                        <input type="text" name="speed_up" class="form-control" value="2M">
                    </div>
                    <div class="form-group">
                        <label>Shared Users</label>
                        <input type="number" name="shared_users" class="form-control" value="1" min="1">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%"><i class="fa fa-plus"></i> Add Plan</button>
            </form>
        </div>
    </div>
</div>

<!-- Stats & Info -->
<div>
    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><span class="card-title">Router Info</span></div>
        <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:12px;font-size:13px">
                <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">IP Address</span><code><?= sanitize($router['ip_address']) ?></code></div>
                <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Gateway IP</span><code><?= sanitize($router['gateway_ip'] ?? '—') ?></code></div>
                <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">DNS Name</span><code><?= sanitize($router['dns_name'] ?? '—') ?></code></div>
                <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Bridge</span><code><?= sanitize($router['bridge_name'] ?? '—') ?></code></div>
                <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Hotspot</span><?= $router['hotspot_deployed'] ? '<span class="badge badge-success">Deployed</span>' : '<span class="badge badge-warning">Not deployed</span>' ?></div>
                <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Last Seen</span><span><?= $router['last_seen'] ? timeAgo($router['last_seen']) : '—' ?></span></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Captive Portal Link</span></div>
        <div class="card-body">
            <p style="font-size:12.5px;color:var(--muted);margin-bottom:10px">Share this link so customers can buy vouchers:</p>
            <div style="background:var(--bg);padding:10px 14px;border-radius:8px;font-family:monospace;font-size:12px;word-break:break-all">
                <?= APP_URL ?>/captive/?r=<?= $routerId ?>
            </div>
            <div style="margin-top:10px;display:flex;gap:8px">
                <button class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText('<?= APP_URL ?>/captive/?r=<?= $routerId ?>').then(()=>alert('Copied!'))"><i class="fa fa-copy"></i> Copy</button>
            </div>
        </div>
    </div>
</div>

</div>
<?php require_once '../includes/footer.php'; ?>
