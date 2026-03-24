<?php
require_once __DIR__ . '/../includes/config.php';
if (Auth::isLoggedIn()) { header("Location: ".APP_URL."/pages/provider/dashboard.php"); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = (int)($_POST['step'] ?? 1);
    if ($step === 3) {
        $name   = clean($_POST['org_name'] ?? '');
        $reg    = clean($_POST['reg_number'] ?? '');
        $cp     = clean($_POST['contact_person'] ?? '');
        $phone  = clean($_POST['phone'] ?? '');
        $email  = clean($_POST['email'] ?? '');
        $pw     = $_POST['password'] ?? '';
        $desc   = clean($_POST['description'] ?? '');
        $cat    = clean($_POST['category'] ?? '');
        if (DB::row("SELECT id FROM users WHERE email=?", [$email])) { $error = 'Email already registered.'; }
        elseif (DB::row("SELECT id FROM providers WHERE reg_number=?", [$reg])) { $error = 'Registration number already exists.'; }
        else {
            $hash   = password_hash($pw, PASSWORD_DEFAULT);
            $userId = DB::insert("INSERT INTO users (name,email,phone,password,role) VALUES (?,?,?,?,'provider')",[$cp,$email,$phone,$hash]);
            $docReg = uploadFile($_FILES['doc_registration'] ?? [], 'providers', ['pdf','jpg','jpeg','png']);
            $docAcc = uploadFile($_FILES['doc_accreditation'] ?? [], 'providers', ['pdf','jpg','jpeg','png']);
            DB::insert("INSERT INTO providers (user_id,org_name,reg_number,contact_person,phone,email,description,category,doc_registration,doc_accreditation) VALUES (?,?,?,?,?,?,?,?,?,?)",
                [$userId,$name,$reg,$cp,$phone,$email,$desc,$cat,$docReg,$docAcc]);
            Auth::login(['id'=>$userId,'name'=>$cp,'role'=>'provider','email'=>$email]);
            header("Location: ".APP_URL."/pages/provider/pending.php"); exit;
        }
    }
}
$pageTitle = 'Register Your Organisation';
?>
<!DOCTYPE html><html lang="en" data-theme="light">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$pageTitle?> — EMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head>
<body>
<div id="toast-container" class="toast-container"></div>
<nav class="navbar">
  <a href="<?=APP_URL?>/index.php" class="navbar-brand">
    <img src="<?= APP_URL ?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img">
    <span class="navbar-name" style="display:none;">Edu<span>Skill</span></span>
  </a>
  <div class="navbar-right">
    <div class="theme-toggle" style="display:inline-flex;">
      <div class="theme-toggle-btn active" data-mode="light"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark"><i class="fas fa-moon"></i></div>
    </div>
    <a href="login_provider.php" class="btn btn-outline btn-sm">Already registered? Login</a>
  </div>
</nav>

