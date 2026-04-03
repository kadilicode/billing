<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Activate Account - Kadili Hotspot</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#1a6ef5;--success:#18b566;--border:#e5e9f2;--muted:#6b7a99;--text:#1a2340;--bg:#f4f6fb;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:linear-gradient(145deg,#0f1b35,#1a6ef5);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.box{background:#fff;border-radius:20px;padding:36px 32px;width:100%;max-width:460px;box-shadow:0 20px 60px rgba(0,0,0,.25);}
h2{font-size:20px;font-weight:800;color:var(--text);margin-bottom:6px;}
p{color:var(--muted);font-size:13px;margin-bottom:20px;}
.fee-summary{background:var(--bg);border-radius:12px;padding:18px;margin-bottom:20px;}
.fee-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);font-size:13.5px;}
.fee-row:last-child{border-bottom:none;font-weight:800;font-size:16px;color:var(--primary);}
.network-selector{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:14px;}
.net-btn{border:2px solid var(--border);border-radius:10px;padding:8px 4px;text-align:center;cursor:pointer;transition:all .15s;background:#fff;}
.net-btn:hover,.net-btn.active{border-color:var(--primary);background:#f0f5ff;}
.net-btn img{height:26px;object-fit:contain;display:block;margin:0 auto 3px;}
.net-btn span{font-size:10px;font-weight:600;color:var(--muted);display:block;}
.form-control{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;font-family:inherit;outline:none;margin-bottom:12px;}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,110,245,.1);}
.btn-full{width:100%;padding:13px;background:var(--primary);color:#fff;border:none;border-radius:9px;font-size:15px;font-weight:700;font-family:inherit;cursor:pointer;}
.alert{padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:12px;}
.alert-danger{background:#fde8e8;color:#801c1c;}
.alert-info{background:#e8f0fe;color:#1a3880;}
.alert-success{background:#e8f9f0;color:#125e36;}
.spinner{width:18px;height:18px;border:2px solid rgba(255,255,255,.3);border-top:2px solid #fff;border-radius:50%;animation:spin .8s linear infinite;display:inline-block;margin-left:6px;vertical-align:middle;}
@keyframes spin{to{transform:rotate(360deg)}}
</style>
</head>
<body>
<?php
require_once 'includes/config.php';
require_once 'includes/payments.php';

// Must have reg session or be logged in
$userId = $_SESSION['reg_user_id'] ?? ($_SESSION['user_id'] ?? null);
if (!$userId) { redirect(APP_URL . '/login.php'); }

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) { redirect(APP_URL . '/login.php'); }

// If already paid
if ($user['registration_fee_paid'] && $user['status'] === 'active') {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name']    = $user['name'];
    $_SESSION['email']   = $user['email'];
    $_SESSION['role']    = $user['role'];
    redirect(APP_URL . '/admin/pages/index.php');
}

$regFee     = (float)getSetting('registration_fee','150000');
$monthlyFee = (float)getSetting('monthly_fee','12000');
$waive      = $_SESSION['reg_waive'] ?? ($user['promo_code_used'] ? true : false);
if ($waive) $regFee = 0;
$totalDue   = $regFee + $monthlyFee;

// Handle AJAX payment
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    $phone   = trim($_POST['phone'] ?? $user['phone']);
    $gateway = $_POST['gateway'] ?? 'palmpesa';

    if ($totalDue <= 0) {
        // Free — just activate
        $db->prepare("UPDATE users SET registration_fee_paid=1, status='active', subscription_expires=? WHERE id=?")->execute([date('Y-m-d', strtotime('+1 month')), $userId]);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        echo json_encode(['success'=>true,'free'=>true]);
        exit;
    }

    $payParams = [
        'user_id' => $userId,
        'type'    => 'registration',
        'name'    => $user['name'],
        'email'   => $user['email'],
        'phone'   => $phone,
        'amount'  => $totalDue,
    ];

    $palm   = new PalmPesa();
    $result = $palm->initiatePayment($payParams);
    echo json_encode($result);
    exit;
}

// Poll payment status
if (isset($_GET['poll'])) {
    header('Content-Type: application/json');
    $orderId = trim($_POST['order_id'] ?? '');
    $stmt    = $db->prepare("SELECT status FROM transactions WHERE order_id = ? LIMIT 1");
    $stmt->execute([$orderId]);
    $tx = $stmt->fetch();
    if ($tx && $tx['status'] === 'completed') {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        unset($_SESSION['reg_user_id'], $_SESSION['reg_waive'], $_SESSION['reg_fee'], $_SESSION['reg_monthly']);
        echo json_encode(['paid'=>true]);
    } else {
        echo json_encode(['paid'=>false]);
    }
    exit;
}
?>
<div class="box">
    <h2>Activate Your Account</h2>
    <p>Complete the activation payment to start using Kadili Hotspot.</p>

    <div id="main-alert"></div>

    <div class="fee-summary">
        <div class="fee-row">
            <span>Registration Fee</span>
            <span><?= $waive ? '<span style="color:#18b566">FREE (promo applied)</span>' : formatMoney($regFee) ?></span>
        </div>
        <div class="fee-row">
            <span>First Month Subscription</span>
            <span><?= formatMoney($monthlyFee) ?></span>
        </div>
        <div class="fee-row">
            <span>Total Due Today</span>
            <span><?= formatMoney($totalDue) ?></span>
        </div>
    </div>

    <?php if ($totalDue > 0): ?>
    <div style="font-size:12.5px;font-weight:600;color:var(--text);margin-bottom:8px">Select Payment Network:</div>
    <div class="network-selector">
        <div class="net-btn active" onclick="selectNet(this)">
            <img src="https://i.ibb.co/5Xmzv2kq/M-pesa-logo-removebg-preview.webp" alt="M-Pesa" onerror="this.innerHTML='M-Pesa'"><span>M-Pesa</span>
        </div>
        <div class="net-btn" onclick="selectNet(this)">
            <img src="https://i.ibb.co/FLQ2MVxQ/mixx-logo-removebg-preview.webp" alt="Tigo" onerror="this.innerHTML='Tigo'"><span>Tigo Pesa</span>
        </div>
        <div class="net-btn" onclick="selectNet(this)">
            <img src="https://i.ibb.co/zVJrmYn1/images-removebg-preview.webp" alt="Airtel" onerror="this.innerHTML='Airtel'"><span>Airtel</span>
        </div>
        <div class="net-btn" onclick="selectNet(this)">
            <img src="https://i.ibb.co/S4mp6TbX/applications-system-removebg-preview.webp" alt="Halo" onerror="this.innerHTML='Halo'"><span>HaloPesa</span>
        </div>
    </div>
    <input type="tel" id="pay-phone" class="form-control" placeholder="Phone number e.g. 0712345678" value="<?= sanitize($user['phone'] ?? '') ?>">
    <button class="btn-full" id="payBtn" onclick="pay()">
        Pay <?= formatMoney($totalDue) ?> &amp; Activate Account
    </button>
    <?php else: ?>
    <button class="btn-full" onclick="activateFree()">Activate Free Account →</button>
    <?php endif; ?>
</div>

<script>
let orderId = null;
let polling = null;

function selectNet(el) {
    document.querySelectorAll('.net-btn').forEach(b=>b.classList.remove('active'));
    el.classList.add('active');
}

async function pay() {
    const phone = document.getElementById('pay-phone').value.trim();
    if (!phone) { setAlert('info','Please enter your phone number.'); return; }
    const btn = document.getElementById('payBtn');
    btn.disabled = true;
    btn.innerHTML = 'Processing... <span class="spinner"></span>';

    const body = new FormData();
    body.append('phone', phone);
    const res  = await fetch('pay_registration.php?ajax=1', {method:'POST', body});
    const data = await res.json();

    if (data.success) {
        orderId = data.order_id;
        setAlert('info','📲 Payment request sent! Accept it on your phone (' + phone + ').');
        btn.innerHTML = 'Waiting for payment... <span class="spinner"></span>';
        polling = setInterval(checkPayment, 5000);
    } else {
        btn.disabled = false;
        btn.innerHTML = 'Pay <?= formatMoney($totalDue) ?> & Activate';
        setAlert('danger', data.error || 'Payment failed. Try again.');
    }
}

async function activateFree() {
    const body = new FormData(); body.append('gateway','free');
    const res  = await fetch('pay_registration.php?ajax=1',{method:'POST',body});
    const data = await res.json();
    if (data.success) window.location.href = 'admin/pages/index.php';
}

async function checkPayment() {
    const body = new FormData(); body.append('order_id', orderId);
    const res  = await fetch('pay_registration.php?poll=1',{method:'POST',body});
    const data = await res.json();
    if (data.paid) {
        clearInterval(polling);
        setAlert('success','✅ Payment confirmed! Redirecting...');
        setTimeout(() => window.location.href = 'admin/pages/index.php', 2000);
    }
}

function setAlert(type, msg) {
    const map = {info:'alert-info',danger:'alert-danger',success:'alert-success'};
    document.getElementById('main-alert').innerHTML = '<div class="alert '+map[type]+'">'+msg+'</div>';
}
</script>
</body>
</html>
