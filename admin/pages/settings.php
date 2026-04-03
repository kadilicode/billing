<?php
require_once '../../includes/config.php';
requireAdmin();

$pageTitle = 'System Settings';
$message   = '';
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_payments') {
        $fields = ['palmpesa_enabled','palmpesa_api_token','palmpesa_callback_url','zenopay_enabled','zenopay_api_key','zenopay_callback_url'];
        foreach ($fields as $f) { setSetting($f, trim($_POST[$f] ?? '')); }
        $message = 'Payment settings saved.';
    }
    elseif ($action === 'save_beem_sms') {
        $fields = ['beem_sms_enabled','beem_sms_api_key','beem_sms_secret_key','beem_sms_sender_id'];
        foreach ($fields as $f) { setSetting($f, trim($_POST[$f] ?? '')); }
        $message = 'Beem SMS settings saved.';
    }
    elseif ($action === 'save_beem_otp') {
        $fields = ['beem_otp_enabled','beem_otp_api_key','beem_otp_secret_key','hotspot_otp_enabled'];
        foreach ($fields as $f) { setSetting($f, trim($_POST[$f] ?? '')); }
        $message = 'OTP settings saved.';
    }
    elseif ($action === 'save_billing') {
        $fields = ['registration_fee','monthly_fee','withdrawal_min','withdrawal_fee_percent'];
        foreach ($fields as $f) { setSetting($f, trim($_POST[$f] ?? '')); }
        $message = 'Billing settings saved.';
    }
    elseif ($action === 'save_general') {
        $fields = ['site_name','site_url','admin_email','admin_phone'];
        foreach ($fields as $f) { setSetting($f, trim($_POST[$f] ?? '')); }
        $message = 'General settings saved.';
    }
    elseif ($action === 'test_sms') {
        require_once '../../includes/beem.php';
        $beem   = new BeemSMS();
        $phone  = trim($_POST['test_phone'] ?? '');
        $result = $beem->send($phone, 'Test SMS from ' . APP_NAME . ' - System is working!', 'alert');
        $message = $result['success'] ? 'Test SMS sent to ' . $phone : 'SMS failed: ' . ($result['error'] ?? 'Unknown error');
        if (!$result['success']) $error = $message;
    }
}

require_once '../includes/header.php';
?>

<style>
.settings-tabs { display:flex;gap:4px;background:var(--bg);padding:6px;border-radius:10px;margin-bottom:24px;flex-wrap:wrap; }
.s-tab { padding:8px 18px;border-radius:7px;font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;border:none;background:none;font-family:inherit;transition:all .15s; }
.s-tab.active { background:#fff;color:var(--primary);box-shadow:0 1px 6px rgba(0,0,0,.08); }
.tab-panel { display:none; }
.tab-panel.active { display:block; }
.section-label { font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);font-weight:700;margin-bottom:14px;padding-bottom:6px;border-bottom:1px solid var(--border); }
.toggle-row { display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border); }
.toggle-row:last-child { border-bottom:none; }
.toggle-info strong { font-size:13.5px;display:block;margin-bottom:2px; }
.toggle-info span { font-size:12px;color:var(--muted); }
</style>

<?php if ($message && !$error): ?>
<div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div>
<?php endif; ?>

<div class="settings-tabs">
    <button class="s-tab active" onclick="switchTab('general',this)"><i class="fa fa-globe"></i> General</button>
    <button class="s-tab" onclick="switchTab('payments',this)"><i class="fa fa-credit-card"></i> Payments</button>
    <button class="s-tab" onclick="switchTab('sms',this)"><i class="fa fa-sms"></i> Bulk SMS</button>
    <button class="s-tab" onclick="switchTab('otp',this)"><i class="fa fa-shield-alt"></i> OTP / Security</button>
    <button class="s-tab" onclick="switchTab('billing',this)"><i class="fa fa-coins"></i> Billing Fees</button>
</div>

