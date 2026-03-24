<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');

$search = clean($_GET['search'] ?? '');
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20; $offset = ($page-1)*$perPage;

$where = ["u.role='learner'"]; $params = [];
if ($search) { $where[] = "(u.name LIKE ? OR u.email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = implode(' AND ', $where);

$total    = DB::row("SELECT COUNT(*) as c FROM users u WHERE $whereSQL", $params)['c'] ?? 0;
$learners = DB::query("SELECT u.*, (SELECT COUNT(*) FROM enrolments e WHERE e.learner_id=u.id AND e.status='paid') as enrol_count, (SELECT COALESCE(SUM(amount_paid),0) FROM enrolments e WHERE e.learner_id=u.id AND e.status='paid') as total_spent FROM users u WHERE $whereSQL ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset", $params);
$totalPages = ceil($total/$perPage);

// Handle suspend
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $lid = (int)($_POST['learner_id'] ?? 0);
    $act = clean($_POST['action'] ?? '');
    if ($lid && in_array($act,['suspend','activate'])) {
        $newStatus = $act === 'suspend' ? 'suspended' : 'active';
        DB::execute("UPDATE users SET status=? WHERE id=? AND role='learner'", [$newStatus,$lid]);
        header("Location: ".$_SERVER['PHP_SELF']."?msg=Learner+".ucfirst($newStatus)."."); exit;
    }
}

$pageTitle='All Learners'; $sidebarRole='officer'; $activePage='learners';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">Registered Learners</h3>
  <div style="display:flex;gap:8px;">
    <span class="badge badge-active" style="padding:8px 14px;"><?=DB::row("SELECT COUNT(*) as c FROM users WHERE role='learner' AND status='active'")['c']?> Active</span>
    <span class="badge badge-rejected" style="padding:8px 14px;"><?=DB::row("SELECT COUNT(*) as c FROM users WHERE role='learner' AND status='suspended'")['c']?> Suspended</span>
  </div>
</div>

<div style="padding:24px 32px;">
  <?php if(isset($_GET['msg'])): ?><div class="alert alert-success mb-16"><i class="fas fa-check-circle"></i><span><?=htmlspecialchars($_GET['msg'])?></span></div><?php endif; ?>

  <div class="filter-bar">
    <input type="text" id="lsearch" class="form-control" placeholder="Search by name or email..." value="<?=htmlspecialchars($search)?>" style="flex:1;">
    <button class="btn btn-primary btn-sm" onclick="window.location='?search='+encodeURIComponent(document.getElementById('lsearch').value)">Search</button>
    <a href="learners.php" class="btn btn-ghost btn-sm">Reset</a>
  </div>

  <div class="summary-bar">
    <span><i class="fas fa-users"></i> <strong><?=number_format($total)?></strong> learners found</span>
  </div>

  <div class="card card-red-top">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th class="sortable-th">Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th class="sortable-th">Registered</th>
            <th class="sortable-th">Enrolments</th>
            <th class="sortable-th">Total Spent</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($learners)): ?>
          <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-3);">No learners found.</td></tr>
          <?php else: ?>
          <?php foreach($learners as $i=>$l): ?>
          <tr>
            <td style="color:var(--text-3);"><?=$offset+$i+1?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:32px;height:32px;background:var(--red);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700;flex-shrink:0;"><?=strtoupper(substr($l['name'],0,1))?></div>
                <span style="font-weight:600;"><?=htmlspecialchars($l['name'])?></span>
              </div>
            </td>
            <td style="font-size:12px;"><?=htmlspecialchars($l['email'])?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=htmlspecialchars($l['phone']??'—')?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=date('d M Y',strtotime($l['created_at']))?></td>
            <td style="font-weight:600;"><?=number_format($l['enrol_count'])?></td>
            <td style="font-weight:600;color:var(--red);"><?=formatCurrency($l['total_spent'])?></td>
            <td><span class="badge badge-<?=$l['status']==='active'?'approved':'rejected'?>"><?=ucfirst($l['status'])?></span></td>
            <td>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?')">
                <input type="hidden" name="learner_id" value="<?=$l['id']?>">
                <input type="hidden" name="action" value="<?=$l['status']==='active'?'suspend':'activate'?>">
                <button type="submit" class="btn btn-ghost btn-sm" style="color:<?=$l['status']==='active'?'var(--red)':'var(--success)'?>;">
                  <i class="fas fa-<?=$l['status']==='active'?'ban':'check'?>"></i>
                  <?=$l['status']==='active'?'Suspend':'Activate'?>
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if($totalPages>1): ?>
    <div class="pagination">
      <div class="page-info">Page <?=$page?> of <?=$totalPages?></div>
      <?php if($page>1): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page-1]))?>" class="page-btn"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
      <?php for($pi=max(1,$page-2);$pi<=min($totalPages,$page+2);$pi++): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$pi]))?>" class="page-btn <?=$pi===$page?'active':''?>"><?=$pi?></a><?php endfor; ?>
      <?php if($page<$totalPages): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page+1]))?>" class="page-btn"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</div>
</div>
<?php include '../../includes/footer.php'; ?>
