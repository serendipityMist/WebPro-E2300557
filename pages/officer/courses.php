<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');

$search   = clean($_GET['search']   ?? '');
$provider = clean($_GET['provider'] ?? '');
$category = clean($_GET['category'] ?? '');
$status   = clean($_GET['status']   ?? '');
$page     = max(1,(int)($_GET['page'] ?? 1));
$perPage  = 20; $offset = ($page-1)*$perPage;

$where  = ['1=1']; $params = [];
if ($search)   { $where[] = "c.title LIKE ?";         $params[] = "%$search%"; }
if ($provider) { $where[] = "c.provider_id=?";        $params[] = $provider; }
if ($category) { $where[] = "c.category=?";           $params[] = $category; }
if ($status)   { $where[] = "c.status=?";             $params[] = $status; }
$whereSQL = implode(' AND ', $where);

$total   = DB::row("SELECT COUNT(*) as c FROM courses c WHERE $whereSQL", $params)['c'] ?? 0;
$courses = DB::query("SELECT c.*, p.org_name as provider_name FROM courses c JOIN providers p ON p.id=c.provider_id WHERE $whereSQL ORDER BY c.created_at DESC LIMIT $perPage OFFSET $offset", $params);
$providers  = DB::query("SELECT id,org_name FROM providers WHERE status='approved' ORDER BY org_name");
$categories = DB::query("SELECT DISTINCT category FROM courses WHERE category IS NOT NULL ORDER BY category");
$totalPages = ceil($total/$perPage);

// Handle deactivate
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['deactivate_id'])) {
    DB::execute("UPDATE courses SET status='inactive' WHERE id=?", [(int)$_POST['deactivate_id']]);
    header("Location: ".$_SERVER['PHP_SELF']."?msg=Course+deactivated."); exit;
}

$pageTitle='All Courses'; $sidebarRole='officer'; $activePage='courses';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">All Courses</h3>
  <div style="display:flex;gap:8px;">
    <span class="badge badge-active" style="padding:8px 14px;"><?=DB::row("SELECT COUNT(*) as c FROM courses WHERE status='active'")['c']?> Active</span>
    <span class="badge badge-draft"  style="padding:8px 14px;"><?=DB::row("SELECT COUNT(*) as c FROM courses WHERE status='draft'")['c']?> Draft</span>
  </div>
</div>

<div style="padding:24px 32px;">
  <?php if(isset($_GET['msg'])): ?><div class="alert alert-success mb-16"><i class="fas fa-check-circle"></i><span><?=htmlspecialchars($_GET['msg'])?></span></div><?php endif; ?>

  <!-- Filters -->
  <form method="GET" class="filter-bar">
    <input type="text" name="search" class="form-control" placeholder="Search course title..." value="<?=htmlspecialchars($search)?>" style="flex:2;min-width:160px;">
    <select name="provider" class="form-control" style="width:auto;">
      <option value="">All Providers</option>
      <?php foreach($providers as $p): ?><option value="<?=$p['id']?>" <?=$provider==$p['id']?'selected':''?>><?=htmlspecialchars($p['org_name'])?></option><?php endforeach; ?>
    </select>
    <select name="category" class="form-control" style="width:auto;">
      <option value="">All Categories</option>
      <?php foreach($categories as $c): ?><option value="<?=$c['category']?>" <?=$category===$c['category']?'selected':''?>><?=esc_text($c['category'])?></option><?php endforeach; ?>
    </select>
    <select name="status" class="form-control" style="width:auto;">
      <option value="">All Status</option>
      <option value="active"   <?=$status==='active'?'selected':''?>>Active</option>
      <option value="draft"    <?=$status==='draft'?'selected':''?>>Draft</option>
      <option value="inactive" <?=$status==='inactive'?'selected':''?>>Inactive</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="courses.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>

  <div class="summary-bar">
    <span><i class="fas fa-book-open"></i> <strong><?=number_format($total)?></strong> courses found</span>
  </div>

  <div class="card card-red-top">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th class="sortable-th">Course Title</th>
            <th class="sortable-th">Provider</th>
            <th>Category</th>
            <th>Mode</th>
            <th class="sortable-th">Price (RM)</th>
            <th class="sortable-th">Enrolments</th>
            <th>Rating</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($courses)): ?>
          <tr><td colspan="10" style="text-align:center;padding:32px;color:var(--text-3);">No courses found.</td></tr>
          <?php else: ?>
          <?php foreach($courses as $i=>$c): ?>
          <tr>
            <td style="color:var(--text-3);"><?=$offset+$i+1?></td>
            <td style="font-weight:600;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=htmlspecialchars($c['title'])?></td>
            <td style="font-size:12px;"><?=htmlspecialchars($c['provider_name'])?></td>
            <td><span class="badge badge-red" style="font-size:10px;"><?=esc_text($c['category']??'—')?></span></td>
            <td><span class="badge badge-<?=$c['mode']?>" style="font-size:10px;"><?=ucfirst($c['mode'])?></span></td>
            <td style="font-weight:600;color:var(--red);"><?=number_format($c['price'],2)?></td>
            <td><?=number_format($c['total_enrolled'])?></td>
            <td>
              <div style="display:flex;align-items:center;gap:4px;">
                <i class="fas fa-star" style="color:var(--gold);font-size:11px;"></i>
                <span style="font-size:12px;"><?=number_format($c['avg_rating'],1)?></span>
              </div>
            </td>
            <td><span class="badge badge-<?=$c['status']?>"><?=ucfirst($c['status'])?></span></td>
            <td>
              <div style="display:flex;gap:6px;">
                <a href="<?=APP_URL?>/pages/course_detail.php?id=<?=$c['id']?>" class="btn btn-outline btn-sm" title="View"><i class="fas fa-eye"></i></a>
                <?php if($c['status']==='active'): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Deactivate this course?')">
                  <input type="hidden" name="deactivate_id" value="<?=$c['id']?>">
                  <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--red);" title="Deactivate"><i class="fas fa-ban"></i></button>
                </form>
                <?php endif; ?>
              </div>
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
