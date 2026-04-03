<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Phone - Kadili Hotspot</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#1a6ef5;--success:#18b566;--border:#e5e9f2;--muted:#6b7a99;--text:#1a2340;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:linear-gradient(145deg,#0f1b35,#1a6ef5);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.box{background:#fff;border-radius:20px;padding:36px 32px;width:100%;max-width:420px;box-shadow:0 20px 60px rgba(0,0,0,.25);text-align:center;}
.icon{font-size:52px;margin-bottom:12px;}
h2{font-size:20px;font-weight:800;color:var(--text);margin-bottom:6px;}
p{color:var(--muted);font-size:13px;margin-bottom:20px;}
.form-control{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;font-family:inherit;outline:none;margin-bottom:12px;}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,110,245,.1);}
.otp-inputs{display:flex;gap:8px;justify-content:center;margin:14px 0;}
.otp-input{width:48px;height:54px;text-align:center;font-size:22px;font-weight:700;border:2px solid var(--border);border-radius:10px;font-family:monospace;outline:none;}
.otp-input:focus{border-color:var(--primary);}
.btn-full{width:100%;padding:12px;background:var(--primary);color:#fff;border:none;border-radius:9px;font-size:14px;font-weight:700;font-family:inherit;cursor:pointer;margin-bottom:8px;}
.btn-outline{width:100%;padding:11px;background:#fff;color:var(--primary);border:2px solid var(--primary);border-radius:9px;font-size:13px;font-weight:600;font-family:inherit;cursor:pointer;}
.alert{padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:12px;text-align:left;}
.alert-danger{background:#fde8e8;color:#801c1c;border:1px solid #f5b7b7;}
.alert-success{background:#e8f9f0;color:#125e36;border:1px solid #b7eacf;}
.alert-info{background:#e8f0fe;color:#1a3880;border:1px solid #b0c8f9;}
</style>
</head>
<body>
<?php
require_once 'includes/config.php';
require_once 'includes/beem.php';

$isReg  = isset($_GET['reg']);
$error  = '';
$success= '';

// Must be logged in OR have reg session
if (!isLoggedIn() && empty($_SESSION['reg_user_id'])) {
    redirect(APP_URL . '/login.php');
}

$userId = isLoggedIn() ? $_SESSION['user_id'] : $_SESSION['reg_user_id'];
$db     = getDB();
$stmt   = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user   = $stmt->fetch();

// AJAX send OTP
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    $otp    = new BeemOTP();
    $result = $otp->sendOTP($user['phone']);
    echo json_encode($result);
    exit;
}

// Handle verify
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['otp'] ?? '');
    if (empty($code)) { $error = 'Please enter the OTP code.'; }
    else {
        $otp    = new BeemOTP();
        $result = $otp->verifyOTP($user['phone'], $code);
        if ($result['success']) {
            if ($isReg) {
                redirect(APP_URL . '/pay_registration.php');
            } else {
                redirect(APP_URL . '/admin/pages/index.php');
            }
        } else {
            $error = $result['error'];
        }
    }
}
?>
<div class="box">
    <div class="icon">📱</div>
    <h2>Verify Your Phone</h2>
    <p>We'll send a 6-digit code to <strong><?= sanitize($user['phone'] ?? '') ?></strong></p>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
    <?php endif; ?>

    <div id="send-section">
        <button class="btn-full" onclick="sendOTP(this)">Send OTP Code</button>
    </div>

    <form method="POST" id="verify-form" style="display:none">
        <div class="alert alert-success" id="sent-msg">OTP sent! Check your SMS.</div>
        <div class="otp-inputs">
            <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,0)">
            <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,1)">
            <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,2)">
            <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,3)">
            <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,4)">
            <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,5)">
        </div>
        <input type="hidden" name="otp" id="otp-hidden">
        <button type="submit" class="btn-full" onclick="collectOtp()">Verify Phone Number</button>
        <button type="button" class="btn-outline" onclick="sendOTP()">Resend Code</button>
    </form>

    <?php if (!$isReg): ?>
    <p style="margin-top:14px"><a href="admin/pages/index.php" style="color:var(--primary);font-size:12px">Skip for now →</a></p>
    <?php endif; ?>
</div>
<script>
async function sendOTP(btn) {
    if (btn) btn.disabled = true;
    const res = await fetch('verify_otp.php?<?= $isReg?'reg=1&':'' ?>ajax=1');
    const data = await res.json();
    if (data.success) {
        document.getElementById('send-section').style.display = 'none';
        document.getElementById('verify-form').style.display  = 'block';
    } else {
        alert(data.error || 'Failed to send OTP.');
        if (btn) btn.disabled = false;
    }
}
function nextOtp(el, i) {
    el.value = el.value.slice(-1).replace(/\D/,'');
    if (el.value && i < 5) document.querySelectorAll('.otp-input')[i+1].focus();
}
function collectOtp() {
    document.getElementById('otp-hidden').value = Array.from(document.querySelectorAll('.otp-input')).map(i=>i.value).join('');
}
</script>
</body>
</html>
