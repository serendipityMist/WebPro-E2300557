<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');
$user   = Auth::user();
$dbUser = DB::row("SELECT u.*, o.officer_id, o.department FROM users u LEFT JOIN officers o ON o.user_id=u.id WHERE u.id=?", [$user['id']]);
$msg = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab = clean($_POST['tab'] ?? 'profile');
    if ($tab === 'profile') {
        $name = clean($_POST['name'] ?? '');
        $dept = clean($_POST['department'] ?? '');
        if (!$name) { $error = 'Name is required.'; }
        else {
            DB::execute("UPDATE users SET name=? WHERE id=?", [$name, $user['id']]);
            DB::execute("UPDATE officers SET department=? WHERE user_id=?", [$dept, $user['id']]);
            $_SESSION['user_name'] = $name;
            $dbUser = DB::row("SELECT u.*, o.officer_id, o.department FROM users u LEFT JOIN officers o ON o.user_id=u.id WHERE u.id=?", [$user['id']]);
            $msg = 'Profile updated.';
        }
    } elseif ($tab === 'security') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $dbUser['password'])) { $error = 'Current password incorrect.'; }
        elseif (strlen($new) < 8)  { $error = 'New password must be at least 8 characters.'; }
        elseif ($new !== $confirm)  { $error = 'Passwords do not match.'; }
        else {
            DB::execute("UPDATE users SET password=? WHERE id=?", [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $msg = 'Password updated.';
        }
    }
}

$activeTab   = clean($_GET['tab'] ?? 'profile');
$pageTitle   = 'Officer Profile';
$sidebarRole = 'officer';
$activePage  = 'profile';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">Officer Profile</h3>
</div>

<div style="padding:24px 32px;">
  <?php if($msg): ?><div class="alert alert-success mb-20"><i class="fas fa-check-circle"></i><span><?=htmlspecialchars($msg)?></span></div><?php endif; ?>
  <?php if($error): ?><div class="alert alert-danger mb-20"><i class="fas fa-exclamation-triangle"></i><span><?=htmlspecialchars($error)?></span></div><?php endif; ?>

  <div style="display:grid;grid-template-columns:220px 1fr;gap:24px;align-items:start;">
    <!-- Left nav -->
    <div class="card" style="padding:0;overflow:hidden;">
      <?php foreach([
        ['profile',  'fas fa-user',  'Profile Info'],
        ['security', 'fas fa-lock',  'Security'],
      ] as $t): ?>
      <a href="?tab=<?=$t[0]?>" style="
        display:flex;align-items:center;gap:12px;padding:14px 20px;
        font-size:13px;font-weight:500;text-decoration:none;
        color:<?=$activeTab===$t[0]?'var(--red)':'var(--text-2)'?>;
        background:<?=$activeTab===$t[0]?'rgba(31,163,74,0.08)':'transparent'?>;
        border-left:3px solid <?=$activeTab===$t[0]?'var(--red)':'transparent'?>;
        transition:all 0.2s;
      ">
        <i class="<?=$t[1]?>" style="width:16px;text-align:center;"></i><?=$t[2]?>
      </a>
      <?php endforeach; ?>
    </div>

    <div>
      <?php if($activeTab === 'profile'): ?>
      <div class="card card-red-top">
        <div style="display:flex;gap:16px;align-items:center;margin-bottom:24px;">
          <div style="width:72px;height:72px;background:var(--black);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;color:#fff;">
            <?=strtoupper(substr($dbUser['name'],0,1))?>
          </div>
          <div>
            <h4><?=htmlspecialchars($dbUser['name'])?></h4>
            <div style="font-size:12px;color:var(--text-3);">Officer ID: <?=htmlspecialchars($dbUser['officer_id']??'N/A')?></div>
            <div class="badge badge-approved" style="margin-top:4px;">Ministry Officer</div>
          </div>
        </div>
        <form method="POST">
          <input type="hidden" name="tab" value="profile">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Full Name <span class="req">*</span></label>
              <input type="text" name="name" class="form-control" value="<?=htmlspecialchars($dbUser['name'])?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Officer ID</label>
              <input type="text" class="form-control" value="<?=htmlspecialchars($dbUser['officer_id']??'')?>" disabled style="opacity:0.6;">
            </div>
            <div class="form-group">
              <label class="form-label">Email Address</label>
              <input type="email" class="form-control" value="<?=htmlspecialchars($dbUser['email'])?>" disabled style="opacity:0.6;">
            </div>
            <div class="form-group">
              <label class="form-label">Department</label>
              <input type="text" name="department" class="form-control" value="<?=htmlspecialchars($dbUser['department']??'')?>" placeholder="e.g. Ministry of Human Resources">
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
      </div>

      <?php elseif($activeTab === 'security'): ?>
      <div class="card card-red-top">
        <h4 style="margin-bottom:24px;">Change Password</h4>
        <form method="POST" style="max-width:480px;">
          <input type="hidden" name="tab" value="security">
          <div class="form-group">
            <label class="form-label">Current Password <span class="req">*</span></label>
            <div class="input-icon-wrap">
              <input type="password" name="current_password" id="cpw" class="form-control" required>
              <span class="icon-right" onclick="togglePw('cpw',this)"><i class="fas fa-eye"></i></span>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">New Password <span class="req">*</span></label>
            <div class="input-icon-wrap">
              <input type="password" name="new_password" id="npw" class="form-control" placeholder="Minimum 8 characters" required>
              <span class="icon-right" onclick="togglePw('npw',this)"><i class="fas fa-eye"></i></span>
            </div>
            <div class="strength-bar mt-8"><div class="strength-bar-fill" id="strengthBar"></div></div>
            <div class="strength-label" id="strengthLabel"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password <span class="req">*</span></label>
            <div class="input-icon-wrap">
              <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
              <span class="icon-right" onclick="togglePw('confirm_password',this)"><i class="fas fa-eye"></i></span>
            </div>
            <div class="form-error">Passwords do not match.</div>
          </div>
          <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>
</div>
<script>
function togglePw(id,btn){const i=document.getElementById(id);i.type=i.type==='password'?'text':'password';btn.innerHTML=i.type==='password'?'<i class="fas fa-eye"></i>':'<i class="fas fa-eye-slash"></i>';}
</script>
<?php include '../../includes/footer.php'; ?>