<!-- General Settings -->
<div id="tab-general" class="tab-panel active">
    <div class="card">
        <div class="card-header"><span class="card-title">General Settings</span></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="save_general">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Site Name</label>
                        <input type="text" name="site_name" class="form-control" value="<?= sanitize(getSetting('site_name','Kadili Hotspot')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Site URL</label>
                        <input type="url" name="site_url" class="form-control" value="<?= sanitize(getSetting('site_url',APP_URL)) ?>">
                    </div>
                    <div class="form-group">
                        <label>Admin Email</label>
                        <input type="email" name="admin_email" class="form-control" value="<?= sanitize(getSetting('admin_email','kadiliy17@gmail.com')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Admin Phone</label>
                        <input type="text" name="admin_phone" class="form-control" value="<?= sanitize(getSetting('admin_phone','0618240534')) ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save General Settings</button>
            </form>
        </div>
    </div>
</div>

<!-- Payment Settings -->
<div id="tab-payments" class="tab-panel">
    <div class="card">
        <div class="card-header"><span class="card-title">Payment Gateways</span></div>
        <div class="card-body">

            <!-- Feature Toggles -->
            <div class="section-label">Enable / Disable Gateways</div>
            <div>
                <div class="toggle-row">
                    <div class="toggle-info">
                        <strong>PalmPesa (STK Push)</strong>
                        <span>Tanzania mobile money via PalmPesa gateway</span>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" id="pp_toggle" <?= getSetting('palmpesa_enabled')==='1'?'checked':'' ?> onchange="document.getElementById('palmpesa_enabled_val').value=this.checked?'1':'0'">
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="toggle-row">
                    <div class="toggle-info">
                        <strong>ZenoPay</strong>
                        <span>Alternative mobile money gateway</span>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" id="zp_toggle" <?= getSetting('zenopay_enabled')==='1'?'checked':'' ?> onchange="document.getElementById('zenopay_enabled_val').value=this.checked?'1':'0'">
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <form method="POST" style="margin-top:20px">
                <input type="hidden" name="action" value="save_payments">
                <input type="hidden" name="palmpesa_enabled" id="palmpesa_enabled_val" value="<?= getSetting('palmpesa_enabled') ?>">
                <input type="hidden" name="zenopay_enabled" id="zenopay_enabled_val" value="<?= getSetting('zenopay_enabled') ?>">

                <div class="section-label">PalmPesa Configuration</div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>PalmPesa API Token</label>
                        <input type="text" name="palmpesa_api_token" class="form-control" value="<?= sanitize(getSetting('palmpesa_api_token')) ?>" placeholder="Bearer token...">
                    </div>
                    <div class="form-group">
                        <label>Callback URL</label>
                        <input type="url" name="palmpesa_callback_url" class="form-control" value="<?= sanitize(getSetting('palmpesa_callback_url', APP_URL.'/api/callback_palmpesa.php')) ?>">
                    </div>
                </div>

                <div class="section-label">ZenoPay Configuration</div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>ZenoPay API Key</label>
                        <input type="text" name="zenopay_api_key" class="form-control" value="<?= sanitize(getSetting('zenopay_api_key')) ?>" placeholder="Account/API key...">
                    </div>
                    <div class="form-group">
                        <label>Callback URL</label>
                        <input type="url" name="zenopay_callback_url" class="form-control" value="<?= sanitize(getSetting('zenopay_callback_url', APP_URL.'/api/callback_zenopay.php')) ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Payment Settings</button>
            </form>
        </div>
    </div>
</div>

