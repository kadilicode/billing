<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kadili Hotspot</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --primary:#1a6ef5; --accent:#f04e23; --bg:#f4f6fb; --text:#1a2340; --muted:#6b7a99; --border:#e5e9f2; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:linear-gradient(145deg,#0f1b35,#1a6ef5); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .auth-box { background:#fff; border-radius:20px; padding:36px 32px; width:100%; max-width:420px; box-shadow:0 20px 60px rgba(0,0,0,.25); }
        .auth-logo { text-align:center; margin-bottom:28px; }
        .auth-logo img { height:52px; }
        .auth-logo h1 { font-size:20px; font-weight:800; color:var(--text); margin-top:10px; }
        .auth-logo p { color:var(--muted); font-size:13px; margin-top:4px; }
        .form-group { margin-bottom:16px; }
        label { display:block; font-size:12.5px; font-weight:600; color:var(--text); margin-bottom:6px; }
        .form-control { width:100%; padding:11px 14px; border:1.5px solid var(--border); border-radius:9px; font-size:14px; font-family:inherit; outline:none; transition:border .15s; }
        .form-control:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,110,245,.1); }
        .btn-full { width:100%; padding:13px; background:var(--primary); color:#fff; border:none; border-radius:9px; font-size:15px; font-weight:700; font-family:inherit; cursor:pointer; margin-top:6px; transition:background .15s; }
        .btn-full:hover { background:#1458cc; }
        .auth-link { text-align:center; margin-top:18px; font-size:13px; color:var(--muted); }
        .auth-link a { color:var(--primary); font-weight:600; text-decoration:none; }
        .alert { padding:11px 14px; border-radius:8px; font-size:13px; margin-bottom:14px; }
        .alert-danger  { background:#fde8e8; color:#801c1c; border:1px solid #f5b7b7; }
        .alert-success { background:#e8f9f0; color:#125e36; border:1px solid #b7eacf; }
        .divider { text-align:center; color:var(--muted); font-size:12px; margin:16px 0; position:relative; }
        .divider::before { content:''; position:absolute; left:0; right:0; top:50%; height:1px; background:var(--border); z-index:0; }
        .divider span { background:#fff; padding:0 12px; position:relative; z-index:1; }
    </style>
</head>
<body>
<?php
require_once 'includes/config.php';
$error   = '';
$success = '';

if (isLoggedIn()) { redirect(APP_URL . '/admin/pages/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'inactive') {
                // Check if just needs registration payment
                $error = 'Your account is inactive. Please complete registration payment.';
            } elseif ($user['status'] === 'suspended') {
                $error = 'Your account has been suspended. Contact support: ' . getSetting('admin_phone','0618240534');
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['role']    = $user['role'];

                // Update last login
                $db->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?")->execute([$user['id']]);

                redirect(APP_URL . '/admin/pages/index.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<div class="auth-box">
    <div class="auth-logo">
        <img src="https://i.ibb.co/6JgKgFW1/grok-image-1771875696946-removebg-preview.webp" alt="Logo" onerror="this.style.display='none'">
        <h1>Kadili Hotspot</h1>
        <p>Sign in to manage your network</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required value="<?= sanitize($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-full"><i class="fa fa-sign-in-alt"></i> Sign In</button>
    </form>

    <div class="auth-link" style="margin-top:16px">
        Don't have an account? <a href="register.php">Register as a Reseller</a>
    </div>
</div>
</body>
</html>
