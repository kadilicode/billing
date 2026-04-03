<?php
require_once '../../includes/config.php';
requireAdmin();
$pageTitle = 'SMS Logs';
$db = getDB();
$logs = $db->query("SELECT * FROM sms_logs ORDER BY created_at DESC LIMIT 300")->fetchAll();
require_once '../includes/header.php';
?>
<div class="card">
    <div class="card-header"><span class="card-title">SMS Logs (<?= count($logs) ?>)</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Recipient</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--muted)">No SMS logs yet.</td></tr>
                <?php else: foreach ($logs as $l): ?>
                <tr>
                    <td style="font-size:11px;color:var(--muted)"><?= date('d M H:i', strtotime($l['created_at'])) ?></td>
                    <td style="font-size:12px"><?= sanitize($l['recipient']) ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($l['type']) ?></span></td>
                    <td style="font-size:12px;max-width:300px"><?= sanitize(substr($l['message'],0,80)) ?>...</td>
                    <td><span class="badge badge-<?= $l['status']==='sent'?'success':'danger' ?>"><?= ucfirst($l['status']) ?></span></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
