<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('provider');
$user     = Auth::user();
$provider = DB::row("SELECT * FROM providers WHERE user_id=?", [$user['id']]);
$dbUser   = DB::row("SELECT * FROM users WHERE id=?", [$user['id']]);
$msg = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab = clean($_POST['tab'] ?? 'info');
    if ($tab === 'info') {
        $orgName = clean($_POST['org_name']        ?? '');
        $contact = clean($_POST['contact_person']  ?? '');
        $phone   = clean($_POST['phone']           ?? '');
        $website = clean($_POST['website']         ?? '');
        $desc    = clean($_POST['description']     ?? '');
        $cat     = clean($_POST['category']        ?? '');
        if (!$orgName || !$contact) { $error = 'Organisation name and contact person are required.'; }
        else {
            DB::execute("UPDATE providers SET org_name=?,contact_person=?,phone=?,website=?,description=?,category=? WHERE id=?",
                [$orgName,$contact,$phone,$website,$desc,$cat,$provider['id']]);
            DB::execute("UPDATE users SET name=?,phone=? WHERE id=?", [$contact,$phone,$user['id']]);
            $_SESSION['user_name'] = $contact;
            $provider = DB::row("SELECT * FROM providers WHERE user_id=?", [$user['id']]);
            $msg = 'Organisation profile updated successfully.';
        }
    } elseif ($tab === 'security') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $dbUser['password'])) { $error = 'Current password is incorrect.'; }
        elseif (strlen($new) < 8) { $error = 'New password must be at least 8 characters.'; }
        elseif ($new !== $confirm) { $error = 'Passwords do not match.'; }
        else {
            DB::execute("UPDATE users SET password=? WHERE id=?", [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $msg = 'Password updated successfully.';
        }
    }
}

$activeTab   = clean($_GET['tab'] ?? 'info');
$pageTitle   = 'Profile & Settings';
$sidebarRole = 'provider';
$activePage  = 'profile';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">Organisation Profile & Settings</h3>
</div>

