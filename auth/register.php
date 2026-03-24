<?php
require_once __DIR__ . '/../includes/config.php';
if (Auth::isLoggedIn()) { header("Location: ".APP_URL."/pages/learner/dashboard.php"); exit; }
$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $pw    = $_POST['password'] ?? '';
    $cpw   = $_POST['confirm_password'] ?? '';
    if (!$name||!$email||!$pw) { $error = 'Please fill in all required fields.'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Enter a valid email address.'; }
    elseif (strlen($pw) < 8) { $error = 'Password must be at least 8 characters.'; }
    elseif ($pw !== $cpw) { $error = 'Passwords do not match.'; }
    elseif (DB::row("SELECT id FROM users WHERE email=?", [$email])) { $error = 'This email is already registered.'; }
    else {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $id = DB::insert("INSERT INTO users (name,email,phone,password,role) VALUES (?,?,?,?,'learner')",[$name,$email,$phone,$hash]);
        Auth::login(['id'=>$id,'name'=>$name,'role'=>'learner','email'=>$email]);
        header("Location: ".APP_URL."/pages/learner/dashboard.php"); exit;
    }
}
$pageTitle = 'Create Learner Account';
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
    <img src="<?= APP_URL ?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img" style="width:48px;height:48px;margin-bottom:24px;">
    <h2 style="color:#fff;margin-bottom:12px;">Start Your<br>Learning<br>Journey.</h2>
    <p style="color:rgba(255,255,255,0.5);font-size:14px;line-height:1.7;margin-bottom:32px;">Join thousands of professionals upskilling through certified courses from government-approved providers.</p>
    <ul style="display:flex;flex-direction:column;gap:12px;list-style:none;">
      <?php foreach(['Free to register','Official receipts on every purchase','Courses from verified providers','Earn recognised certificates'] as $f): ?>
      <li style="display:flex;align-items:center;gap:10px;font-size:13px;color:rgba(255,255,255,0.6);">
        <span style="color:var(--red);font-size:16px;"><i class="fas fa-check"></i></span><?=$f?>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="auth-right">
    <div class="auth-form-card">
      <div style="text-align:center;margin-bottom:28px;">
        <div style="font-size:11px;font-weight:600;letter-spacing:0.8px;text-transform:uppercase;color:var(--red);margin-bottom:8px;">Learner Registration</div>
        <h2>Create Your Account</h2>
        <p style="font-size:13px;color:var(--text-3);margin-top:6px;">Already registered? <a href="login.php">Login <i class="fas fa-arrow-right"></i></a></p>
      </div>
      <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:18px;">
        <a href="register.php" class="btn btn-primary btn-sm" style="justify-content:center;"><i class="fas fa-user-graduate"></i> Learner Signup</a>
        <a href="register_provider.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-building"></i> Provider Signup</a>
      </div>
      <div style="font-size:12px;color:var(--text-3);text-align:center;margin-bottom:20px;">
        You are creating a <strong style="color:var(--red);">Learner account</strong>.
      </div>
      <?php if($error): ?>
      <div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($error)?></span></div>
      <?php endif; ?>
      <form method="POST" id="regForm" novalidate>
        <div class="form-group">
          <label class="form-label">Full Name <span class="req">*</span></label>
          <input type="text" name="name" class="form-control" placeholder="Your full name" value="<?=htmlspecialchars($_POST['name']??'')?>" required>
          <div class="form-error">Full name is required.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" placeholder="you@example.com" value="<?=htmlspecialchars($_POST['email']??'')?>" required>
          <div class="form-error">Enter a valid email address.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number <span style="color:var(--text-3);font-weight:400">(Optional)</span></label>
          <input type="tel" name="phone" class="form-control" placeholder="+60 12-345 6789" value="<?=htmlspecialchars($_POST['phone']??'')?>">
        </div>
        <div class="form-group">
          <label class="form-label">Password <span class="req">*</span></label>
          <div class="input-icon-wrap">
            <input type="password" name="password" id="password" class="form-control" placeholder="At least 8 characters" required>
            <span class="icon-right" onclick="toggleField('password',this)"><i class="fas fa-eye"></i></span>
          </div>
          <div class="strength-bar mt-8"><div class="strength-bar-fill" id="strengthBar"></div></div>
          <div class="strength-label" id="strengthLabel" style="font-size:11px;margin-top:4px;"></div>
          <div class="form-error">Password must be at least 8 characters.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password <span class="req">*</span></label>
          <div class="input-icon-wrap">
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat your password" required>
            <span class="icon-right" onclick="toggleField('confirm_password',this)"><i class="fas fa-eye"></i></span>
          </div>
          <div class="form-error">Passwords do not match.</div>
        </div>
        <div class="form-check mb-20">
          <input type="checkbox" id="terms" name="terms" required>
          <label class="form-check-label" for="terms">I agree to the <a href="<?=APP_URL?>/pages/terms.php">Terms of Use</a> and <a href="<?=APP_URL?>/pages/privacy.php">Privacy Policy</a></label>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg">Create Account</button>
      </form>
      <div style="text-align:center;margin-top:16px;">
        <p style="font-size:12px;color:var(--text-3);">Registering as an organisation? <a href="register_provider.php">Provider signup <i class="fas fa-arrow-right"></i></a></p>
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
<script>
function toggleField(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.innerHTML = inp.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
}
document.getElementById('regForm').addEventListener('submit', function(e) {
  let ok = true;
  const fields = [{sel:'[name="name"]',msg:'Full name is required.'},{sel:'[name="email"]',msg:'Enter a valid email.'},{sel:'[name="password"]',min:8}];
  fields.forEach(f => {
    const el = this.querySelector(f.sel);
    const err = el.closest('.form-group').querySelector('.form-error');
    let valid = el.value.trim() !== '';
    if (f.min) valid = el.value.length >= f.min;
    if (f.sel.includes('email')) valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value);
    el.classList.toggle('error', !valid);
    if (err) err.classList.toggle('show', !valid);
    if (!valid) ok = false;
  });
  const pw = this.querySelector('#password'), cpw = this.querySelector('#confirm_password');
  const cpwErr = cpw.closest('.form-group').querySelector('.form-error');
  if (pw.value !== cpw.value) { cpw.classList.add('error'); cpwErr.classList.add('show'); ok = false; }
  if (!this.querySelector('#terms').checked) { Toast.show('Please agree to the Terms of Use.','warning'); ok = false; }
  if (!ok) e.preventDefault();
});
</script>
</body></html>