<div style="padding:40px 24px;max-width:780px;margin:0 auto;">
  <div style="text-align:center;margin-bottom:32px;">
    <div class="label-caps" style="color:var(--red);margin-bottom:8px;">Training Provider Registration</div>
    <h2>Register Your Organisation</h2>
    <p style="font-size:13px;color:var(--text-3);margin-top:8px;">Your registration will be reviewed by a Ministry Officer before activation.</p>
  </div>
  <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 auto 18px;max-width:460px;">
    <a href="register.php" class="btn btn-outline btn-sm" style="justify-content:center;"><i class="fas fa-user-graduate"></i> Learner Signup</a>
    <a href="register_provider.php" class="btn btn-primary btn-sm" style="justify-content:center;"><i class="fas fa-building"></i> Provider Signup</a>
  </div>
  <div style="font-size:12px;color:var(--text-3);text-align:center;margin-bottom:20px;">
    You are creating a <strong style="color:var(--red);">Training Provider account</strong>.
  </div>

  <div class="alert alert-info mb-24"><span><i class="fas fa-circle-info"></i></span><span>All registrations are reviewed and approved by a Ministry Officer before you can list courses. This usually takes 3–5 working days.</span></div>

  <?php if($error): ?>
  <div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($error)?></span></div>
  <?php endif; ?>

  <!-- Step Progress -->
  <div class="steps-nav" id="stepsNav">
    <div class="step-item">
      <div class="step-circle active" id="sc1">1</div>
      <div class="step-label active" id="sl1">Organisation Details</div>
    </div>
    <div class="step-line" id="line1"></div>
    <div class="step-item">
      <div class="step-circle" id="sc2">2</div>
      <div class="step-label" id="sl2">Upload Documents</div>
    </div>
    <div class="step-line" id="line2"></div>
    <div class="step-item">
      <div class="step-circle" id="sc3">3</div>
      <div class="step-label" id="sl3">Review & Submit</div>
    </div>
  </div>

  <form method="POST" enctype="multipart/form-data" id="provRegForm">
    <input type="hidden" name="step" id="stepInput" value="3">

    <!-- Step 1 -->
    <div class="card card-red-top" id="step1Panel">
      <h4 style="margin-bottom:24px;">Organisation Details</h4>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Organisation Name <span class="req">*</span></label>
          <input type="text" name="org_name" class="form-control step1field" placeholder="e.g. TechSkills Academy Sdn Bhd" value="<?=htmlspecialchars($_POST['org_name']??'')?>" required>
          <div class="form-error">Organisation name is required.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Registration Number <span class="req">*</span></label>
          <input type="text" name="reg_number" class="form-control step1field" placeholder="e.g. 1234567-X" value="<?=htmlspecialchars($_POST['reg_number']??'')?>" required>
          <div class="form-error">Registration number is required.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Contact Person <span class="req">*</span></label>
          <input type="text" name="contact_person" class="form-control step1field" placeholder="Full name" value="<?=htmlspecialchars($_POST['contact_person']??'')?>" required>
          <div class="form-error">Contact person name is required.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input type="tel" name="phone" class="form-control" placeholder="+60 12-345 6789" value="<?=htmlspecialchars($_POST['phone']??'')?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email Address <span class="req">*</span></label>
          <input type="email" name="email" class="form-control step1field" placeholder="contact@yourorg.com" value="<?=htmlspecialchars($_POST['email']??'')?>" required>
          <div class="form-error">Valid email is required.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Training Category <span class="req">*</span></label>
          <select name="category" class="form-control">
            <option value="">Select category</option>
            <?php foreach(['IT & Technology','Business & Management','Design & Creative','Healthcare','Language','Personal Development','Trades & Technical'] as $c): ?>
            <option value="<?=$c?>" <?=($_POST['category']??'')===$c?'selected':''?>><?=$c?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Organisation Description</label>
        <textarea name="description" class="form-control" rows="4" placeholder="Briefly describe your organisation and the types of training you offer..." data-max-chars="500"><?=htmlspecialchars($_POST['description']??'')?></textarea>
        <div style="text-align:right;"><span class="char-counter text-muted text-sm">0/500</span></div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Password <span class="req">*</span></label>
          <div class="input-icon-wrap">
            <input type="password" name="password" id="password" class="form-control step1field" placeholder="Minimum 8 characters" required>
            <span class="icon-right" onclick="toggleField('password',this)"><i class="fas fa-eye"></i></span>
          </div>
          <div class="strength-bar mt-8"><div class="strength-bar-fill" id="strengthBar"></div></div>
          <div class="strength-label" id="strengthLabel"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password <span class="req">*</span></label>
          <div class="input-icon-wrap">
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password" required>
            <span class="icon-right" onclick="toggleField('confirm_password',this)"><i class="fas fa-eye"></i></span>
          </div>
          <div class="form-error">Passwords do not match.</div>
        </div>
      </div>
      <div style="text-align:right;margin-top:8px;">
        <button type="button" class="btn btn-primary" onclick="goStep(2)">Next: Upload Documents <i class="fas fa-arrow-right"></i></button>
      </div>
    </div>

    <!-- Step 2 -->
    <div class="card card-red-top" id="step2Panel" style="display:none;">
      <h4 style="margin-bottom:8px;">Upload Supporting Documents</h4>
      <p style="font-size:13px;color:var(--text-3);margin-bottom:24px;">Upload documents to verify your organisation. Accepted: PDF, JPG, PNG (max 5MB each).</p>
      <div class="grid-2">
        <div>
          <label class="form-label">Company Registration Certificate <span class="req">*</span></label>
          <p style="font-size:12px;color:var(--text-3);margin-bottom:10px;">SSM certificate or equivalent official document.</p>
          <div class="file-group">
            <div class="file-drop-zone" data-input="doc_reg_input">
              <div class="icon"><i class="fas fa-file-alt"></i></div>
              <p><strong>Click to upload</strong> or drag & drop</p>
              <p style="font-size:11px;margin-top:4px;">PDF, JPG, PNG — max 5MB</p>
              <input type="file" name="doc_registration" id="doc_reg_input" accept=".pdf,.jpg,.jpeg,.png" style="display:none">
            </div>
            <div class="file-preview-wrap"></div>
          </div>
        </div>
        <div>
          <label class="form-label">Accreditation Document <span style="color:var(--text-3);font-weight:400">(Optional)</span></label>
          <p style="font-size:12px;color:var(--text-3);margin-bottom:10px;">MQA, HRDC, or other accreditation certificates.</p>
          <div class="file-group">
            <div class="file-drop-zone" data-input="doc_acc_input">
              <div class="icon"><i class="fas fa-trophy"></i></div>
              <p><strong>Click to upload</strong> or drag & drop</p>
              <p style="font-size:11px;margin-top:4px;">PDF, JPG, PNG — max 5MB</p>
              <input type="file" name="doc_accreditation" id="doc_acc_input" accept=".pdf,.jpg,.jpeg,.png" style="display:none">
            </div>
            <div class="file-preview-wrap"></div>
          </div>
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;margin-top:24px;">
        <button type="button" class="btn btn-ghost" onclick="goStep(1)"><i class="fas fa-arrow-left"></i> Back</button>
        <button type="button" class="btn btn-primary" onclick="goStep(3)">Next: Review & Submit <i class="fas fa-arrow-right"></i></button>
      </div>
    </div>

    <!-- Step 3 -->
    <div class="card card-red-top" id="step3Panel" style="display:none;">
      <h4 style="margin-bottom:8px;">Review & Submit</h4>
      <p style="font-size:13px;color:var(--text-3);margin-bottom:24px;">Please review your details before submitting.</p>
      <div id="reviewSummary" style="background:var(--bg);border-radius:8px;padding:20px;margin-bottom:20px;"></div>
      <div class="form-check mb-20">
        <input type="checkbox" id="confirmAccurate" required>
        <label class="form-check-label" for="confirmAccurate">I confirm all provided information is accurate and I agree to the <a href="<?=APP_URL?>/pages/terms.php">Terms of Use</a>.</label>
      </div>
      <div style="display:flex;justify-content:space-between;">
        <button type="button" class="btn btn-ghost" onclick="goStep(2)"><i class="fas fa-arrow-left"></i> Back</button>
        <button type="submit" class="btn btn-primary btn-lg">Submit Registration</button>
      </div>
    </div>
  </form>
