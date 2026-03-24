<?php // auth/forgot_password.php
require_once __DIR__ . '/../includes/config.php';
$state = 'request'; $msg = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send'])) {
        $email = clean($_POST['email'] ?? '');
        $user  = DB::row("SELECT id,name FROM users WHERE email=?", [$email]);
        if ($user) {
            $token   = generateToken();
            $expires = date('Y-m-d H:i:s', time() + 900);
            DB::execute("DELETE FROM password_resets WHERE email=?", [$email]);
            DB::insert("INSERT INTO password_resets (email,token,expires_at) VALUES (?,?,?)", [$email,$token,$expires]);
            // In production: send email. Here just show link for demo.
            $state = 'sent';
        } else {
            $state = 'sent'; // Don't reveal if email exists
        }
    } elseif (isset($_POST['reset'])) {
        $token = clean($_POST['token'] ?? '');
        $pw    = $_POST['password'] ?? '';
        $cpw   = $_POST['confirm_password'] ?? '';
        $reset = DB::row("SELECT * FROM password_resets WHERE token=? AND used=0 AND expires_at > NOW()", [$token]);
        if (!$reset) { $msg = 'This reset link has expired or is invalid.'; $state = 'expired'; }
        elseif ($pw !== $cpw) { $msg = 'Passwords do not match.'; $state = 'form'; }
        elseif (strlen($pw) < 8) { $msg = 'Password must be at least 8 characters.'; $state = 'form'; }
        else {
            DB::execute("UPDATE users SET password=? WHERE email=?", [password_hash($pw, PASSWORD_DEFAULT), $reset['email']]);
            DB::execute("UPDATE password_resets SET used=1 WHERE token=?", [$token]);
            $state = 'success';
        }
    }
}
// Check for token in URL
$token = clean($_GET['token'] ?? '');
if ($token) {
    $reset = DB::row("SELECT * FROM password_resets WHERE token=? AND used=0 AND expires_at > NOW()", [$token]);
    $state = $reset ? 'form' : 'expired';
}
$pageTitle = 'Reset Password';
?>
<!DOCTYPE html><html lang="en" data-theme="light">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$pageTitle?> — EMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head>
<body style="background:var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;">
<div id="toast-container" class="toast-container"></div>
<div style="width:100%;max-width:440px;">
  <div style="text-align:center;margin-bottom:20px;">
    <a href="<?=APP_URL?>/auth/login.php" class="back-link" style="justify-content:center;"><i class="fas fa-arrow-left"></i> Back to Login</a>
  </div>
  <div class="card card-red-top" style="padding:32px;">
    <div style="text-align:center;margin-bottom:24px;">
      <a href="<?=APP_URL?>/index.php" class="navbar-brand" style="justify-content:center;margin-bottom:16px;">
        <img src="<?= APP_URL ?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img">
        <span class="navbar-name" style="display:none;">Edu<span>Skill</span></span>
      </a>
    </div>

    <?php if ($state === 'request'): ?>
    <h3 style="text-align:center;margin-bottom:8px;">Reset Your Password</h3>
    <p style="font-size:13px;color:var(--text-3);text-align:center;margin-bottom:24px;">Enter your registered email and we'll send you a password reset link.</p>
    <?php if($msg): ?><div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($msg)?></span></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Email Address <span class="req">*</span></label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
        <div class="form-error">Enter a valid email address.</div>
      </div>
      <button type="submit" name="send" class="btn btn-primary btn-full btn-lg">Send Reset Link</button>
    </form>
    <div style="text-align:center;margin-top:16px;">
      <a href="login.php" style="font-size:13px;color:var(--text-3);">Remembered it? Back to Login</a>
    </div>

    <?php elseif ($state === 'sent'): ?>
    <div style="text-align:center;">
      <div style="font-size:56px;margin-bottom:16px;"><i class="fas fa-envelope"></i></div>
      <h3 style="margin-bottom:8px;">Check Your Inbox</h3>
      <p style="font-size:13px;color:var(--text-3);margin-bottom:20px;line-height:1.7;">We've sent a password reset link to your email address. The link expires in <strong>15 minutes</strong>.</p>
      <div class="alert alert-info mb-20" style="text-align:left;"><span><i class="fas fa-circle-info"></i></span><span>Didn't receive it? Check your spam folder or request again.</span></div>
      <a href="forgot_password.php" class="btn btn-outline btn-full mb-12">Request Again</a>
      <a href="login.php" class="btn btn-ghost btn-full">Back to Login</a>
    </div>

    <?php elseif ($state === 'form'): ?>
    <h3 style="text-align:center;margin-bottom:8px;">Create New Password</h3>
    <p style="font-size:13px;color:var(--text-3);text-align:center;margin-bottom:24px;">Enter your new password below.</p>
    <?php if($msg): ?><div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($msg)?></span></div><?php endif; ?>
    <form method="POST">
      <input type="hidden" name="token" value="<?=htmlspecialchars($token)?>">
      <div class="form-group">
        <label class="form-label">New Password <span class="req">*</span></label>
        <div class="input-icon-wrap">
          <input type="password" name="password" id="password" class="form-control" placeholder="Minimum 8 characters" required>
          <span class="icon-right" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.innerHTML=i.type==='password'?'<i class=\'fas fa-eye\'></i>':'<i class=\'fas fa-eye-slash\'></i>'"><i class="fas fa-eye"></i></span>
        </div>
        <div class="strength-bar mt-8"><div class="strength-bar-fill" id="strengthBar"></div></div>
        <div class="strength-label" id="strengthLabel"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm Password <span class="req">*</span></label>
        <div class="input-icon-wrap">
          <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password" required>
          <span class="icon-right" onclick="const i=document.getElementById('confirm_password');i.type=i.type==='password'?'text':'password';this.innerHTML=i.type==='password'?'<i class=\'fas fa-eye\'></i>':'<i class=\'fas fa-eye-slash\'></i>'"><i class="fas fa-eye"></i></span>
        </div>
        <div class="form-error">Passwords do not match.</div>
      </div>
      <button type="submit" name="reset" class="btn btn-primary btn-full btn-lg">Update Password</button>
    </form>

    <?php elseif ($state === 'success'): ?>
    <div style="text-align:center;">
      <div style="width:64px;height:64px;background:var(--success-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 16px;"><i class="fas fa-check"></i></div>
      <h3 style="margin-bottom:8px;color:var(--success);">Password Updated!</h3>
      <p style="font-size:13px;color:var(--text-3);margin-bottom:24px;">Your password has been updated successfully. You can now log in with your new password.</p>
      <a href="login.php" class="btn btn-primary btn-full btn-lg">Login Now</a>
    </div>

    <?php elseif ($state === 'expired'): ?>
    <div style="text-align:center;">
      <div style="font-size:48px;margin-bottom:16px;"><i class="fas fa-hourglass-end"></i></div>
      <h3 style="margin-bottom:8px;color:var(--red);">Link Expired</h3>
      <p style="font-size:13px;color:var(--text-3);margin-bottom:24px;">This reset link has expired or is invalid. Please request a new one.</p>
      <a href="forgot_password.php" class="btn btn-primary btn-full">Request New Link</a>
    </div>
    <?php endif; ?>
  </div>
  <div style="text-align:center;margin-top:16px;">
    <div class="theme-toggle" style="display:inline-flex;">
      <div class="theme-toggle-btn active" data-mode="light"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark"><i class="fas fa-moon"></i></div>
    </div>
  </div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body></html>
