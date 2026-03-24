<?php // pages/provider/enrolments.php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('provider');
$user     = Auth::user();
$provider = DB::row("SELECT * FROM providers WHERE user_id=? AND status='approved'", [$user['id']]);
if (!$provider) { header("Location: ".APP_URL."/pages/provider/pending.php"); exit; }

$courseFilter  = clean($_GET['course']  ?? '');
$statusFilter  = clean($_GET['status']  ?? '');
$dateFrom      = clean($_GET['date_from']?? '');
$dateTo        = clean($_GET['date_to']  ?? '');
$search        = clean($_GET['search']   ?? '');
$page = max(1,(int)($_GET['page']??1)); $perPage=20; $offset=($page-1)*$perPage;

$where  = ["e.provider_id=?"]; $params = [$provider['id']];
if ($courseFilter) { $where[] = "e.course_id=?";        $params[] = $courseFilter; }
if ($statusFilter) { $where[] = "e.status=?";           $params[] = $statusFilter; }
if ($dateFrom)     { $where[] = "DATE(e.enrolled_at)>=?";$params[] = $dateFrom; }
if ($dateTo)       { $where[] = "DATE(e.enrolled_at)<=?";$params[] = $dateTo; }
if ($search)       { $where[] = "(u.name LIKE ? OR u.email LIKE ? OR e.receipt_no LIKE ?)"; $params = array_merge($params,["%$search%","%$search%","%$search%"]); }
$sql    = "SELECT e.*,u.name as learner_name,u.email as learner_email,c.title as course_title FROM enrolments e JOIN users u ON u.id=e.learner_id JOIN courses c ON c.id=e.course_id WHERE ".implode(' AND ',$where);
$total  = DB::row("SELECT COUNT(*) as c FROM enrolments e JOIN users u ON u.id=e.learner_id JOIN courses c ON c.id=e.course_id WHERE ".implode(' AND ',$where), $params)['c']??0;
$enrolments = DB::query("$sql ORDER BY e.enrolled_at DESC LIMIT $perPage OFFSET $offset", $params);
$totalRevenue = DB::row("SELECT COALESCE(SUM(e.amount_paid),0) as s FROM enrolments e JOIN users u ON u.id=e.learner_id JOIN courses c ON c.id=e.course_id WHERE ".implode(' AND ',$where)." AND e.status='paid'", $params)['s']??0;
$myCourses = DB::query("SELECT id,title FROM courses WHERE provider_id=?", [$provider['id']]);
$totalPages = ceil($total/$perPage);

$pageTitle = 'Enrolments'; $sidebarRole='provider'; $activePage='enrolments';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">
<div class="page-title-bar">
  <h3 class="page-title">Enrolments</h3>
  <a href="?<?=http_build_query(array_merge($_GET,['export'=>'1']))?>" class="btn btn-dark btn-sm">Export CSV</a>
</div>
<div style="padding:24px 32px;">
  <!-- Filters -->
  <form method="GET" class="filter-bar">
    <input type="text" name="search" class="form-control" placeholder="Search learner, email, receipt..." value="<?=htmlspecialchars($search)?>" style="flex:2;min-width:180px;">
    <select name="course" class="form-control" style="width:auto;">
      <option value="">All Courses</option>
      <?php foreach($myCourses as $c): ?><option value="<?=$c['id']?>" <?=$courseFilter==$c['id']?'selected':''?>><?=htmlspecialchars($c['title'])?></option><?php endforeach; ?>
    </select>
    <select name="status" class="form-control" style="width:auto;">
      <option value="">All Status</option>
      <option value="paid"    <?=$statusFilter==='paid'?'selected':''?>>Paid</option>
      <option value="pending" <?=$statusFilter==='pending'?'selected':''?>>Pending</option>
    </select>
    <input type="date" name="date_from" class="form-control" value="<?=htmlspecialchars($dateFrom)?>" style="width:auto;">
    <input type="date" name="date_to"   class="form-control" value="<?=htmlspecialchars($dateTo)?>"   style="width:auto;">
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="?" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <!-- Summary -->
  <div class="summary-bar">
    <span><i class="fas fa-clipboard-list"></i> <strong><?=number_format($total)?></strong> enrolments</span><span class="sep">|</span>
    <span><i class="fas fa-dollar-sign"></i> Total Revenue: <strong><?=formatCurrency($totalRevenue)?></strong></span>
  </div>
  <!-- Table -->
  <div class="card card-red-top">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th class="sortable-th">Learner</th><th>Email</th><th class="sortable-th">Course</th><th class="sortable-th">Date</th><th>Amount</th><th>Receipt No.</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php if(empty($enrolments)): ?>
          <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-3);">No enrolments found.</td></tr>
          <?php else: ?>
          <?php foreach($enrolments as $i=>$e): ?>
          <tr>
            <td style="color:var(--text-3);"><?=($offset+$i+1)?></td>
            <td style="font-weight:600;"><?=htmlspecialchars($e['learner_name'])?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=htmlspecialchars($e['learner_email'])?></td>
            <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;"><?=htmlspecialchars($e['course_title'])?></td>
            <td style="font-size:12px;"><?=date('d M Y',strtotime($e['enrolled_at']))?></td>
            <td style="font-weight:700;color:var(--red);"><?=formatCurrency($e['amount_paid'])?></td>
            <td style="font-size:12px;font-family:monospace;"><?=htmlspecialchars($e['receipt_no'])?></td>
            <td><span class="badge badge-<?=$e['status']?>"><?=ucfirst($e['status'])?></span></td>
            <td><a href="<?=APP_URL?>/pages/learner/enrol.php?receipt=<?=$e['receipt_no']?>" class="btn btn-ghost btn-sm" style="font-size:11px;">Receipt</a></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if($totalPages>1): ?>
    <div class="pagination">
      <div class="page-info">Page <?=$page?> of <?=$totalPages?></div>
      <?php if($page>1): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page-1]))?>" class="page-btn"><i class="fas fa-arrow-left"></i></a><?php endif; ?>
      <?php for($pi=max(1,$page-2);$pi<=min($totalPages,$page+2);$pi++): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$pi]))?>" class="page-btn <?=$pi===$page?'active':''?>"><?=$pi?></a><?php endfor; ?>
      <?php if($page<$totalPages): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page+1]))?>" class="page-btn"><i class="fas fa-arrow-right"></i></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
