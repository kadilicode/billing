<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Dondolo WiFi - Buy Internet</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a6ef5;
            --accent:  #f04e23;
            --success: #18b566;
            --bg:      #f0f4ff;
            --card:    #ffffff;
            --text:    #1a2340;
            --muted:   #6b7a99;
        }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }

        .hero {
            background: linear-gradient(145deg, #0f1b35 0%, #1a6ef5 100%);
            padding: 28px 20px 48px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            background: rgba(255,255,255,.05);
            border-radius: 50%;
            top: -100px; right: -80px;
        }
        .hero-logo { height: 52px; margin-bottom: 12px; }
        .hero-title { color: #fff; font-size: 22px; font-weight: 800; margin-bottom: 6px; }
        .hero-sub { color: rgba(255,255,255,.65); font-size: 13.5px; }
        .signal-bars { display:inline-flex; gap:3px; align-items:flex-end; margin-bottom:12px; }
        .signal-bars span { background: rgba(255,255,255,.4); border-radius: 2px; width: 5px; animation: pulse 1.5s infinite; }
        .signal-bars span:nth-child(1) { height:8px; animation-delay:0s; }
        .signal-bars span:nth-child(2) { height:14px; animation-delay:.2s; background:rgba(255,255,255,.7); }
        .signal-bars span:nth-child(3) { height:20px; animation-delay:.4s; background:#fff; }
        .signal-bars span:nth-child(4) { height:26px; animation-delay:.6s; background:#fff; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.5} }

        .container { max-width: 480px; margin: -24px auto 0; padding: 0 16px 32px; position: relative; z-index: 1; }

        /* Network logos */
        .networks { background:var(--card); border-radius: 14px; padding: 14px 16px; box-shadow: 0 2px 20px rgba(26,46,89,.1); margin-bottom: 16px; display:flex; align-items:center; gap:14px; flex-wrap:wrap; justify-content:center; }
        .networks span { font-size:11px; color:var(--muted); font-weight:600; }
        .networks img { height: 28px; object-fit: contain; }

        /* Plans */
        .plans-title { font-size:14px;font-weight:700;margin-bottom:10px;color:var(--text); }
        .plan-card {
            background: var(--card);
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 10px;
            box-shadow: 0 2px 12px rgba(26,46,89,.07);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border: 2px solid transparent;
            cursor: pointer;
            transition: all .15s;
        }
        .plan-card:hover, .plan-card.selected { border-color: var(--primary); background: #f0f5ff; }
        .plan-card.popular { border-color: var(--accent); }
        .plan-badge { background:var(--accent); color:#fff; font-size:10px; font-weight:700; padding:2px 8px; border-radius:20px; }
        .plan-name { font-weight:700; font-size:15px; }
        .plan-desc { font-size:12px; color:var(--muted); margin-top:2px; }
        .plan-speed { font-size:11px; color:var(--primary); font-weight:600; }
        .plan-price { font-size:20px; font-weight:800; color:var(--primary); text-align:right; white-space:nowrap; }
        .plan-price small { font-size:11px; color:var(--muted); font-weight:400; display:block; }

        /* Forms */
        .form-card { background:var(--card); border-radius:14px; padding:18px; box-shadow:0 2px 12px rgba(26,46,89,.07); margin-top:16px; }
        .form-title { font-weight:700; font-size:14px; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
        .input-wrap { position:relative; margin-bottom:12px; }
        .input-wrap .flag { position:absolute; left:12px; top:50%; transform:translateY(-50%); font-size:13px; color:var(--muted); font-weight:600; }
        .form-input { width:100%; padding:12px 14px; border:1.5px solid #e5e9f2; border-radius:10px; font-size:14px; font-family:inherit; outline:none; color:var(--text); background:#fff; transition:border .15s; }
        .form-input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,110,245,.1); }
        .form-input.phone-input { padding-left:42px; }

        /* Network selector */
        .network-selector { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; margin-bottom:14px; }
        .net-btn { border:2px solid #e5e9f2; border-radius:10px; padding:8px 4px; text-align:center; cursor:pointer; transition:all .15s; background:#fff; }
        .net-btn:hover, .net-btn.active { border-color:var(--primary); background:#f0f5ff; }
        .net-btn img { height:28px; object-fit:contain; display:block; margin:0 auto 4px; }
        .net-btn span { font-size:10px; font-weight:600; color:var(--muted); display:block; }

        /* Buy button */
        .btn-buy {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary), #0e4fc9);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            margin-top: 14px;
            transition: all .15s;
            box-shadow: 0 4px 16px rgba(26,110,245,.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-buy:active { transform: scale(.98); }
        .btn-buy:disabled { opacity:.6; cursor:not-allowed; }

        /* Voucher login */
        .btn-secondary {
            width:100%; padding:13px; background:#fff; color:var(--primary); border:2px solid var(--primary);
            border-radius:12px; font-size:14px; font-weight:700; font-family:inherit; cursor:pointer; margin-top:8px;
        }

        /* OTP section */
        .otp-inputs { display:flex; gap:8px; justify-content:center; margin:16px 0; }
        .otp-input { width:46px; height:52px; text-align:center; font-size:22px; font-weight:700; border:2px solid #e5e9f2; border-radius:10px; font-family:'JetBrains Mono',monospace; outline:none; }
        .otp-input:focus { border-color:var(--primary); }

        /* Loading spinner */
        .spinner { width:20px; height:20px; border:2px solid rgba(255,255,255,.3); border-top:2px solid #fff; border-radius:50%; animation:spin .8s linear infinite; }
        @keyframes spin { to{ transform:rotate(360deg) } }

        /* Alerts */
        .alert { padding:12px 14px; border-radius:10px; font-size:13px; margin-bottom:12px; display:flex; align-items:flex-start; gap:8px; }
        .alert-success { background:#e8f9f0; color:#125e36; border:1px solid #b7eacf; }
        .alert-error { background:#fde8e8; color:#801c1c; border:1px solid #f5b7b7; }
        .alert-info { background:#e8f0fe; color:#1a3880; border:1px solid #b0c8f9; }

        /* Success screen */
        .success-screen { text-align:center; padding:32px 20px; }
        .success-icon { font-size:60px; margin-bottom:16px; }
        .voucher-code { background:#f0f5ff; border:2px dashed var(--primary); border-radius:12px; padding:16px; text-align:center; margin:16px 0; }
        .voucher-code .code { font-size:28px; font-weight:800; letter-spacing:.15em; color:var(--primary); font-family:monospace; }

        .step { display:none; }
        .step.active { display:block; }
        .footer-note { text-align:center; font-size:11px; color:var(--muted); margin-top:16px; padding: 0 8px; }
    </style>
</head>
<body>
<?php
require_once '../includes/config.php';
require_once '../includes/payments.php';
require_once '../includes/beem.php';

// Get router via 'r' param or referrer
$routerId = (int)($_GET['r'] ?? 0);
$db       = getDB();

$router   = null;
$profiles = [];

if ($routerId) {
    $stmt = $db->prepare("SELECT * FROM routers WHERE id = ? AND hotspot_deployed = 1");
    $stmt->execute([$routerId]);
    $router = $stmt->fetch();
}
if (!$router) {
    // Fallback: show generic page
    $router = ['id'=>0,'name'=>'Dondolo WiFi','dns_name'=>'wifi.kadili.net'];
}

$stmt = $db->prepare("SELECT * FROM hotspot_profiles WHERE router_id = ? AND is_active = 1 ORDER BY price ASC");
$stmt->execute([$routerId]);
$profiles = $stmt->fetchAll();

// Handle AJAX actions
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'send_otp') {
        $phone   = trim($_POST['phone'] ?? '');
        if (empty($phone)) { echo json_encode(['success'=>false,'error'=>'Phone is required.']); exit; }
        $otp = new BeemOTP();
        echo json_encode($otp->sendOTP($phone));
        exit;
    }

    if ($action === 'verify_otp') {
        $phone = trim($_POST['phone'] ?? '');
        $code  = trim($_POST['otp']   ?? '');
        $otp   = new BeemOTP();
        echo json_encode($otp->verifyOTP($phone, $code));
        exit;
    }

    if ($action === 'buy') {
        $profileId = (int)$_POST['profile_id'];
        $phone     = trim($_POST['phone'] ?? '');
        $name      = trim($_POST['name']  ?? 'Customer');
        $gateway   = $_POST['gateway'] ?? 'palmpesa';

        // Fetch profile
        $stmt = $db->prepare("SELECT * FROM hotspot_profiles WHERE id = ? AND router_id = ? AND is_active = 1");
        $stmt->execute([$profileId, $routerId]);
        $profile = $stmt->fetch();

        if (!$profile) { echo json_encode(['success'=>false,'error'=>'Selected plan not found.']); exit; }
        if (empty($phone)) { echo json_encode(['success'=>false,'error'=>'Phone number is required.']); exit; }

        // Check promo code
        $promoCode    = trim($_POST['promo_code'] ?? '');
        $finalAmount  = (float)$profile['price'];
        if ($promoCode) {
            $stmt = $db->prepare("SELECT * FROM promo_codes WHERE code = ? AND is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE()) AND used_count < max_uses");
            $stmt->execute([strtoupper($promoCode)]);
            $promo = $stmt->fetch();
            if ($promo) {
                if ($promo['type'] === 'discount_percent')  $finalAmount -= ($finalAmount * $promo['discount_value'] / 100);
                if ($promo['type'] === 'discount_fixed')    $finalAmount -= $promo['discount_value'];
                if ($finalAmount < 0) $finalAmount = 0;
            } else {
                echo json_encode(['success'=>false,'error'=>'Invalid or expired promo code.']); exit;
            }
        }

        // Generate voucher
        $code     = generateVoucherCode(8);
        $username = strtolower(generateVoucherCode(6));
        $password = generateVoucherCode(8);

        $db->prepare("INSERT INTO vouchers (router_id,profile_id,code,username,password,status,type,buyer_phone,buyer_name) VALUES (?,?,?,?,?,?,?,?,?)")
           ->execute([$routerId, $profileId, $code, $username, $password, 'unused', 'auto', formatPhone($phone), $name]);
        $voucherId = (int)$db->lastInsertId();

        if ($finalAmount <= 0) {
            // Free (promo)
            $db->prepare("UPDATE vouchers SET status='sold',activated_at=NOW(),payment_method='manual' WHERE id=?")->execute([$voucherId]);
            echo json_encode(['success'=>true,'type'=>'free','code'=>$code,'username'=>$username,'password'=>$password]);
            exit;
        }

        // Initiate payment
        $payParams = [
            'router_id'  => $routerId,
            'voucher_id' => $voucherId,
            'type'       => 'voucher_sale',
            'name'       => $name,
            'email'      => 'customer@kadili.net',
            'phone'      => $phone,
            'amount'     => $finalAmount,
        ];

        if ($gateway === 'zenopay') {
            $zeno   = new ZenoPay();
            $result = $zeno->initiatePayment($payParams);
        } else {
            $palm   = new PalmPesa();
            $result = $palm->initiatePayment($payParams);
        }

        if ($result['success']) {
            echo json_encode(['success'=>true,'type'=>'payment_initiated','order_id'=>$result['order_id'],'message'=>'Payment request sent to your phone. Please accept it.']);
        } else {
            $db->prepare("DELETE FROM vouchers WHERE id=?")->execute([$voucherId]);
            echo json_encode(['success'=>false,'error'=>$result['error']]);
        }
        exit;
    }

    if ($action === 'check_payment') {
        $orderId = trim($_POST['order_id'] ?? '');
        $stmt = $db->prepare("SELECT t.*, v.code, v.username, v.password FROM transactions t LEFT JOIN vouchers v ON t.voucher_id=v.id WHERE t.order_id=? LIMIT 1");
        $stmt->execute([$orderId]);
        $tx = $stmt->fetch();
        if ($tx && $tx['status'] === 'completed') {
            echo json_encode(['success'=>true,'paid'=>true,'code'=>$tx['code'],'username'=>$tx['username'],'password'=>$tx['password']]);
        } else {
            echo json_encode(['success'=>true,'paid'=>false]);
        }
        exit;
    }

    echo json_encode(['success'=>false,'error'=>'Unknown action']);
    exit;
}
?>

<!-- Hero -->
<div class="hero">
    <div class="signal-bars"><span></span><span></span><span></span><span></span></div>
    <img src="https://i.ibb.co/6JgKgFW1/grok-image-1771875696946-removebg-preview.webp" alt="Logo" class="hero-logo" onerror="this.style.display='none'">
    <div class="hero-title"><?= sanitize($router['name'] ?? 'Dondolo WiFi') ?></div>
    <div class="hero-sub">Fast, affordable internet — buy a plan to get online</div>
</div>

<div class="container">

    <!-- Accepted Networks -->
    <div class="networks">
        <span>We accept:</span>
        <img src="https://i.ibb.co/5Xmzv2kq/M-pesa-logo-removebg-preview.webp" alt="M-Pesa" onerror="this.style.display='none'">
        <img src="https://i.ibb.co/FLQ2MVxQ/mixx-logo-removebg-preview.webp" alt="Tigo Pesa" onerror="this.style.display='none'">
        <img src="https://i.ibb.co/zVJrmYn1/images-removebg-preview.webp" alt="Airtel Money" onerror="this.style.display='none'">
        <img src="https://i.ibb.co/S4mp6TbX/applications-system-removebg-preview.webp" alt="HaloPesa" onerror="this.style.display='none'">
    </div>

    <!-- Step 1: Choose Plan -->
    <div class="step active" id="step-plans">
        <div class="plans-title">Choose a Plan</div>

        <?php if (empty($profiles)): ?>
        <div class="alert alert-info">ℹ️ No plans are available on this hotspot right now. Please contact the operator.</div>
        <?php else: ?>
        <?php $i = 0; foreach ($profiles as $p): $i++; ?>
        <div class="plan-card <?= $i===2?'popular':'' ?>" onclick="selectPlan(<?= $p['id'] ?>, <?= $p['price'] ?>, this)">
            <input type="radio" name="plan" value="<?= $p['id'] ?>" style="display:none">
            <div>
                <div class="plan-name">
                    <?= sanitize($p['display_name']) ?>
                    <?php if ($i===2): ?><span class="plan-badge">POPULAR</span><?php endif; ?>
                </div>
                <div class="plan-desc"><?= $p['duration_value'].' '.$p['duration_unit'] ?></div>
                <div class="plan-speed">↑ <?= $p['speed_up'] ?> / ↓ <?= $p['speed_down'] ?></div>
            </div>
            <div class="plan-price">
                <?= formatMoney((float)$p['price']) ?>
                <small><?= $p['shared_users'] > 1 ? 'Up to '.$p['shared_users'].' devices' : '1 device' ?></small>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <button class="btn-buy" onclick="goToCheckout()" id="planNextBtn" disabled>
            <span>Buy Now — Connect!</span>
            <span>→</span>
        </button>
        <button class="btn-secondary" onclick="showVoucherLogin()">I have a voucher code</button>
    </div>

    <!-- Step 2: OTP Verification (if enabled) -->
    <div class="step" id="step-otp">
        <div class="form-card">
            <div class="form-title">📱 Phone Verification</div>
            <div id="otp-alert"></div>
            <div id="otp-phone-section">
                <p style="font-size:13px;color:var(--muted);margin-bottom:14px">Enter your phone number to receive a verification code.</p>
                <div class="input-wrap">
                    <span class="flag">🇹🇿</span>
                    <input type="tel" id="otp-phone" class="form-input phone-input" placeholder="07XX XXX XXX" maxlength="13">
                </div>
                <button class="btn-buy" onclick="sendOTP()"><span>Send OTP</span></button>
                <button class="btn-secondary" onclick="showStep('step-plans')">← Back</button>
            </div>
            <div id="otp-verify-section" style="display:none">
                <p style="font-size:13px;color:var(--muted);text-align:center;margin-bottom:8px">Enter the 6-digit code sent to <strong id="otp-sent-to"></strong></p>
                <div class="otp-inputs">
                    <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,0)">
                    <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,1)">
                    <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,2)">
                    <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,3)">
                    <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,4)">
                    <input type="number" maxlength="1" class="otp-input" oninput="nextOtp(this,5)">
                </div>
                <button class="btn-buy" onclick="verifyOTP()"><span>Verify & Continue</span></button>
                <button class="btn-secondary" onclick="resendOTP()">Resend Code</button>
            </div>
        </div>
    </div>

    <!-- Step 3: Checkout -->
    <div class="step" id="step-checkout">
        <div class="form-card">
            <div class="form-title">💳 Complete Payment</div>
            <div id="checkout-alert"></div>

            <div style="background:var(--bg);border-radius:10px;padding:12px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between">
                <div id="selected-plan-name" style="font-weight:700;font-size:14px"></div>
                <div id="selected-plan-price" style="font-weight:800;font-size:18px;color:var(--primary)"></div>
            </div>

            <input type="text" class="form-input" id="buyer-name" placeholder="Your name (optional)" style="margin-bottom:10px">

            <div class="input-wrap" style="margin-bottom:10px">
                <span class="flag">🇹🇿</span>
                <input type="tel" id="buyer-phone" class="form-input phone-input" placeholder="07XX XXX XXX" maxlength="13">
            </div>

            <input type="text" id="promo-code-input" class="form-input" placeholder="Promo code (optional)" style="margin-bottom:10px;text-transform:uppercase">

            <div style="font-size:12.5px;font-weight:600;color:var(--text);margin-bottom:8px">Select Payment Network:</div>
            <div class="network-selector">
                <div class="net-btn active" onclick="selectNetwork('mpesa',this)">
                    <img src="https://i.ibb.co/5Xmzv2kq/M-pesa-logo-removebg-preview.webp" alt="M-Pesa" onerror="this.innerHTML='M-Pesa'">
                    <span>M-Pesa</span>
                </div>
                <div class="net-btn" onclick="selectNetwork('tigopesa',this)">
                    <img src="https://i.ibb.co/FLQ2MVxQ/mixx-logo-removebg-preview.webp" alt="Tigo" onerror="this.innerHTML='Tigo'">
                    <span>Tigo Pesa</span>
                </div>
                <div class="net-btn" onclick="selectNetwork('airtel',this)">
                    <img src="https://i.ibb.co/zVJrmYn1/images-removebg-preview.webp" alt="Airtel" onerror="this.innerHTML='Airtel'">
                    <span>Airtel</span>
                </div>
                <div class="net-btn" onclick="selectNetwork('halopesa',this)">
                    <img src="https://i.ibb.co/S4mp6TbX/applications-system-removebg-preview.webp" alt="Halo" onerror="this.innerHTML='Halo'">
                    <span>HaloPesa</span>
                </div>
            </div>

            <button class="btn-buy" id="payBtn" onclick="initiatePayment()">
                <span id="pay-btn-text">Pay & Get Access</span>
                <div class="spinner" id="pay-spinner" style="display:none"></div>
            </button>
            <button class="btn-secondary" onclick="showStep('step-plans')">← Change Plan</button>
        </div>
    </div>

    <!-- Step 4: Waiting for Payment -->
    <div class="step" id="step-waiting">
        <div class="form-card" style="text-align:center;padding:32px">
            <div style="font-size:48px;margin-bottom:16px">📲</div>
            <h3 style="font-weight:800;margin-bottom:8px">Check Your Phone!</h3>
            <p style="color:var(--muted);font-size:13.5px;margin-bottom:20px">A payment request was sent to <strong id="waiting-phone"></strong>.<br>Accept it on your phone to complete.</p>
            <div class="alert alert-info" id="waiting-status">⏳ Waiting for payment confirmation...</div>
            <button class="btn-secondary" onclick="showStep('step-checkout')">← Try Again</button>
        </div>
    </div>

    <!-- Step 5: Success -->
    <div class="step" id="step-success">
        <div class="form-card success-screen">
            <div class="success-icon">🎉</div>
            <h2 style="font-weight:800;font-size:22px;margin-bottom:6px">You're Connected!</h2>
            <p style="color:var(--muted);font-size:13.5px;margin-bottom:16px">Payment confirmed. Use the code below to log in.</p>
            <div class="voucher-code">
                <div style="font-size:11px;color:var(--muted);margin-bottom:6px">YOUR VOUCHER CODE</div>
                <div class="code" id="success-code">—</div>
            </div>
            <div style="font-size:12px;color:var(--muted)">An SMS with the code was sent to your phone.</div>
            <button class="btn-buy" style="margin-top:16px" onclick="loginWithCode()">Login to Internet →</button>
        </div>
    </div>

    <!-- Voucher Login -->
    <div class="step" id="step-voucher">
        <div class="form-card">
            <div class="form-title">🎫 Enter Voucher Code</div>
            <input type="text" id="voucher-input" class="form-input" placeholder="e.g. ABCD1234" style="margin-bottom:12px;text-transform:uppercase;letter-spacing:.1em;font-size:18px;font-weight:700;text-align:center">
            <button class="btn-buy" onclick="loginWithVoucher()">Connect Now →</button>
            <button class="btn-secondary" onclick="showStep('step-plans')">← Buy a Plan</button>
        </div>
    </div>

    <div class="footer-note">
        Powered by <?= sanitize(getSetting('site_name','Kadili Hotspot')) ?> &bull;
        Support: <?= sanitize(getSetting('admin_phone','0618240534')) ?>
    </div>
</div>

<script>
const AJAX_URL   = '?r=<?= $routerId ?>&ajax=1';
const OTP_ENABLED = <?= getSetting('hotspot_otp_enabled')==='1' ? 'true' : 'false' ?>;

let selectedPlanId    = null;
let selectedPlanPrice = 0;
let selectedPlanName  = '';
let selectedGateway   = 'palmpesa';
let currentOrderId    = null;
let paymentPollTimer  = null;

function showStep(id) {
    document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    window.scrollTo(0,0);
}

function selectPlan(id, price, el) {
    document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    selectedPlanId    = id;
    selectedPlanPrice = price;
    selectedPlanName  = el.querySelector('.plan-name').textContent.trim();
    document.getElementById('planNextBtn').disabled = false;
    document.getElementById('planNextBtn').innerHTML = '<span>Buy ' + selectedPlanName + ' — ' + el.querySelector('.plan-price').childNodes[0].textContent.trim() + '</span><span>→</span>';
}

function goToCheckout() {
    if (!selectedPlanId) return;
    document.getElementById('selected-plan-name').textContent  = selectedPlanName;
    document.getElementById('selected-plan-price').textContent = formatPrice(selectedPlanPrice);
    if (OTP_ENABLED) { showStep('step-otp'); } else { showStep('step-checkout'); }
}

function formatPrice(p) {
    return 'Tsh ' + Number(p).toLocaleString();
}

function selectNetwork(net, el) {
    document.querySelectorAll('.net-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    selectedGateway = (net === 'mpesa' || net === 'tigopesa' || net === 'airtel' || net === 'halopesa') ? 'palmpesa' : 'zenopay';
}

// ─── OTP ─────────────────────────────────────────────────
async function sendOTP() {
    const phone = document.getElementById('otp-phone').value.trim();
    if (!phone) { setAlert('otp-alert','error','Please enter your phone number.'); return; }
    setAlert('otp-alert','info','⏳ Sending OTP...');
    const res = await post(AJAX_URL, {action:'send_otp', phone});
    if (res.success) {
        document.getElementById('otp-sent-to').textContent    = phone;
        document.getElementById('otp-phone-section').style.display = 'none';
        document.getElementById('otp-verify-section').style.display = 'block';
        setAlert('otp-alert','success','OTP sent! Check your SMS.');
    } else {
        setAlert('otp-alert','error', res.error || 'Failed to send OTP.');
    }
}

async function verifyOTP() {
    const phone = document.getElementById('otp-phone').value.trim();
    const otp   = Array.from(document.querySelectorAll('.otp-input')).map(i=>i.value).join('');
    if (otp.length < 6) { setAlert('otp-alert','error','Enter all 6 digits.'); return; }
    setAlert('otp-alert','info','⏳ Verifying...');
    const res = await post(AJAX_URL, {action:'verify_otp', phone, otp});
    if (res.success) {
        document.getElementById('buyer-phone').value = phone;
        showStep('step-checkout');
    } else {
        setAlert('otp-alert','error', res.error || 'Invalid OTP.');
    }
}

function nextOtp(el, i) {
    const val = el.value.replace(/\D/,'');
    el.value = val.slice(-1);
    if (val && i < 5) { document.querySelectorAll('.otp-input')[i+1].focus(); }
}

function resendOTP() {
    document.getElementById('otp-phone-section').style.display  = 'block';
    document.getElementById('otp-verify-section').style.display = 'none';
}

// ─── Payment ─────────────────────────────────────────────
async function initiatePayment() {
    const phone = document.getElementById('buyer-phone').value.trim();
    const name  = document.getElementById('buyer-name').value.trim() || 'Customer';
    const promo = document.getElementById('promo-code-input').value.trim();
    if (!phone) { setAlert('checkout-alert','error','Please enter your phone number.'); return; }

    setLoading(true);
    const res = await post(AJAX_URL, {
        action: 'buy',
        profile_id: selectedPlanId,
        phone, name,
        gateway: selectedGateway,
        promo_code: promo,
    });
    setLoading(false);

    if (res.success) {
        if (res.type === 'free') {
            document.getElementById('success-code').textContent = res.code;
            showStep('step-success');
        } else {
            currentOrderId = res.order_id;
            document.getElementById('waiting-phone').textContent = phone;
            showStep('step-waiting');
            startPolling();
        }
    } else {
        setAlert('checkout-alert','error', res.error || 'Payment failed. Please try again.');
    }
}

function startPolling() {
    let attempts = 0;
    const max    = 30; // 2.5 minutes
    paymentPollTimer = setInterval(async () => {
        attempts++;
        if (attempts >= max) {
            clearInterval(paymentPollTimer);
            document.getElementById('waiting-status').className = 'alert alert-error';
            document.getElementById('waiting-status').innerHTML = '❌ Payment timeout. Please try again.';
            return;
        }
        const res = await post(AJAX_URL, {action:'check_payment', order_id: currentOrderId});
        if (res.paid) {
            clearInterval(paymentPollTimer);
            document.getElementById('success-code').textContent = res.code;
            showStep('step-success');
        }
    }, 5000);
}

function loginWithCode() {
    const code = document.getElementById('success-code').textContent;
    // Redirect to MikroTik login
    window.location.href = 'http://<?= sanitize($router['dns_name'] ?? 'wifi.kadili.net') ?>/login?username=' + encodeURIComponent(code);
}

function showVoucherLogin() { showStep('step-voucher'); }

function loginWithVoucher() {
    const code = document.getElementById('voucher-input').value.trim().toUpperCase();
    if (!code) return;
    window.location.href = 'http://<?= sanitize($router['dns_name'] ?? 'wifi.kadili.net') ?>/login?username=' + encodeURIComponent(code);
}

// ─── Helpers ─────────────────────────────────────────────
async function post(url, data) {
    try {
        const body = new FormData();
        for (const k in data) body.append(k, data[k]);
        const res  = await fetch(url, {method:'POST', body});
        return await res.json();
    } catch(e) { return {success:false, error:'Network error'}; }
}

function setAlert(id, type, msg) {
    const el = document.getElementById(id);
    if (!el) return;
    const cls = {success:'alert-success',error:'alert-error',info:'alert-info'}[type]||'alert-info';
    el.innerHTML = `<div class="alert ${cls}">${msg}</div>`;
}

function setLoading(loading) {
    const btn = document.getElementById('payBtn');
    document.getElementById('pay-btn-text').style.display    = loading ? 'none' : 'inline';
    document.getElementById('pay-spinner').style.display     = loading ? 'inline-block' : 'none';
    btn.disabled = loading;
}
</script>
</body>
</html>
