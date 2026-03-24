<?php
// includes/sidebar.php
$user = Auth::user();
$sidebarRole = $sidebarRole ?? Auth::role();
$activePage  = $activePage ?? '';
$notifHref = $sidebarRole === 'learner'
  ? '/pages/learner/dashboard.php?tab=notifications'
  : '/pages/' . $sidebarRole . '/notifications.php';
$unreadNotifs = DB::row("SELECT COUNT(*) as c FROM notifications WHERE user_id=? AND is_read=0", [$user['id']])['c'] ?? 0;

$providerNav = [
  ['icon'=>'<i class="fas fa-chart-pie"></i>',       'label'=>'Dashboard',         'href'=>'/pages/provider/dashboard.php',      'key'=>'dashboard'],
  ['icon'=>'<i class="fas fa-book-open"></i>',        'label'=>'My Courses',        'href'=>'/pages/provider/courses.php',        'key'=>'courses'],
  ['icon'=>'<i class="fas fa-users"></i>',            'label'=>'Enrolments',        'href'=>'/pages/provider/enrolments.php',     'key'=>'enrolments'],
  ['icon'=>'<i class="fas fa-star"></i>',             'label'=>'Reviews',           'href'=>'/pages/provider/reviews.php',        'key'=>'reviews'],
  ['icon'=>'<i class="fas fa-chart-line"></i>',       'label'=>'Reports',           'href'=>'/pages/provider/reports.php',        'key'=>'reports'],
  ['icon'=>'<i class="fas fa-bell"></i>',             'label'=>'Notifications',     'href'=>'/pages/provider/notifications.php',  'key'=>'notifications'],
  ['icon'=>'<i class="fas fa-cog"></i>',              'label'=>'Profile & Settings','href'=>'/pages/provider/profile.php',        'key'=>'profile'],
];

$officerNav = [
  ['icon'=>'<i class="fas fa-chart-pie"></i>',       'label'=>'Dashboard',               'href'=>'/pages/officer/dashboard.php',      'key'=>'dashboard'],
  ['icon'=>'<i class="fas fa-building"></i>',        'label'=>'Provider Registrations',  'href'=>'/pages/officer/providers.php',      'key'=>'providers'],
  ['icon'=>'<i class="fas fa-book-open"></i>',       'label'=>'All Courses',             'href'=>'/pages/officer/courses.php',        'key'=>'courses'],
  ['icon'=>'<i class="fas fa-user-graduate"></i>',   'label'=>'All Learners',            'href'=>'/pages/officer/learners.php',       'key'=>'learners'],
  ['icon'=>'<i class="fas fa-flag"></i>',            'label'=>'Review Moderation',       'href'=>'/pages/officer/reviews.php',        'key'=>'reviews'],
  ['icon'=>'<i class="fas fa-chart-bar"></i>',       'label'=>'System Analytics',        'href'=>'/pages/officer/analytics.php',      'key'=>'analytics'],
  ['icon'=>'<i class="fas fa-bell"></i>',            'label'=>'Notifications',           'href'=>'/pages/officer/notifications.php',  'key'=>'notifications'],
  ['icon'=>'<i class="fas fa-cog"></i>',             'label'=>'Profile',                 'href'=>'/pages/officer/profile.php',        'key'=>'profile'],
];

$learnerNav = [
  ['icon'=>'<i class="fas fa-chart-pie"></i>',      'label'=>'Dashboard',         'href'=>'/pages/learner/dashboard.php',     'key'=>'dashboard'],
  ['icon'=>'<i class="fas fa-book-open"></i>',       'label'=>'Browse Courses',    'href'=>'/pages/courses.php',               'key'=>'courses'],
  ['icon'=>'<i class="fas fa-graduation-cap"></i>',  'label'=>'My Enrolments',     'href'=>'/pages/learner/enrolments.php',    'key'=>'enrolments'],
  ['icon'=>'<i class="fas fa-receipt"></i>',         'label'=>'My Receipts',       'href'=>'/pages/learner/dashboard.php?tab=receipts',      'key'=>'receipts'],
  ['icon'=>'<i class="fas fa-bell"></i>',            'label'=>'Notifications',     'href'=>'/pages/learner/dashboard.php?tab=notifications', 'key'=>'notifications'],
];

$navItems = $sidebarRole === 'officer'
  ? $officerNav
  : ($sidebarRole === 'learner' ? $learnerNav : $providerNav);
$portalLabel = $sidebarRole === 'officer'
  ? 'OFFICER PORTAL'
  : ($sidebarRole === 'learner' ? 'LEARNER PORTAL' : 'PROVIDER PORTAL');
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div style="display:flex;align-items:center;gap:10px;">
      <img src="<?= APP_URL ?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img" style="width:34px;height:34px;">
      <div>
        <div class="sidebar-logo-text">EduSkill</div>
        <div class="sidebar-logo-sub"><?= $portalLabel ?></div>
      </div>
    </div>
    <div>
      <a href="<?= APP_URL . $notifHref ?>" class="notif-btn" title="Notifications" style="position:relative;">
        <i class="fas fa-bell"></i>
        <?php if ($unreadNotifs > 0): ?>
        <span class="notif-badge"><?= $unreadNotifs > 9 ? '9+' : $unreadNotifs ?></span>
        <?php endif; ?>
      </a>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="sidebar-section-label">Main Menu</div>
    <?php foreach ($navItems as $item): ?>
    <a href="<?= APP_URL . $item['href'] ?>"
       class="sidebar-item <?= $activePage === $item['key'] ? 'active' : '' ?>">
      <i style="width:20px;text-align:center;"><?= $item['icon'] ?></i>
      <span><?= $item['label'] ?></span>
    </a>
    <?php endforeach; ?>

    <div class="sidebar-divider"></div>
    <a href="<?= APP_URL ?>/auth/logout.php" class="sidebar-item" style="color:rgba(255,100,100,0.8);">
      <i style="width:20px;text-align:center;"><i class="fas fa-sign-out-alt"></i></i>
      <span>Logout</span>
    </a>
  </nav>

  <div class="sidebar-bottom">
    <div class="sidebar-user">
      <div class="avatar-circle"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></div>
      <div>
        <div class="sidebar-user-name"><?= htmlspecialchars($user['name'] ?? '') ?></div>
        <div class="sidebar-user-role"><?= ucfirst($sidebarRole) ?></div>
      </div>
    </div>
  </div>
</aside>
