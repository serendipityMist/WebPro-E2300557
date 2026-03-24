<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('learner');
$user   = Auth::user();
$dbUser = DB::row("SELECT * FROM users WHERE id=?", [$user['id']]);
$msg = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab = clean($_POST['tab'] ?? 'profile');
    if ($tab === 'profile') {
        $name  = clean($_POST['name']  ?? '');
        $phone = clean($_POST['phone'] ?? '');
        if (!$name) { $error = 'Full name is required.'; }
        else {
            DB::execute("UPDATE users SET name=?, phone=? WHERE id=?", [$name, $phone, $user['id']]);
            $_SESSION['user_name'] = $name;
            $dbUser = DB::row("SELECT * FROM users WHERE id=?", [$user['id']]);
            $msg = 'Profile updated successfully.';
        }
    } elseif ($tab === 'security') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $dbUser['password'])) { $error = 'Current password is incorrect.'; }
        elseif (strlen($new) < 8) { $error = 'New password must be at least 8 characters.'; }
        elseif ($new !== $confirm) { $error = 'New passwords do not match.'; }
        else {
            DB::execute("UPDATE users SET password=? WHERE id=?", [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $msg = 'Password updated successfully.';
        }
    }
}

$activeTab   = clean($_GET['tab'] ?? 'profile');
$receipts    = DB::query("SELECT e.*, c.title as course_title FROM enrolments e JOIN courses c ON c.id=e.course_id WHERE e.learner_id=? AND e.status='paid' ORDER BY e.enrolled_at DESC", [$user['id']]);
$pageTitle   = 'My Account';
$role        = 'learner';
include '../../includes/header.php';
?>

