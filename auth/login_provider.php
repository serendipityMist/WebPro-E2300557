<?php // auth/login_provider.php
require_once __DIR__ . '/../includes/config.php';
if (Auth::isLoggedIn()) { header("Location: ".APP_URL."/pages/provider/dashboard.php"); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean($_POST['email'] ?? '');
    $pw    = $_POST['password'] ?? '';
    $user  = DB::row("SELECT u.*,p.status as pstatus FROM users u JOIN providers p ON p.user_id=u.id WHERE u.email=? AND u.role='provider'", [$email]);
    if ($user && password_verify($pw, $user['password'])) {
        Auth::login(['id'=>$user['id'],'name'=>$user['name'],'role'=>'provider','email'=>$user['email']]);
        header("Location: ".($user['pstatus']==='approved' ? APP_URL."/pages/provider/dashboard.php" : APP_URL."/pages/provider/pending.php")); exit;
    }
    $error = 'Invalid credentials. Please try again.';
}
$pageTitle = 'Provider Login';
?>
<!DOCTYPE html><html lang="en" data-theme="light">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$pageTitle?> — EMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head>
<body>
<div id="toast-container" class="toast-container"></div>
<div class="auth-layout">
  <div class="auth-left">
    <a href="<?=APP_URL?>/index.php" class="back-link" style="color:rgba(255,255,255,0.5);margin-bottom:40px;"><i class="fas fa-arrow-left"></i> Back to Home</a>
    <div style="font-size:56px;margin-bottom:24px;"><i class="fas fa-building"></i></div>
    <h2 style="color:#fff;margin-bottom:12px;">Grow Your<br>Training<br>Business.</h2>
    <p style="color:rgba(255,255,255,0.5);font-size:14px;line-height:1.7;margin-bottom:32px;">Manage your courses, track enrolments, and grow your reach through the EduSkill Marketplace.</p>
    <a href="register_provider.php" class="btn btn-outline" style="border-color:rgba(255,255,255,0.3);color:rgba(255,255,255,0.7);">Register Your Organisation <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="auth-right">
    <div class="auth-form-card">
      <div style="text-align:center;margin-bottom:28px;">
        <div class="badge badge-red" style="margin-bottom:12px;">Training Provider Portal</div>
        <h2>Provider Login</h2>
        <p style="font-size:13px;color:var(--text-3);margin-top:6px;">Not registered? <a href="register_provider.php">Register your organisation <i class="fas fa-arrow-right"></i></a></p>
      </div>
      <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:18px;">
        <a href="login.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-user-graduate"></i> Learner</a>
        <a href="login_provider.php" class="btn btn-primary btn-sm" style="justify-content:center;"><i class="fas fa-building"></i> Provider</a>
        <a href="login_officer.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-landmark"></i> Officer</a>
      </div>
      <div style="font-size:12px;color:var(--text-3);text-align:center;margin-bottom:20px;">
        You are signing in to the <strong style="color:var(--red);">Training Provider Portal</strong>.
      </div>
      <?php if($error): ?>
      <div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($error)?></span></div>
      <?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" placeholder="contact@yourorg.com" value="<?=htmlspecialchars($_POST['email']??'')?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Password <span class="req">*</span></label>
          <div class="input-icon-wrap">
            <input type="password" name="password" id="password" class="form-control" placeholder="Your password" required>
            <span class="icon-right" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.innerHTML=i.type==='password'?'<i class=\'fas fa-eye\'></i>':'<i class=\'fas fa-eye-slash\'></i>'"><i class="fas fa-eye"></i></span>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg">Login</button>
      </form>
      <div style="text-align:center;margin-top:16px;">
        <a href="forgot_password.php" style="font-size:12px;color:var(--text-3);">Forgot password? Reset here <i class="fas fa-arrow-right"></i></a>
      </div>
      <div style="text-align:center;margin-top:12px;">
        <p style="font-size:12px;color:var(--text-3);">Need learner access? <a href="login.php">Learner Login <i class="fas fa-arrow-right"></i></a></p>
      </div>
      <div style="text-align:center;margin-top:16px;">
        <div class="theme-toggle" style="display:inline-flex;">
          <div class="theme-toggle-btn active" data-mode="light"><i class="fas fa-sun"></i></div>
          <div class="theme-toggle-btn" data-mode="dark"><i class="fas fa-moon"></i></div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body></html>
