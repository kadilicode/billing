<?php
require_once '../../includes/config.php';
require_once '../../includes/beem.php';
requireAdmin();

$pageTitle = 'Announcements & Bulk SMS';
$db        = getDB();
$message   = '';
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $title   = trim($_POST['title']   ?? '');
    $msg     = trim($_POST['message'] ?? '');
    $target  = $_POST['target']   ?? 'all';
    $sendSms = isset($_POST['send_sms']) ? 1 : 0;

    if (empty($title) || empty($msg)) {
        $error = 'Title and message are required.';
    } else {
        $db->prepare("INSERT INTO announcements (title, message, target, send_sms, created_by) VALUES (?,?,?,?,?)")
           ->execute([$title, $msg, $target, $sendSms, $_SESSION['user_id']]);
        $annoId = (int)$db->lastInsertId();

        $smsSent = 0;
        if ($sendSms && getSetting('beem_sms_enabled') === '1') {
            // Fetch target phone numbers
            $where = $target === 'resellers' ? "WHERE role='reseller' AND status='active'" : ($target === 'admins' ? "WHERE role='admin'" : "WHERE status='active'");
            $phones = $db->query("SELECT phone FROM users $where")->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($phones)) {
                $beem   = new BeemSMS();
                $result = $beem->sendAnnouncement($phones, $title . ': ' . $msg);
                $smsSent = count($phones);
                $db->prepare("UPDATE announcements SET sms_sent_count = ? WHERE id = ?")->execute([$smsSent, $annoId]);
                $message = 'Announcement created. SMS sent to ' . $smsSent . ' recipients.';
            } else {
                $message = 'Announcement created. No active users found for SMS.';
            }
        } else {
            $message = 'Announcement created' . ($sendSms ? ' (SMS is disabled in settings).' : '.');
        }
    }
}

$announcements = $db->query("SELECT a.*, u.name as created_by_name FROM announcements a LEFT JOIN users u ON a.created_by=u.id ORDER BY a.created_at DESC LIMIT 50")->fetchAll();

require_once '../includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div>
<?php endif; ?>

<?php if (getSetting('beem_sms_enabled') !== '1'): ?>
<div class="alert alert-warning">
    <i class="fa fa-exclamation-triangle"></i>
    <div>Bulk SMS is currently <strong>disabled</strong>. <a href="settings.php">Enable it in Settings</a> to send SMS announcements.</div>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">

<!-- Create Announcement -->
<div class="card">
    <div class="card-header"><span class="card-title"><i class="fa fa-bullhorn" style="color:var(--primary);margin-right:6px"></i> New Announcement</span></div>
    <div class="card-body">
        <form method="POST">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" class="form-control" placeholder="Announcement title..." required>
            </div>
            <div class="form-group">
                <label>Message *</label>
                <textarea name="message" class="form-control" rows="5" placeholder="Write your announcement here..." required style="resize:vertical"></textarea>
                <small style="color:var(--muted);font-size:11px">Keep SMS messages under 160 characters for single-part delivery.</small>
            </div>
            <div class="form-group">
                <label>Target Audience</label>
                <select name="target" class="form-control">
                    <option value="all">All Active Users</option>
                    <option value="resellers">Resellers Only</option>
                    <option value="admins">Admins Only</option>
                </select>
            </div>
            <div class="toggle-wrap" style="margin-bottom:18px">
                <label class="toggle">
                    <input type="checkbox" name="send_sms" id="sendSmsCheck" <?= getSetting('beem_sms_enabled')==='1' ? '' : 'disabled' ?>>
                    <span class="toggle-slider"></span>
                </label>
                <div>
                    <strong style="font-size:13px">Send via SMS</strong>
                    <div style="font-size:11px;color:var(--muted)">Deliver this announcement as SMS to all target phones</div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i> Post Announcement</button>
        </form>
    </div>
</div>

<!-- SMS Balance & Info -->
<div>
    <div class="card" style="margin-bottom:20px">
        <div class="card-header"><span class="card-title"><i class="fa fa-sms" style="color:var(--primary);margin-right:6px"></i> SMS Balance</span></div>
        <div class="card-body" style="text-align:center;padding:24px">
            <?php
            if (getSetting('beem_sms_enabled') === '1') {
                $beem    = new BeemSMS();
                $balance = $beem->getBalance();
                echo '<div style="font-size:36px;font-weight:800;color:var(--primary)">' . ($balance['success'] ? number_format($balance['balance']) : '—') . '</div>';
                echo '<div style="color:var(--muted);font-size:13px;margin-top:4px">Credits remaining</div>';
            } else {
                echo '<div style="color:var(--muted)">SMS is disabled. <a href="settings.php">Enable in Settings</a></div>';
            }
            ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">User Count by Audience</span></div>
        <div class="card-body">
            <?php
            $allCount       = (int)$db->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
            $resellerCount  = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='reseller' AND status='active'")->fetchColumn();
            $adminCount     = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            ?>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:13px">All Active Users</span>
                    <span class="badge badge-info"><?= $allCount ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:13px">Resellers</span>
                    <span class="badge badge-info"><?= $resellerCount ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:13px">Admins</span>
                    <span class="badge badge-info"><?= $adminCount ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

</div>

<!-- Announcements History -->
<div class="card" style="margin-top:24px">
    <div class="card-header"><span class="card-title">Announcements History</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Title</th><th>Target</th><th>SMS Sent</th><th>By</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($announcements)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--muted)">No announcements yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($announcements as $a): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;font-size:13px"><?= sanitize($a['title']) ?></div>
                            <div style="font-size:11px;color:var(--muted)"><?= sanitize(substr($a['message'],0,80)) ?>...</div>
                        </td>
                        <td><span class="badge badge-muted"><?= ucfirst($a['target']) ?></span></td>
                        <td><?= $a['send_sms'] ? '<span class="badge badge-success">'.$a['sms_sent_count'].' sent</span>' : '<span class="badge badge-muted">No SMS</span>' ?></td>
                        <td style="font-size:12px"><?= sanitize($a['created_by_name'] ?? '—') ?></td>
                        <td style="font-size:12px;color:var(--muted)"><?= date('d M Y H:i', strtotime($a['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
