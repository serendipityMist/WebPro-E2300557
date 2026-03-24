<?php // auth/login_officer.php
require_once __DIR__ . '/../includes/config.php';
if (Auth::isLoggedIn()) { header("Location: ".APP_URL."/pages/officer/dashboard.php"); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean($_POST['email'] ?? '');
    $pw    = $_POST['password'] ?? '';
    $user  = DB::row("SELECT u.* FROM users u WHERE (u.email=? OR u.email=?) AND u.role='officer' AND u.status='active'", [$email,$email]);
    if (!$user) $user = DB::row("SELECT u.* FROM users u JOIN officers o ON o.user_id=u.id WHERE o.officer_id=? AND u.role='officer'", [$email]);
    if ($user && password_verify($pw, $user['password'])) {
        Auth::login(['id'=>$user['id'],'name'=>$user['name'],'role'=>'officer','email'=>$user['email']]);
        header("Location: ".APP_URL."/pages/officer/dashboard.php"); exit;
    }
    $error = 'Invalid credentials.';
}
$pageTitle = 'Officer Login';
?>
<!DOCTYPE html><html lang="en" data-theme="light">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$pageTitle?> — EMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head>
<body style="background:var(--black);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;">
<div id="toast-container" class="toast-container"></div>
<div style="width:100%;max-width:400px;">
  <!-- Authorised Personnel Banner -->
  <div style="background:rgba(31,163,74,0.15);border:1px solid rgba(31,163,74,0.35);border-radius:8px;padding:10px 16px;text-align:center;margin-bottom:20px;display:flex;align-items:center;justify-content:center;gap:8px;">
    <span><i class="fas fa-shield-alt"></i></span>
    <span style="font-size:12px;font-weight:600;color:var(--red);letter-spacing:0.8px;text-transform:uppercase;">Authorised Personnel Only</span>
  </div>

  <div class="card card-red-top" style="padding:32px;">
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:32px;margin-bottom:12px;"><i class="fas fa-landmark"></i></div>
      <div style="font-size:11px;font-weight:600;letter-spacing:0.8px;text-transform:uppercase;color:var(--text-3);margin-bottom:6px;">Ministry of Human Resources</div>
      <h2 style="font-size:22px;">Officer Portal Login</h2>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:18px;">
      <a href="login.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-user-graduate"></i> Learner</a>
      <a href="login_provider.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-building"></i> Provider</a>
      <a href="login_officer.php" class="btn btn-primary btn-sm" style="justify-content:center;"><i class="fas fa-landmark"></i> Officer</a>
    </div>
    <div style="font-size:12px;color:var(--text-3);text-align:center;margin-bottom:20px;">
      You are signing in to the <strong style="color:var(--red);">Officer Portal</strong>.
    </div>
    <?php if($error): ?>
    <div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($error)?></span></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Officer ID or Email <span class="req">*</span></label>
        <input type="text" name="email" class="form-control" placeholder="OFF-001 or officer@ems.gov.my" value="<?=htmlspecialchars($_POST['email']??'')?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password <span class="req">*</span></label>
        <div class="input-icon-wrap">
          <input type="password" name="password" id="password" class="form-control" placeholder="Your password" required>
          <span class="icon-right" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.innerHTML=i.type==='password'?'<i class=\'fas fa-eye\'></i>':'<i class=\'fas fa-eye-slash\'></i>'"><i class="fas fa-eye"></i></span>
        </div>
      </div>
      <button type="submit" class="btn btn-dark btn-full btn-lg">Login to Officer Portal</button>
    </form>
    <div style="text-align:center;margin-top:20px;font-size:12px;color:var(--text-3);">
      Forgot credentials? Contact IT Administration at <br><strong>it-support@mohr.gov.my</strong>
    </div>
    <div style="text-align:center;margin-top:16px;font-size:11px;color:var(--text-3);display:flex;align-items:center;justify-content:center;gap:6px;">
      <span><i class="fas fa-lock"></i></span> All access attempts are monitored and logged.
    </div>
  </div>
  <div style="text-align:center;margin-top:16px;">
    <a href="<?=APP_URL?>/index.php" style="font-size:12px;color:rgba(255,255,255,0.3);"><i class="fas fa-arrow-left"></i> Back to EduSkill</a>
  </div>
  <div style="text-align:center;margin-top:12px;">
    <div class="theme-toggle" style="display:inline-flex;">
      <div class="theme-toggle-btn active" data-mode="light"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark"><i class="fas fa-moon"></i></div>
    </div>
  </div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body></html>
