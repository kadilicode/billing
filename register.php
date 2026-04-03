<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Kadili Hotspot</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --primary:#1a6ef5; --accent:#f04e23; --success:#18b566; --bg:#f4f6fb; --text:#1a2340; --muted:#6b7a99; --border:#e5e9f2; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:linear-gradient(145deg,#0f1b35,#1a6ef5); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .auth-box { background:#fff; border-radius:20px; padding:36px 32px; width:100%; max-width:520px; box-shadow:0 20px 60px rgba(0,0,0,.25); }
        .auth-logo { text-align:center; margin-bottom:24px; }
        .auth-logo img { height:48px; }
        .auth-logo h1 { font-size:20px; font-weight:800; margin-top:8px; }
        .auth-logo p { color:var(--muted); font-size:12.5px; }
        .form-group { margin-bottom:14px; }
        label { display:block; font-size:12.5px; font-weight:600; color:var(--text); margin-bottom:5px; }
        .form-control { width:100%; padding:10px 14px; border:1.5px solid var(--border); border-radius:8px; font-size:14px; font-family:inherit; outline:none; transition:border .15s; }
        .form-control:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,110,245,.1); }
        .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .btn-full { width:100%; padding:12px; background:var(--primary); color:#fff; border:none; border-radius:9px; font-size:14px; font-weight:700; font-family:inherit; cursor:pointer; margin-top:4px; }
        .btn-full.green { background:var(--success); }
        .auth-link { text-align:center; margin-top:16px; font-size:13px; color:var(--muted); }
        .auth-link a { color:var(--primary); font-weight:600; text-decoration:none; }
        .alert { padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:12px; }
        .alert-danger  { background:#fde8e8; color:#801c1c; border:1px solid #f5b7b7; }
        .alert-success { background:#e8f9f0; color:#125e36; border:1px solid #b7eacf; }
        .alert-info    { background:#e8f0fe; color:#1a3880; border:1px solid #b0c8f9; }
        .fee-box { background:var(--bg); border-radius:10px; padding:14px 16px; margin-bottom:16px; font-size:13px; }
        .fee-box .fee-main { font-size:22px; font-weight:800; color:var(--primary); }
        .fee-strike { text-decoration:line-through; color:var(--muted); }
        .promo-success { color:var(--success); font-weight:600; font-size:12px; }
        .step-reg { display:none; }
        .step-reg.active { display:block; }
        @media(max-width:480px){ .form-row { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<?php
require_once 'includes/config.php';
require_once 'includes/beem.php';

$error   = '';
$success = '';

if (isLoggedIn()) { redirect(APP_URL . '/admin/pages/index.php'); }

// AJAX: validate promo code
if (isset($_GET['ajax']) && $_GET['ajax'] === 'check_promo') {
    header('Content-Type: application/json');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM promo_codes WHERE code=? AND is_active=1 AND (valid_until IS NULL OR valid_until>=CURDATE()) AND used_count<max_uses");
    $stmt->execute([$code]);
    $promo = $stmt->fetch();
    if ($promo) {
        echo json_encode(['valid'=>true,'type'=>$promo['type'],'value'=>$promo['discount_value']]);
    } else {
        echo json_encode(['valid'=>false]);
    }
    exit;
}

// AJAX: send OTP for registration
if (isset($_GET['ajax']) && $_GET['ajax'] === 'send_otp') {
    header('Content-Type: application/json');
    $phone = trim($_POST['phone'] ?? '');
    $otp   = new BeemOTP();
    echo json_encode($otp->sendOTP($phone));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']       ?? '');
    $email    = trim($_POST['email']      ?? '');
    $phone    = trim($_POST['phone']      ?? '');
    $password = trim($_POST['password']   ?? '');
    $confirm  = trim($_POST['confirm']    ?? '');
    $promoCode = strtoupper(trim($_POST['promo_code'] ?? ''));

    if (!$name || !$email || !$phone || !$password) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $db = getDB();

        // Check email unique
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'This email address is already registered. <a href="login.php">Sign in</a>';
        } else {
            // Validate promo
            $promoId       = null;
            $waiveReg      = false;
            $regFee        = (float)getSetting('registration_fee', '150000');
            $monthlyFee    = (float)getSetting('monthly_fee', '12000');

            if ($promoCode) {
                $stmt = $db->prepare("SELECT * FROM promo_codes WHERE code=? AND is_active=1 AND (valid_until IS NULL OR valid_until>=CURDATE()) AND used_count<max_uses");
                $stmt->execute([$promoCode]);
                $promo = $stmt->fetch();
                if (!$promo) {
                    $error = 'Invalid or expired promo code.';
                } else {
                    $promoId = $promo['id'];
                    if ($promo['type'] === 'waive_registration') {
                        $waiveReg = true;
                        $regFee   = 0;
                    }
                }
            }

            if (!$error) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $db->prepare("INSERT INTO users (name,email,phone,password,role,status,promo_code_used,registration_fee_paid) VALUES (?,?,?,?,?,?,?,?)")
                   ->execute([$name, $email, formatPhone($phone), $hash, 'reseller', 'inactive', $promoCode ?: null, $waiveReg ? 0 : 0]);
                $userId = (int)$db->lastInsertId();

                // Update promo usage
                if ($promoId) {
                    $db->prepare("UPDATE promo_codes SET used_count=used_count+1 WHERE id=?")->execute([$promoId]);
                    $db->prepare("INSERT INTO promo_code_usage (promo_code_id,user_id) VALUES (?,?)")->execute([$promoId,$userId]);
                }

                // Store userId in session for payment step
                $_SESSION['reg_user_id']    = $userId;
                $_SESSION['reg_waive']      = $waiveReg;
                $_SESSION['reg_fee']        = $waiveReg ? 0 : $regFee;
                $_SESSION['reg_monthly']    = $monthlyFee;

                // Redirect to OTP verification or payment
                redirect(APP_URL . '/verify_otp.php?reg=1');
            }
        }
    }
}
?>
<div class="auth-box">
    <div class="auth-logo">
        <img src="https://i.ibb.co/6JgKgFW1/grok-image-1771875696946-removebg-preview.webp" alt="Logo" onerror="this.style.display='none'">
        <h1>Create Reseller Account</h1>
        <p>Manage your MikroTik hotspot & earn money</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- Fee Info -->
    <div class="fee-box">
        <div style="font-size:12px;color:var(--muted);margin-bottom:4px">Account Setup Fee</div>
        <div>
            <span class="fee-main" id="fee-display">Tsh 150,000</span>
            <span style="font-size:12px;color:var(--muted);margin-left:8px">registration + Tsh 12,000/month per router</span>
        </div>
        <div id="promo-msg" style="margin-top:4px"></div>
    </div>

    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="John Doe" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" class="form-control" placeholder="0712345678" required>
            </div>
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm" class="form-control" placeholder="Repeat password" required>
            </div>
        </div>
        <div class="form-group">
            <label>Promo Code <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
            <div style="display:flex;gap:8px">
                <input type="text" name="promo_code" id="promoInput" class="form-control" placeholder="e.g. PARTNER2025" style="text-transform:uppercase">
                <button type="button" onclick="checkPromo()" style="padding:0 14px;background:var(--bg);border:1.5px solid var(--border);border-radius:8px;cursor:pointer;font-weight:600;font-size:12px;white-space:nowrap">Check</button>
            </div>
            <div id="promo-feedback" style="margin-top:6px;font-size:12px"></div>
        </div>

        <button type="submit" class="btn-full">Continue to Verification →</button>
    </form>

    <div class="auth-link">Already have an account? <a href="login.php">Sign In</a></div>
</div>

<script>
async function checkPromo() {
    const code = document.getElementById('promoInput').value.trim().toUpperCase();
    if (!code) return;
    const body = new FormData(); body.append('code', code);
    const res  = await fetch('register.php?ajax=check_promo', {method:'POST',body});
    const data = await res.json();
    const fb   = document.getElementById('promo-feedback');
    const fd   = document.getElementById('fee-display');
    if (data.valid) {
        if (data.type === 'waive_registration') {
            fd.innerHTML = 'Tsh 0 <span style="font-size:12px;color:#18b566">(registration fee waived!)</span>';
            fb.innerHTML = '<span style="color:#18b566">✓ Valid promo code — registration fee waived! You only pay Tsh 12,000/month.</span>';
        } else if (data.type === 'discount_percent') {
            fb.innerHTML = '<span style="color:#18b566">✓ ' + data.value + '% discount applied!</span>';
        } else {
            fb.innerHTML = '<span style="color:#18b566">✓ Tsh ' + Number(data.value).toLocaleString() + ' discount applied!</span>';
        }
    } else {
        fd.textContent = 'Tsh 150,000';
        fb.innerHTML   = '<span style="color:#e03131">✗ Invalid or expired promo code.</span>';
    }
}
</script>
</body>
</html>