<!-- Bulk SMS Settings -->
<div id="tab-sms" class="tab-panel">
    <div class="card">
        <div class="card-header"><span class="card-title">Beem Africa - Bulk SMS</span></div>
        <div class="card-body">
            <div class="toggle-row" style="margin-bottom:20px">
                <div class="toggle-info">
                    <strong>Enable Bulk SMS</strong>
                    <span>Payment confirmations, alerts, announcements</span>
                </div>
                <label class="toggle">
                    <input type="checkbox" id="sms_toggle" <?= getSetting('beem_sms_enabled')==='1'?'checked':'' ?> onchange="document.getElementById('sms_enabled_val').value=this.checked?'1':'0'">
                    <span class="toggle-slider"></span>
                </label>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="save_beem_sms">
                <input type="hidden" name="beem_sms_enabled" id="sms_enabled_val" value="<?= getSetting('beem_sms_enabled') ?>">

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Beem SMS API Key</label>
                        <input type="text" name="beem_sms_api_key" class="form-control" value="<?= sanitize(getSetting('beem_sms_api_key')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Beem SMS Secret Key</label>
                        <input type="text" name="beem_sms_secret_key" class="form-control" value="<?= sanitize(getSetting('beem_sms_secret_key')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Sender ID <small style="color:var(--muted)">(max 11 chars)</small></label>
                        <input type="text" name="beem_sms_sender_id" class="form-control" maxlength="11" value="<?= sanitize(getSetting('beem_sms_sender_id','KadiliNet')) ?>">
                    </div>
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save SMS Settings</button>
                </div>
            </form>

            <!-- Test SMS -->
            <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border)">
                <div class="section-label">Test SMS</div>
                <form method="POST" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
                    <input type="hidden" name="action" value="test_sms">
                    <div class="form-group" style="margin:0;flex:1;min-width:200px">
                        <label>Send Test SMS to</label>
                        <input type="text" name="test_phone" class="form-control" placeholder="0618240534">
                    </div>
                    <button type="submit" class="btn btn-outline"><i class="fa fa-paper-plane"></i> Send Test</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- OTP Settings -->
<div id="tab-otp" class="tab-panel">
    <div class="card">
        <div class="card-header"><span class="card-title">OTP / Security Settings</span></div>
        <div class="card-body">

            <div>
                <div class="toggle-row">
                    <div class="toggle-info">
                        <strong>Enable OTP Phone Verification</strong>
                        <span>Require OTP for new reseller registrations</span>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" id="otp_toggle" <?= getSetting('beem_otp_enabled')==='1'?'checked':'' ?> onchange="document.getElementById('otp_enabled_val').value=this.checked?'1':'0'">
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="toggle-row">
                    <div class="toggle-info">
                        <strong>Hotspot OTP Gate</strong>
                        <span>Require OTP before customers can purchase a voucher on captive portal</span>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" id="hspot_otp_toggle" <?= getSetting('hotspot_otp_enabled')==='1'?'checked':'' ?> onchange="document.getElementById('hspot_otp_val').value=this.checked?'1':'0'">
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <form method="POST" style="margin-top:20px">
                <input type="hidden" name="action" value="save_beem_otp">
                <input type="hidden" name="beem_otp_enabled" id="otp_enabled_val" value="<?= getSetting('beem_otp_enabled') ?>">
                <input type="hidden" name="hotspot_otp_enabled" id="hspot_otp_val" value="<?= getSetting('hotspot_otp_enabled') ?>">

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Beem OTP API Key</label>
                        <input type="text" name="beem_otp_api_key" class="form-control" value="<?= sanitize(getSetting('beem_otp_api_key')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Beem OTP Secret Key</label>
                        <input type="text" name="beem_otp_secret_key" class="form-control" value="<?= sanitize(getSetting('beem_otp_secret_key')) ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save OTP Settings</button>
            </form>
        </div>
    </div>
</div>

<!-- Billing Settings -->
<div id="tab-billing" class="tab-panel">
    <div class="card">
        <div class="card-header"><span class="card-title">Billing & Fee Settings</span></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="save_billing">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>Registration Fee (Tsh)</label>
                        <input type="number" name="registration_fee" class="form-control" value="<?= getSetting('registration_fee','150000') ?>">
                        <small style="color:var(--muted);font-size:11px">One-time fee for new resellers</small>
                    </div>
                    <div class="form-group">
                        <label>Monthly Subscription (Tsh)</label>
                        <input type="number" name="monthly_fee" class="form-control" value="<?= getSetting('monthly_fee','12000') ?>">
                        <small style="color:var(--muted);font-size:11px">Per router per month</small>
                    </div>
                    <div class="form-group">
                        <label>Minimum Withdrawal (Tsh)</label>
                        <input type="number" name="withdrawal_min" class="form-control" value="<?= getSetting('withdrawal_min','33000') ?>">
                    </div>
                    <div class="form-group">
                        <label>Withdrawal Fee (%)</label>
                        <input type="number" name="withdrawal_fee_percent" class="form-control" value="<?= getSetting('withdrawal_fee_percent','10') ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Billing Settings</button>
            </form>
        </div>
    </div>
</div>

<script>
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.s-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>
