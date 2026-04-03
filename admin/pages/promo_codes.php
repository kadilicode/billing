<?php
require_once '../../includes/config.php';
requireAdmin();

$pageTitle = 'Promo Codes';
$db        = getDB();
$message   = '';
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $code     = strtoupper(trim($_POST['code']     ?? ''));
        $type     = $_POST['type']     ?? 'waive_registration';
        $value    = (float)($_POST['discount_value'] ?? 0);
        $maxUses  = (int)($_POST['max_uses']         ?? 1);
        $validFrom  = $_POST['valid_from']  ?: null;
        $validUntil = $_POST['valid_until'] ?: null;
        $notes    = trim($_POST['notes'] ?? '');

        if (empty($code)) { $error = 'Promo code is required.'; }
        else {
            try {
                $db->prepare("INSERT INTO promo_codes (code,type,discount_value,max_uses,valid_from,valid_until,notes) VALUES (?,?,?,?,?,?,?)")
                   ->execute([$code, $type, $value, $maxUses, $validFrom, $validUntil, $notes]);
                $message = 'Promo code "' . $code . '" created successfully.';
            } catch (PDOException $e) {
                $error = 'Code already exists. Please use a different code.';
            }
        }
    }
    elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE promo_codes SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        $message = 'Promo code status updated.';
    }
    elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM promo_codes WHERE id = ?")->execute([$id]);
        $message = 'Promo code deleted.';
    }
}

$codes = $db->query("SELECT p.*, (SELECT COUNT(*) FROM promo_code_usage u WHERE u.promo_code_id=p.id) as actual_uses FROM promo_codes ORDER BY created_at DESC")->fetchAll();

require_once '../includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div>
<?php endif; ?>

<!-- Create Promo Code -->
<div class="card" style="margin-bottom:24px">
    <div class="card-header"><span class="card-title"><i class="fa fa-plus" style="color:var(--primary);margin-right:6px"></i> Create Promo Code</span></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="form-row cols-3">
                <div class="form-group">
                    <label>Promo Code *</label>
                    <input type="text" name="code" class="form-control" placeholder="e.g. PARTNER2025" style="text-transform:uppercase">
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" class="form-control" id="promoType" onchange="updateValueField()">
                        <option value="waive_registration">Waive Registration Fee (Free)</option>
                        <option value="discount_percent">Percentage Discount (%)</option>
                        <option value="discount_fixed">Fixed Discount (Tsh)</option>
                    </select>
                </div>
                <div class="form-group" id="valueField" style="display:none">
                    <label>Discount Value</label>
                    <input type="number" name="discount_value" class="form-control" placeholder="0">
                </div>
            </div>
            <div class="form-row cols-3">
                <div class="form-group">
                    <label>Max Uses</label>
                    <input type="number" name="max_uses" class="form-control" value="1" min="1">
                </div>
                <div class="form-group">
                    <label>Valid From</label>
                    <input type="date" name="valid_from" class="form-control">
                </div>
                <div class="form-group">
                    <label>Valid Until</label>
                    <input type="date" name="valid_until" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <input type="text" name="notes" class="form-control" placeholder="Internal notes about this code...">
            </div>
            <div class="alert alert-info" style="margin-bottom:14px">
                <i class="fa fa-info-circle"></i>
                <div><strong>Waive Registration Fee:</strong> User with this code skips the Tsh 150,000 registration fee but still pays the Tsh 12,000 first-month subscription.</div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Create Promo Code</button>
        </form>
    </div>
</div>

<!-- Promo Codes List -->
<div class="card">
    <div class="card-header"><span class="card-title">All Promo Codes (<?= count($codes) ?>)</span></div>
    <div class="card-body" style="padding:0">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Usage</th>
                        <th>Valid Until</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($codes)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted)">No promo codes yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($codes as $code): ?>
                    <tr>
                        <td><code style="background:var(--bg);padding:3px 8px;border-radius:5px;font-weight:700;letter-spacing:.05em"><?= sanitize($code['code']) ?></code></td>
                        <td style="font-size:12px"><?= match($code['type']) {
                            'waive_registration' => '<span class="badge badge-info">Waive Reg. Fee</span>',
                            'discount_percent'   => '<span class="badge badge-warning">% Discount</span>',
                            'discount_fixed'     => '<span class="badge badge-warning">Fixed Discount</span>',
                            default => $code['type']
                        } ?></td>
                        <td><?= $code['type']==='waive_registration' ? 'Tsh 150,000 waived' : ($code['type']==='discount_percent' ? $code['discount_value'].'%' : formatMoney((float)$code['discount_value'])) ?></td>
                        <td><?= $code['actual_uses'] ?> / <?= $code['max_uses'] ?></td>
                        <td><?= $code['valid_until'] ? date('d M Y', strtotime($code['valid_until'])) : '—' ?></td>
                        <td><?= $code['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-muted">Inactive</span>' ?></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $code['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?= $code['is_active'] ? 'Disable' : 'Enable' ?></button>
                            </form>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this promo code?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $code['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function updateValueField() {
    const t = document.getElementById('promoType').value;
    document.getElementById('valueField').style.display = t !== 'waive_registration' ? 'block' : 'none';
}
</script>

<?php require_once '../includes/footer.php'; ?>
