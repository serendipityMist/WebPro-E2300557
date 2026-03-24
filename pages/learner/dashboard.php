<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('learner');
$user = Auth::user();
$pageTitle = 'My Dashboard';
$activeTab = clean($_GET['tab'] ?? 'overview');
$allowedTabs = ['overview', 'receipts', 'notifications'];
if (!in_array($activeTab, $allowedTabs, true)) {
  $activeTab = 'overview';
}

$enrolled   = DB::query("SELECT c.*, p.org_name as provider_name, e.status as enrol_status, e.enrolled_at FROM enrolments e JOIN courses c ON c.id=e.course_id JOIN providers p ON p.id=c.provider_id WHERE e.learner_id=? ORDER BY e.enrolled_at DESC LIMIT 8", [$user['id']]);
$stats = [
  'total'     => DB::row("SELECT COUNT(*) as c FROM enrolments WHERE learner_id=?", [$user['id']])['c'] ?? 0,
  'completed' => DB::row("SELECT COUNT(*) as c FROM enrolments WHERE learner_id=? AND status='paid' AND completed_at IS NOT NULL", [$user['id']])['c'] ?? 0,
  'inprogress'=> DB::row("SELECT COUNT(*) as c FROM enrolments WHERE learner_id=? AND status='paid' AND completed_at IS NULL", [$user['id']])['c'] ?? 0,
  'reviews'   => DB::row("SELECT COUNT(*) as c FROM enrolments e LEFT JOIN reviews r ON r.enrolment_id=e.id WHERE e.learner_id=? AND e.completed_at IS NOT NULL AND r.id IS NULL", [$user['id']])['c'] ?? 0,
];
$recommended   = DB::query("SELECT c.*, p.org_name as provider_name FROM courses c JOIN providers p ON p.id=c.provider_id WHERE c.status='active' ORDER BY c.total_enrolled DESC LIMIT 4");
$notifications = DB::query("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5", [$user['id']]);
$receipts      = DB::query("SELECT e.*, c.title as course_title FROM enrolments e JOIN courses c ON c.id=e.course_id WHERE e.learner_id=? AND e.status='paid' ORDER BY e.enrolled_at DESC", [$user['id']]);
$role = 'learner';
$sidebarRole = 'learner';
$activePage = in_array($activeTab, ['receipts', 'notifications'], true) ? $activeTab : 'dashboard';
$hideTopNavbar = true;
include '../../includes/header.php';
$hour     = date('H');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
?>

<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <div>
    <h3 class="page-title">Learner Dashboard</h3>
    <p style="font-size:13px;color:var(--text-3);margin-top:2px;"><?=date('l, d F Y')?></p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?=APP_URL?>/index.php" class="btn btn-ghost btn-sm"><i class="fas fa-house"></i></a>
    <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-primary btn-sm"><i class="fas fa-compass"></i> Browse Courses</a>
    <a href="<?=APP_URL?>/pages/learner/enrolments.php" class="btn btn-outline btn-sm"><i class="fas fa-graduation-cap"></i> My Enrolments</a>
    <div class="theme-toggle" title="Toggle dark/light mode">
      <div class="theme-toggle-btn active" data-mode="light" title="Light mode"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark" title="Dark mode"><i class="fas fa-moon"></i></div>
    </div>
  </div>
</div>

<!-- Welcome Banner -->
<div style="background:var(--black);padding:24px 32px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
  <div>
    <p style="font-size:13px;color:rgba(255,255,255,0.4);margin-bottom:4px;">
      <?=$greeting?> <i class="fas fa-hand-spock" style="color:rgba(255,255,255,0.4);"></i>
    </p>
    <h2 style="color:#fff;margin-bottom:4px;"><?=htmlspecialchars($user['name'])?></h2>
    <p style="font-size:13px;color:rgba(255,255,255,0.5);">
      You have <?=$stats['inprogress']?> course<?=$stats['inprogress']!==1?'s':''?> in progress<?=$stats['reviews']>0?' and '.$stats['reviews'].' pending review'.($stats['reviews']!==1?'s':'').'.':'.'?>
    </p>
  </div>
  <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-primary">
    Browse New Courses <i class="fas fa-arrow-right"></i>
  </a>
</div>

