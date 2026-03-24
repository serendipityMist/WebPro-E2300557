<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');
$user = Auth::user();

// Mark all as read
if (isset($_GET['mark_all'])) {
    DB::execute("UPDATE notifications SET is_read=1 WHERE user_id=?", [$user['id']]);
    header("Location: notifications.php"); exit;
}
// Mark single
if (isset($_GET['mark'])) {
    DB::execute("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?", [(int)$_GET['mark'], $user['id']]);
}
// Delete
if (isset($_GET['delete'])) {
    DB::execute("DELETE FROM notifications WHERE id=? AND user_id=?", [(int)$_GET['delete'], $user['id']]);
    header("Location: notifications.php"); exit;
}

$filter = clean($_GET['filter'] ?? 'all');
$where  = ["user_id=?"]; $params = [$user['id']];
if ($filter === 'unread')  { $where[] = "is_read=0"; }
elseif ($filter !== 'all') { $where[] = "type=?"; $params[] = $filter; }

$notifications = DB::query("SELECT * FROM notifications WHERE ".implode(' AND ',$where)." ORDER BY created_at DESC", $params);
$unreadCount   = DB::row("SELECT COUNT(*) as c FROM notifications WHERE user_id=? AND is_read=0", [$user['id']])['c'] ?? 0;

// Officer-specific: pending provider count
$pendingCount = DB::row("SELECT COUNT(*) as c FROM providers WHERE status='pending'")['c'] ?? 0;

$pageTitle   = 'Notifications';
$sidebarRole = 'officer';
$activePage  = 'notifications';
$hideTopNavbar = true;
include '../../includes/header.php';

$typeIcons  = ['enrolment'=>'<i class="fas fa-book-open"></i>','review'=>'<i class="fas fa-star"></i>','approval'=>'<i class="fas fa-building"></i>','system'=>'<i class="fas fa-cog"></i>','report'=>'<i class="fas fa-chart-bar"></i>'];
$typeColors = ['enrolment'=>'badge-active','review'=>'badge-gold','approval'=>'badge-pending','system'=>'badge-draft','report'=>'badge-online'];
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <div>
    <h3 class="page-title">Notifications
      <?php if($unreadCount > 0): ?>
      <span class="badge badge-red" style="font-size:12px;vertical-align:middle;margin-left:8px;"><?=$unreadCount?></span>
      <?php endif; ?>
    </h3>
  </div>
  <?php if($unreadCount > 0): ?>
  <a href="?mark_all=1" class="btn btn-outline btn-sm"><i class="fas fa-check"></i> Mark All as Read</a>
  <?php endif; ?>
</div>

<div style="padding:24px 32px;">

  <!-- Pending providers alert -->
  <?php if($pendingCount > 0): ?>
  <div class="alert alert-warning mb-24" style="justify-content:space-between;align-items:center;">
    <div style="display:flex;gap:10px;align-items:center;">
      <span style="font-size:18px;"><i class="fas fa-exclamation-triangle"></i></span>
      <span><strong><?=$pendingCount?> provider registration<?=$pendingCount!==1?'s':''?></strong> awaiting your review.</span>
    </div>
    <a href="<?=APP_URL?>/pages/officer/providers.php?status=pending" class="btn btn-dark btn-sm" style="flex-shrink:0;">Review Now <i class="fas fa-arrow-right"></i></a>
  </div>
  <?php endif; ?>

  <!-- Filter Tabs -->
  <div class="tabs mb-24">
    <?php foreach([
      ['all',      'All'],
      ['unread',   'Unread'.($unreadCount > 0 ? ' ('.$unreadCount.')' : '')],
      ['approval', '<i class="fas fa-building"></i> Approvals'],
      ['system',   '<i class="fas fa-cog"></i> System'],
      ['report',   '<i class="fas fa-chart-bar"></i> Reports'],
    ] as $f): ?>
    <a href="?filter=<?=$f[0]?>" class="tab-btn <?=$filter===$f[0]?'active':''?>" style="text-decoration:none;"><?=$f[1]?></a>
    <?php endforeach; ?>
  </div>

  <?php if(empty($notifications)): ?>
  <div class="empty-state card">
    <div class="empty-icon"><i class="fas fa-bell"></i></div>
    <div class="empty-title">No notifications</div>
    <div class="empty-text"><?=$filter==='unread' ? "You're all caught up!" : "No notifications yet."?></div>
    <?php if($filter !== 'all'): ?><a href="notifications.php" class="btn btn-outline mt-8">View All</a><?php endif; ?>
  </div>

  <?php else: ?>
  <div class="card" style="padding:0;overflow:hidden;">
    <?php foreach($notifications as $i => $n):
      $isUnread = !$n['is_read'];
      $icon  = $typeIcons[$n['type']]  ?? '<i class="fas fa-bell"></i>';
      $color = $typeColors[$n['type']] ?? 'badge-draft';
    ?>
    <div style="
      display:flex;align-items:flex-start;gap:14px;padding:16px 20px;
      border-bottom:<?=$i < count($notifications)-1 ? '1px solid var(--border)':'none'?>;
      background:<?=$isUnread ? 'rgba(31,163,74,0.06)':'var(--card)'?>;
      position:relative;
    ">
      <?php if($isUnread): ?>
      <div style="position:absolute;left:0;top:0;bottom:0;width:3px;background:var(--red);border-radius:0 2px 2px 0;"></div>
      <?php endif; ?>

      <div style="width:40px;height:40px;border-radius:50%;flex-shrink:0;background:<?=$isUnread?'rgba(31,163,74,0.14)':'var(--bg)'?>;display:flex;align-items:center;justify-content:center;font-size:18px;margin-left:<?=$isUnread?'8px':'0'?>;"><?=$icon?></div>

      <div style="flex:1;min-width:0;">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;flex-wrap:wrap;">
          <span style="font-size:14px;font-weight:<?=$isUnread?'600':'400'?>;color:var(--text);"><?=htmlspecialchars($n['title'])?></span>
          <span class="badge <?=$color?>" style="font-size:10px;"><?=ucfirst($n['type'])?></span>
          <?php if($isUnread): ?><span class="badge badge-red" style="font-size:10px;">New</span><?php endif; ?>
        </div>
        <?php if($n['message']): ?>
        <p style="font-size:13px;color:var(--text-2);margin-bottom:6px;line-height:1.5;"><?=htmlspecialchars($n['message'])?></p>
        <?php endif; ?>
        <div style="display:flex;align-items:center;gap:12px;">
          <span style="font-size:11px;color:var(--text-3);"><i class="fas fa-clock"></i> <?=timeAgo($n['created_at'])?></span>
          <?php if($isUnread): ?><a href="?mark=<?=$n['id']?>&filter=<?=$filter?>" style="font-size:11px;color:var(--red);">Mark as read</a><?php endif; ?>
          <?php if($n['link']): ?><a href="<?=htmlspecialchars($n['link'])?>" style="font-size:11px;color:var(--info);">View <i class="fas fa-arrow-right"></i></a><?php endif; ?>
        </div>
      </div>

      <a href="?delete=<?=$n['id']?>&filter=<?=$filter?>" onclick="return confirm('Delete this notification?')" style="flex-shrink:0;color:var(--text-3);font-size:18px;padding:4px;text-decoration:none;line-height:1;" title="Delete"><i class="fas fa-times"></i></a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>
</div>
</div>
<?php include '../../includes/footer.php'; ?>