<div class="container" style="padding:32px 24px;max-width:960px;">
  <h2 style="margin-bottom:24px;">My Account</h2>

  <?php if($msg): ?><div class="alert alert-success mb-16"><i class="fas fa-check-circle"></i><span><?=htmlspecialchars($msg)?></span></div><?php endif; ?>
  <?php if($error): ?><div class="alert alert-danger mb-16"><i class="fas fa-exclamation-triangle"></i><span><?=htmlspecialchars($error)?></span></div><?php endif; ?>

  <div style="display:grid;grid-template-columns:220px 1fr;gap:24px;align-items:start;">
    <!-- Left Nav -->
    <div class="card" style="padding:0;overflow:hidden;">
      <?php foreach([
        ['profile',  'fas fa-user',        'Profile'],
        ['receipts', 'fas fa-receipt',      'My Receipts'],
        ['security', 'fas fa-lock',         'Security'],
        ['notifications','fas fa-bell',     'Notifications'],
      ] as $t): ?>
      <a href="?tab=<?=$t[0]?>" style="
        display:flex;align-items:center;gap:12px;padding:14px 20px;
        font-size:13px;font-weight:500;text-decoration:none;
        color:<?=$activeTab===$t[0]?'var(--red)':'var(--text-2)'?>;
        background:<?=$activeTab===$t[0]?'rgba(31,163,74,0.08)':'transparent'?>;
        border-left:3px solid <?=$activeTab===$t[0]?'var(--red)':'transparent'?>;
        transition:all 0.2s;
      ">
        <i class="<?=$t[1]?>" style="width:16px;text-align:center;"></i>
        <?=$t[2]?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Right Content -->
    <div>
      <?php if($activeTab === 'profile'): ?>
      <div class="card card-red-top">
        <h4 style="margin-bottom:24px;">Profile Information</h4>
        <div style="display:flex;gap:20px;align-items:flex-start;margin-bottom:28px;flex-wrap:wrap;">
          <div style="width:80px;height:80px;border-radius:50%;background:var(--red);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;color:#fff;flex-shrink:0;">
            <?=strtoupper(substr($dbUser['name'],0,1))?>
          </div>
          <div>
            <div style="font-size:18px;font-weight:700;"><?=htmlspecialchars($dbUser['name'])?></div>
            <div style="font-size:13px;color:var(--text-3);"><?=htmlspecialchars($dbUser['email'])?></div>
            <div style="font-size:12px;color:var(--text-3);margin-top:4px;">Member since <?=date('F Y', strtotime($dbUser['created_at']))?></div>
          </div>
        </div>
        <form method="POST">
          <input type="hidden" name="tab" value="profile">
          <div class="form-group">
            <label class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" name="name" class="form-control" value="<?=htmlspecialchars($dbUser['name'])?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" class="form-control" value="<?=htmlspecialchars($dbUser['email'])?>" disabled style="opacity:0.6;">
            <div style="font-size:11px;color:var(--text-3);margin-top:4px;"><i class="fas fa-lock"></i> Email cannot be changed. Contact support if needed.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" value="<?=htmlspecialchars($dbUser['phone']??'')?>" placeholder="+60 12-345 6789">
          </div>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
      </div>

      <?php elseif($activeTab === 'receipts'): ?>
      <div class="card card-red-top">
        <h4 style="margin-bottom:20px;">My Receipts</h4>
        <?php if(empty($receipts)): ?>
        <div class="empty-state" style="padding:40px;">
          <i class="fas fa-receipt" style="font-size:48px;color:var(--border);margin-bottom:16px;"></i>
          <div class="empty-title">No receipts yet</div>
          <div class="empty-text">Your payment receipts will appear here after enrolling in courses.</div>
          <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-primary mt-8">Browse Courses</a>
        </div>
        <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Receipt No.</th><th>Course</th><th>Date</th><th>Amount</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach($receipts as $r): ?>
              <tr>
                <td style="font-family:monospace;font-size:12px;"><?=htmlspecialchars($r['receipt_no'])?></td>
                <td><?=htmlspecialchars($r['course_title'])?></td>
                <td style="font-size:12px;color:var(--text-3);"><?=date('d M Y', strtotime($r['enrolled_at']))?></td>
                <td style="font-weight:700;color:var(--red);"><?=formatCurrency($r['amount_paid'])?></td>
                <td>
                  <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="<?=APP_URL?>/pages/learner/enrol.php?receipt=<?=$r['receipt_no']?>" class="btn btn-ghost btn-sm">
                      <i class="fas fa-eye"></i> View
                    </a>
                    <a href="<?=APP_URL?>/pages/learner/enrol.php?receipt=<?=$r['receipt_no']?>&print=1" class="btn btn-dark btn-sm">
                      <i class="fas fa-print"></i> Print
                    </a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <?php elseif($activeTab === 'security'): ?>
      <div class="card card-red-top">
        <h4 style="margin-bottom:24px;">Change Password</h4>
        <form method="POST" style="max-width:480px;">
          <input type="hidden" name="tab" value="security">
          <div class="form-group">
            <label class="form-label">Current Password <span class="req">*</span></label>
            <div class="input-icon-wrap">
              <input type="password" name="current_password" id="cpw" class="form-control" placeholder="Your current password" required>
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
              <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat new password" required>
              <span class="icon-right" onclick="togglePw('confirm_password',this)"><i class="fas fa-eye"></i></span>
            </div>
            <div class="form-error">Passwords do not match.</div>
          </div>
          <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
      </div>

      <?php elseif($activeTab === 'notifications'): ?>
      <div class="card card-red-top">
        <h4 style="margin-bottom:24px;">Notification Preferences</h4>
        <p style="font-size:13px;color:var(--text-3);margin-bottom:20px;">Choose which notifications you want to receive.</p>
        <?php foreach([
          ['Enrolment confirmations','Get notified when you successfully enrol in a course.'],
          ['Receipt available','Get notified when a receipt is generated for your payment.'],
          ['Review reminders','Get reminded to review courses you have completed.'],
          ['System announcements','Important updates about the EduSkill platform.'],
        ] as $n): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border);">
          <div>
            <div style="font-size:13px;font-weight:600;"><?=$n[0]?></div>
            <div style="font-size:12px;color:var(--text-3);"><?=$n[1]?></div>
          </div>
          <label style="position:relative;width:44px;height:24px;cursor:pointer;">
            <input type="checkbox" checked style="opacity:0;width:0;height:0;">
            <span style="position:absolute;inset:0;background:var(--red);border-radius:12px;transition:0.2s;"></span>
            <span style="position:absolute;top:3px;left:3px;width:18px;height:18px;background:#fff;border-radius:50%;transition:0.2s;transform:translateX(20px);"></span>
          </label>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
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
<?php include '../../includes/footer.php'; ?>
