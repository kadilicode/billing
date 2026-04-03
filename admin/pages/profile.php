<?php
require_once '../../includes/config.php';
requireLogin();
$pageTitle = 'My Profile';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$user      = currentUser();
$message   = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        $name  = trim($_POST['name']  ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name && $phone) {
            $db->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, formatPhone($phone), $userId]);
            $_SESSION['name'] = $name;
            $message = 'Profile updated.';
        }
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) { $error = 'Current password is incorrect.'; }
        elseif (strlen($new) < 6) { $error = 'New password must be at least 6 characters.'; }
        elseif ($new !== $confirm) { $error = 'Passwords do not match.'; }
        else {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_BCRYPT), $userId]);
            $message = 'Password updated successfully.';
        }
    }
}

require_once '../includes/header.php';
?>
<?php if ($message): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
<div class="card">
    <div class="card-header"><span class="card-title">Profile Information</span></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <div class="form-group"><label>Full Name</label><input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required></div>
            <div class="form-group"><label>Email (read-only)</label><input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled></div>
            <div class="form-group"><label>Phone Number</label><input type="tel" name="phone" class="form-control" value="<?= sanitize($user['phone']) ?>" required></div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update Profile</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Change Password</span></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="password">
            <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
            <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" required></div>
            <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-lock"></i> Update Password</button>
        </form>
    </div>
</div>
</div>
<?php require_once '../includes/footer.php'; ?>
