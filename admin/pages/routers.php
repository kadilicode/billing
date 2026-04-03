<?php
require_once '../../includes/config.php';
requireLogin();
$pageTitle = 'My Routers';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$isAdmin   = $_SESSION['role'] === 'admin';

$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) { $error = 'Router name is required.'; }
        else {
            $db->prepare("INSERT INTO routers (user_id, name, ip_address, api_user, onboarding_step) VALUES (?,?,?,?,0)")
               ->execute([$userId, $name, '0.0.0.0', 'admin']);
            $newId = (int)$db->lastInsertId();
            redirect('onboarding.php?id=' . $newId);
        }
    }
    elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM routers WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
        $message = 'Router deleted.';
    }
}

$where   = $isAdmin ? '' : 'WHERE r.user_id = ' . $userId;
$routers = $db->query("SELECT r.*, u.name as owner FROM routers r LEFT JOIN users u ON r.user_id=u.id $where ORDER BY r.created_at DESC")->fetchAll();

require_once '../includes/header.php';
?>
<?php if ($message): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div><?php endif; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div></div>
    <button class="btn btn-primary" onclick="document.getElementById('addModal').style.display='flex'"><i class="fa fa-plus"></i> Add Router</button>
</div>

<!-- Add Modal -->
<div id="addModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:200;align-items:center;justify-content:center;padding:20px">
    <div style="background:#fff;border-radius:16px;padding:28px;width:100%;max-width:400px">
        <h3 style="font-size:17px;font-weight:800;margin-bottom:16px">Add New Router</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Router Name / Location *</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Mwanakwerekwe Hotspot" required>
            </div>
            <div style="display:flex;gap:10px">
                <button type="submit" class="btn btn-primary">Continue to Setup</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('addModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Routers (<?= count($routers) ?>)</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <?php if ($isAdmin): ?><th>Owner</th><?php endif; ?>
                        <th>Router Name</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Hotspot</th>
                        <th>Subscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($routers)): ?>
                <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">
                    <i class="fa fa-router" style="font-size:32px;opacity:.3;display:block;margin-bottom:8px"></i>
                    No routers yet. Add your first one!
                </td></tr>
                <?php else: foreach ($routers as $r): ?>
                <tr>
                    <?php if ($isAdmin): ?><td style="font-size:12px"><?= sanitize($r['owner'] ?? '—') ?></td><?php endif; ?>
                    <td>
                        <div style="font-weight:600"><?= sanitize($r['name']) ?></div>
                        <div style="font-size:11px;color:var(--muted)"><?= sanitize($r['identity'] ?? '') ?></div>
                    </td>
                    <td style="font-family:monospace;font-size:13px"><?= sanitize($r['ip_address']) ?></td>
                    <td>
                        <span class="badge badge-<?= $r['status']==='online'?'success':($r['status']==='offline'?'danger':'warning') ?>">
                            <?= ucfirst($r['status']) ?>
                        </span>
                    </td>
                    <td><?= $r['hotspot_deployed'] ? '<span class="badge badge-success">Deployed</span>' : '<span class="badge badge-warning">Pending Setup</span>' ?></td>
                    <td>
                        <span class="badge badge-<?= $r['subscription_status']==='active'?'success':($r['subscription_status']==='trial'?'info':'danger') ?>">
                            <?= ucfirst($r['subscription_status']) ?>
                        </span>
                        <?php if ($r['subscription_expires']): ?>
                        <div style="font-size:10px;color:var(--muted)"><?= date('d M Y', strtotime($r['subscription_expires'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$r['hotspot_deployed']): ?>
                        <a href="onboarding.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm"><i class="fa fa-rocket"></i> Setup</a>
                        <?php else: ?>
                        <a href="router_detail.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm">Manage</a>
                        <?php endif; ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this router?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
