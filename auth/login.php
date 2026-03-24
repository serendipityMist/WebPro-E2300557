<?php
require_once __DIR__ . '/../includes/config.php';
if (Auth::isLoggedIn()) {
    header("Location: " . APP_URL . "/pages/" . Auth::role() . "/dashboard.php");
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } else {
        $user = DB::row("SELECT * FROM users WHERE email=? AND role='learner' AND status='active'", [$email]);
        if ($user && password_verify($password, $user['password'])) {
            Auth::login(['id'=>$user['id'],'name'=>$user['name'],'role'=>'learner','email'=>$user['email']]);
            header("Location: " . APP_URL . "/pages/learner/dashboard.php");
            exit;
        }
        $error = 'Invalid email or password. Please try again.';
    }
}
$pageTitle = 'Learner Login';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?=$pageTitle?> — EMS</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
<div id="toast-container" class="toast-container"></div>

<div class="auth-layout">
  <!-- Left Panel -->
  <div class="auth-left">
    <a href="<?=APP_URL?>/index.php" class="back-link" style="color:rgba(255,255,255,0.5);margin-bottom:40px;"><i class="fas fa-arrow-left"></i> Back to Home</a>
    <img src="<?= APP_URL ?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img" style="width:48px;height:48px;margin-bottom:24px;">
    <h2 style="color:#fff;margin-bottom:12px;font-size:32px;">Welcome<br>Back.</h2>
    <p style="color:rgba(255,255,255,0.5);font-size:14px;line-height:1.7;margin-bottom:40px;">Continue your learning journey with hundreds of certified courses from verified training providers.</p>

    <div style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:12px;padding:20px;max-width:320px;">
      <div style="display:flex;gap:6px;margin-bottom:8px;">
        <?php for($i=0;$i<5;$i++): ?><span style="color:var(--gold);font-size:14px;"><i class="fas fa-star"></i></span><?php endfor; ?>
      </div>
      <p style="color:rgba(255,255,255,0.7);font-size:13px;line-height:1.7;margin-bottom:12px;">"EduSkill helped me get a Python certification that led directly to a better job. Highly recommended!"</p>
      <div style="font-size:12px;font-weight:600;color:rgba(255,255,255,0.5);">— Ali Hassan, Software Developer</div>
    </div>
  </div>

  <!-- Right Panel -->
  <div class="auth-right">
    <div class="auth-form-card">
      <div style="text-align:center;margin-bottom:32px;">
        <div style="font-size:11px;font-weight:600;letter-spacing:0.8px;text-transform:uppercase;color:var(--red);margin-bottom:8px;">Learner Portal</div>
        <h2>Learner Login</h2>
        <p style="font-size:13px;color:var(--text-3);margin-top:6px;">Don't have an account? <a href="register.php">Register for free <i class="fas fa-arrow-right"></i></a></p>
      </div>

      <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:18px;">
        <a href="login.php" class="btn btn-primary btn-sm" style="justify-content:center;"><i class="fas fa-user-graduate"></i> Learner</a>
        <a href="login_provider.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-building"></i> Provider</a>
        <a href="login_officer.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-landmark"></i> Officer</a>
      </div>
      <div style="font-size:12px;color:var(--text-3);text-align:center;margin-bottom:20px;">
        You are signing in to the <strong style="color:var(--red);">Learner Portal</strong>.
      </div>

      <?php if($error): ?>
      <div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($error)?></span></div>
      <?php endif; ?>

      <form method="POST" id="loginForm" novalidate>
        <div class="form-group">
          <label class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" placeholder="you@example.com" value="<?=htmlspecialchars($_POST['email']??'')?>" autocomplete="email" required>
          <div class="form-error">Please enter a valid email address.</div>
        </div>

        <div class="form-group">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <label class="form-label" style="margin:0">Password <span class="req">*</span></label>
            <a href="forgot_password.php" style="font-size:12px;color:var(--text-3);">Forgot password?</a>
          </div>
          <div class="input-icon-wrap">
            <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" autocomplete="current-password" required>
            <span class="icon-right" onclick="togglePw(this)"><i class="fas fa-eye"></i></span>
          </div>
          <div class="form-error">Password is required.</div>
        </div>

        <div class="form-check mb-16">
          <input type="checkbox" id="remember" name="remember" value="1">
          <label class="form-check-label" for="remember">Remember me for 30 days</label>
        </div>

        <button type="submit" class="btn btn-primary btn-full btn-lg">Login</button>
      </form>

      <!-- Theme toggle -->
      <div style="text-align:center;margin-top:24px;">
        <div class="theme-toggle" style="display:inline-flex;">
          <div class="theme-toggle-btn active" data-mode="light"><i class="fas fa-sun"></i></div>
          <div class="theme-toggle-btn" data-mode="dark"><i class="fas fa-moon"></i></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<script>
function togglePw(btn) {
  const inp = document.getElementById('password');
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.innerHTML = inp.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
}
document.getElementById('loginForm').addEventListener('submit', function(e) {
  const email = this.querySelector('[name="email"]');
  const pw    = this.querySelector('[name="password"]');
  let ok = true;
  if (!email.value.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
    email.classList.add('error');
    email.nextElementSibling.classList.add('show');
    ok = false;
  }
  if (!pw.value) {
    pw.closest('.input-icon-wrap').nextElementSibling.classList.add('show');
    ok = false;
  }
  if (!ok) e.preventDefault();
});
</script>
</body></html>