<div style="padding:24px 32px;">

  <?php if($msg): ?><div class="alert alert-success mb-20"><i class="fas fa-check-circle"></i><span><?=htmlspecialchars($msg)?></span></div><?php endif; ?>
  <?php if($error): ?><div class="alert alert-danger mb-20"><i class="fas fa-exclamation-triangle"></i><span><?=htmlspecialchars($error)?></span></div><?php endif; ?>

  <div style="display:grid;grid-template-columns:220px 1fr;gap:24px;align-items:start;">

    <!-- Left nav -->
    <div class="card" style="padding:0;overflow:hidden;">
      <?php foreach([
        ['info',     'fas fa-building',   'Organisation Info'],
        ['security', 'fas fa-lock',       'Security'],
        ['notifications','fas fa-bell',   'Notifications'],
        ['danger',   'fas fa-exclamation-circle','Danger Zone'],
      ] as $t): ?>
      <a href="?tab=<?=$t[0]?>" style="
        display:flex;align-items:center;gap:12px;padding:14px 20px;
        font-size:13px;font-weight:500;text-decoration:none;
        color:<?=$activeTab===$t[0]?($t[0]==='danger'?'var(--red)':'var(--red)'):'var(--text-2)'?>;
        background:<?=$activeTab===$t[0]?'rgba(31,163,74,0.08)':'transparent'?>;
        border-left:3px solid <?=$activeTab===$t[0]?'var(--red)':'transparent'?>;
        transition:all 0.2s;
      ">
        <i class="<?=$t[1]?>" style="width:16px;text-align:center;<?=$t[0]==='danger'?'color:var(--red)':''?>"></i>
        <?=$t[2]?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Right content -->
    <div>

      <?php if($activeTab === 'info'): ?>
      <div class="card card-red-top">
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
          <div style="width:72px;height:72px;background:var(--black);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:28px;color:rgba(255,255,255,0.3);flex-shrink:0;">
            <i class="fas fa-building"></i>
          </div>
          <div>
            <h4><?=htmlspecialchars($provider['org_name'])?></h4>
            <span class="badge badge-<?=$provider['status']?>"><?=ucfirst($provider['status'])?></span>
            <div style="font-size:12px;color:var(--text-3);margin-top:4px;">Reg: <?=htmlspecialchars($provider['reg_number'])?></div>
          </div>
        </div>
        <form method="POST">
          <input type="hidden" name="tab" value="info">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Organisation Name <span class="req">*</span></label>
              <input type="text" name="org_name" class="form-control" value="<?=htmlspecialchars($provider['org_name'])?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Registration Number</label>
              <input type="text" class="form-control" value="<?=htmlspecialchars($provider['reg_number'])?>" disabled style="opacity:0.6;">
              <div style="font-size:11px;color:var(--text-3);margin-top:4px;"><i class="fas fa-lock"></i> Cannot be changed.</div>
            </div>
            <div class="form-group">
              <label class="form-label">Contact Person <span class="req">*</span></label>
              <input type="text" name="contact_person" class="form-control" value="<?=htmlspecialchars($provider['contact_person'])?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Phone Number</label>
              <input type="tel" name="phone" class="form-control" value="<?=htmlspecialchars($provider['phone']??'')?>" placeholder="+60 12-345 6789">
            </div>
            <div class="form-group">
              <label class="form-label">Email Address</label>
              <input type="email" class="form-control" value="<?=htmlspecialchars($provider['email'])?>" disabled style="opacity:0.6;">
            </div>
            <div class="form-group">
              <label class="form-label">Website URL</label>
              <input type="url" name="website" class="form-control" value="<?=htmlspecialchars($provider['website']??'')?>" placeholder="https://yourwebsite.com">
            </div>
            <div class="form-group">
              <label class="form-label">Training Category</label>
              <select name="category" class="form-control">
                <?php foreach(['IT & Technology','Business & Management','Design & Creative','Healthcare','Language','Personal Development','Trades & Technical'] as $cat): ?>
                <option value="<?=$cat?>" <?=($provider['category']??'')===$cat?'selected':''?>><?=$cat?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Organisation Description</label>
            <textarea name="description" class="form-control" rows="4" data-max-chars="500" placeholder="Describe your organisation..."><?=htmlspecialchars($provider['description']??'')?></textarea>
            <div style="text-align:right;"><span class="char-counter text-sm text-muted">0/500</span></div>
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

      <?php elseif($activeTab === 'notifications'): ?>
      <div class="card card-red-top">
        <h4 style="margin-bottom:8px;">Notification Preferences</h4>
        <p style="font-size:13px;color:var(--text-3);margin-bottom:20px;">Control which notifications you receive.</p>
        <?php foreach([
          ['New enrolment','Get notified when a learner enrols in one of your courses.'],
          ['New review received','Get notified when a learner reviews your course.'],
          ['Account status change','Notifications about your provider account approval status.'],
          ['Monthly report ready','Auto-generated monthly enrolment report notification.'],
          ['System announcements','Important platform-wide announcements.'],
        ] as $n): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border);">
          <div>
            <div style="font-size:13px;font-weight:600;"><?=$n[0]?></div>
            <div style="font-size:12px;color:var(--text-3);"><?=$n[1]?></div>
          </div>
          <label style="position:relative;width:44px;height:24px;cursor:pointer;display:block;">
            <input type="checkbox" checked style="opacity:0;width:0;height:0;position:absolute;">
            <span style="position:absolute;inset:0;background:var(--red);border-radius:12px;"></span>
            <span style="position:absolute;top:3px;left:21px;width:18px;height:18px;background:#fff;border-radius:50%;"></span>
          </label>
        </div>
        <?php endforeach; ?>
      </div>

      <?php elseif($activeTab === 'danger'): ?>
      <div class="card" style="border:2px solid var(--red);padding:24px;">
        <h4 style="color:var(--red);margin-bottom:8px;"><i class="fas fa-exclamation-triangle"></i> Danger Zone</h4>
        <p style="font-size:13px;color:var(--text-3);margin-bottom:20px;">These actions are irreversible. Please proceed with caution.</p>
        <div style="padding:20px;border:1px solid var(--border);border-radius:8px;margin-bottom:16px;">
          <div style="font-weight:600;margin-bottom:6px;">Deactivate Account</div>
          <p style="font-size:13px;color:var(--text-3);margin-bottom:12px;">Temporarily deactivate your provider account. Your courses will be hidden from learners.</p>
          <button class="btn btn-outline btn-sm" style="color:var(--red);border-color:var(--red);" onclick="alert('Please contact support to deactivate your account.')">Deactivate Account</button>
        </div>
        <div style="padding:20px;border:1px solid var(--red);border-radius:8px;background:rgba(31,163,74,0.06);">
          <div style="font-weight:600;margin-bottom:6px;color:var(--red);">Delete Account</div>
          <p style="font-size:13px;color:var(--text-3);margin-bottom:12px;">Permanently delete your account and all associated data. This cannot be undone.</p>
          <button class="btn btn-danger btn-sm" data-modal-open="deleteAccountModal">Delete Account</button>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>
</div>

<!-- Delete Account Modal -->
<div class="modal-overlay" id="deleteAccountModal">
  <div class="modal modal-sm">
    <div class="modal-header"><h4 class="modal-title">Delete Account</h4><button class="modal-close" data-modal-close><i class="fas fa-times"></i></button></div>
    <div class="modal-body" style="text-align:center;">
      <i class="fas fa-exclamation-triangle" style="font-size:40px;color:var(--red);margin-bottom:12px;"></i>
      <p style="font-weight:600;margin-bottom:8px;">Are you absolutely sure?</p>
      <p style="font-size:13px;color:var(--text-3);margin-bottom:16px;">This will permanently delete your account, all courses, and all enrolment data. This action cannot be undone.</p>
      <div class="form-group">
        <label class="form-label">Enter your password to confirm</label>
        <input type="password" id="deleteConfirmPw" class="form-control" placeholder="Your password">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" data-modal-close>Cancel</button>
      <button class="btn btn-danger" onclick="alert('Account deletion requires contacting support.')">Delete Permanently</button>
    </div>
  </div>
</div>

<script>
function togglePw(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.innerHTML = inp.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
}
</script>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