</div>

<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<script>
let currentStep = 1;
function toggleField(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.innerHTML = inp.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
}
function goStep(n) {
  if (n > currentStep) {
    // Validate current step
    if (currentStep === 1) {
      let ok = true;
      document.querySelectorAll('.step1field').forEach(f => {
        if (!f.value.trim()) { f.classList.add('error'); ok = false; }
      });
      const pw = document.getElementById('password'), cpw = document.getElementById('confirm_password');
      if (pw.value.length < 8) { pw.classList.add('error'); ok = false; }
      if (pw.value !== cpw.value) {
        cpw.classList.add('error');
        cpw.closest('.form-group').querySelector('.form-error').classList.add('show');
        ok = false;
      }
      if (!ok) { Toast.show('Please fill in all required fields correctly.', 'danger'); return; }
    }
    if (n === 3) buildReview();
  }
  ['step1Panel','step2Panel','step3Panel'].forEach((id,i) => {
    document.getElementById(id).style.display = i+1 === n ? 'block' : 'none';
  });
  [1,2,3].forEach(i => {
    const sc = document.getElementById('sc'+i), sl = document.getElementById('sl'+i);
    if (i < n) { sc.classList.add('done'); sc.classList.remove('active'); sc.innerHTML = '<i class="fas fa-check"></i>'; }
    else if (i === n) { sc.classList.add('active'); sc.classList.remove('done'); sc.textContent=i; sl.classList.add('active'); }
    else { sc.classList.remove('active','done'); sc.textContent=i; sl.classList.remove('active'); }
    if (i < 3) { const l = document.getElementById('line'+i); l.classList.toggle('done', i < n); }
  });
  currentStep = n;
  window.scrollTo({top:0,behavior:'smooth'});
}
function buildReview() {
  const fields = [
    ['Organisation Name', document.querySelector('[name="org_name"]')?.value],
    ['Registration Number', document.querySelector('[name="reg_number"]')?.value],
    ['Contact Person', document.querySelector('[name="contact_person"]')?.value],
    ['Phone', document.querySelector('[name="phone"]')?.value || '—'],
    ['Email', document.querySelector('[name="email"]')?.value],
    ['Category', document.querySelector('[name="category"]')?.value || '—'],
  ];
  const html = fields.map(f => `<div style="display:flex;padding:10px 0;border-bottom:1px solid var(--border);gap:16px;font-size:13px;">
    <span style="font-weight:600;width:200px;flex-shrink:0;color:var(--text-2);">${f[0]}</span>
    <span style="color:var(--text)">${f[1]||'—'}</span></div>`).join('');
  document.getElementById('reviewSummary').innerHTML = html;
}
document.getElementById('provRegForm').addEventListener('submit', function(e) {
  if (!document.getElementById('confirmAccurate').checked) {
    e.preventDefault(); Toast.show('Please confirm the accuracy of your details.','warning');
  }
});
</script>
</body></html>