<div style="padding:28px 32px;">
  <?php if($activeTab === 'receipts'): ?>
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

  <?php else: ?>

  <!-- KPI Cards -->
  <div class="grid-4" style="margin-bottom:28px;">
    <?php foreach([
      ['fas fa-book-open',    'Enrolled Courses',  $stats['total'],      'red',    'All time'],
      ['fas fa-spinner',      'In Progress',        $stats['inprogress'], 'orange', 'Active now'],
      ['fas fa-check-circle', 'Completed',          $stats['completed'],  'green',  'Courses done'],
      ['fas fa-star',         'Pending Reviews',    $stats['reviews'],    'red',    $stats['reviews']>0?'Action needed':'All reviewed'],
    ] as $k): ?>
    <div class="kpi-card" style="border-left-color:var(--<?=$k[3]==='green'?'success':($k[3]==='orange'?'gold':'red')?>);">
      <div class="kpi-icon kpi-<?=$k[3]==='green'?'green':($k[3]==='orange'?'orange':'red')?>">
        <i class="<?=$k[0]?>"></i>
      </div>
      <div>
        <div class="kpi-number"><?=$k[2]?></div>
        <div class="kpi-label"><?=$k[1]?></div>
        <div class="text-sm text-muted mt-8"><?=$k[4]?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="grid-2" style="gap:28px;margin-bottom:28px;">

    <!-- Enrolled Courses -->
    <div class="card card-red-top">
      <div class="flex-between mb-16">
        <h4>My Enrolled Courses</h4>
        <a href="<?=APP_URL?>/pages/learner/enrolments.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if(empty($enrolled)): ?>
      <div class="empty-state" style="padding:32px 16px;">
        <div class="empty-icon">
          <i class="fas fa-book-open" style="font-size:48px;color:var(--border);"></i>
        </div>
        <div class="empty-title">No courses yet</div>
        <div class="empty-text">Browse and enrol in your first course.</div>
        <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-primary btn-sm mt-8">Browse Courses</a>
      </div>
      <?php else: ?>
      <?php foreach($enrolled as $e): ?>
      <div style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--border);align-items:center;">
        <div style="width:56px;height:40px;background:var(--black);border-radius:6px;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,0.4);font-size:16px;flex-shrink:0;">
          <i class="fas fa-book-open"></i>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=htmlspecialchars($e['title'])?></div>
          <div style="font-size:11px;color:var(--text-3);"><?=htmlspecialchars($e['provider_name'])?></div>
        </div>
        <div style="flex-shrink:0;">
          <span class="badge badge-<?=$e['enrol_status']==='paid'?'active':'pending'?>">
            <?=$e['enrol_status']==='paid'?'Active':'Pending'?>
          </span>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Recent Activity / Notifications -->
    <div class="card card-red-top">
      <h4 style="margin-bottom:16px;">Recent Activity</h4>
      <?php if(empty($notifications)): ?>
      <div class="empty-state" style="padding:24px 16px;">
        <i class="fas fa-bell" style="font-size:36px;color:var(--border);margin-bottom:12px;"></i>
        <div class="empty-title" style="font-size:15px;">No notifications</div>
      </div>
      <?php else: ?>
      <?php
      $notifIcons = [
        'enrolment' => 'fas fa-book-open',
        'review'    => 'fas fa-star',
        'approval'  => 'fas fa-check-circle',
        'system'    => 'fas fa-cog',
        'report'    => 'fas fa-chart-bar',
      ];
      foreach($notifications as $n):
        $icon = $notifIcons[$n['type']] ?? 'fas fa-bell';
      ?>
      <div style="display:flex;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);<?=$n['is_read']?'':'background:rgba(31,163,74,0.06);border-radius:4px;padding-left:6px;'?>">
        <div style="width:32px;height:32px;border-radius:50%;background:var(--red-light);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--red);">
          <i class="<?=$icon?>" style="font-size:13px;"></i>
        </div>
        <div style="flex:1;">
          <div style="font-size:13px;font-weight:<?=$n['is_read']?'400':'600'?>;"><?=htmlspecialchars($n['title'])?></div>
          <div style="font-size:11px;color:var(--text-3);"><?=timeAgo($n['created_at'])?></div>
        </div>
        <?php if(!$n['is_read']): ?>
        <div style="width:8px;height:8px;border-radius:50%;background:var(--red);flex-shrink:0;margin-top:6px;"></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recommended Courses -->
  <div>
    <div class="flex-between mb-16">
      <h4>Recommended For You</h4>
      <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-ghost btn-sm">
        See All <i class="fas fa-arrow-right"></i>
      </a>
    </div>
    <?php if(empty($recommended)): ?>
    <div class="alert alert-info">
      <i class="fas fa-info-circle"></i>
      <span>No courses available yet.</span>
    </div>
    <?php else: ?>
    <div class="grid-4">
      <?php foreach($recommended as $c): ?>
      <div class="course-card">
        <div class="course-thumb">
          <div class="course-thumb-placeholder">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span>Course</span>
        </div>
          <div class="course-thumb-badge">
            <span class="badge badge-red"><?=esc_text($c['category']??'General')?></span>
          </div>
        </div>
        <div class="course-body">
          <div class="course-title"><?=htmlspecialchars($c['title'])?></div>
          <div class="course-provider">
            <?=htmlspecialchars($c['provider_name'])?>
            <span class="verified-badge"><i class="fas fa-check-circle"></i></span>
          </div>
          <div class="course-price"><?=formatCurrency($c['price'])?></div>
        </div>
        <div class="course-footer">
          <a href="<?=APP_URL?>/pages/course_detail.php?id=<?=$c['id']?>" class="btn btn-outline btn-full btn-sm">
            View Details
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
</div>
</div>

<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
