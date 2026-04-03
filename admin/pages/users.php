<?php
require_once '../../includes/config.php';
requireAdmin();
$pageTitle = 'All Users';
$db        = getDB();
$message   = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)$_POST['id'];
    if ($action === 'activate')   { $db->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$id]); $message='User activated.'; }
    elseif ($action === 'suspend'){ $db->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$id]); $message='User suspended.'; }
    elseif ($action === 'delete') { $db->prepare("DELETE FROM users WHERE id=? AND role='reseller'")->execute([$id]); $message='User deleted.'; }
}

$users = $db->query("SELECT u.*, (SELECT COUNT(*) FROM routers r WHERE r.user_id=u.id) as router_count FROM users u ORDER BY u.created_at DESC")->fetchAll();

require_once '../includes/header.php';
?>
<?php if ($message): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header"><span class="card-title">All Users (<?= count($users) ?>)</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Routers</th><th>Wallet</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td style="font-weight:600"><?= sanitize($u['name']) ?></td>
                    <td style="font-size:12px"><?= sanitize($u['email']) ?></td>
                    <td style="font-size:12px"><?= sanitize($u['phone']) ?></td>
                    <td><span class="badge badge-<?= $u['role']==='admin'?'danger':'info' ?>"><?= ucfirst($u['role']) ?></span></td>
                    <td style="text-align:center"><?= $u['router_count'] ?></td>
                    <td style="font-size:12px"><?= formatMoney((float)$u['wallet_balance']) ?></td>
                    <td><span class="badge badge-<?= $u['status']==='active'?'success':($u['status']==='inactive'?'warning':'danger') ?>"><?= ucfirst($u['status']) ?></span></td>
                    <td style="font-size:11px;color:var(--muted)"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <?php if ($u['status'] !== 'active'): ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="activate"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-success btn-sm">Activate</button>
                        </form>
                        <?php else: ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="suspend"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm">Suspend</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($u['role'] !== 'admin'): ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete user?')">
                            <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
