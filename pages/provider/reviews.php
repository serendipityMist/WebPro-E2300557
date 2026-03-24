<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('provider');
$user     = Auth::user();
$provider = DB::row("SELECT * FROM providers WHERE user_id=? AND status='approved'", [$user['id']]);
if (!$provider) { header("Location: ".APP_URL."/pages/provider/pending.php"); exit; }

$courseFilter = clean($_GET['course']  ?? '');
$ratingFilter = clean($_GET['rating']  ?? '');
$sort         = clean($_GET['sort']    ?? 'newest');
$page  = max(1,(int)($_GET['page']??1));
$perPage = 15; $offset = ($page-1)*$perPage;

$where  = ["c.provider_id=?","r.status='published'"]; $params = [$provider['id']];
if ($courseFilter) { $where[] = "r.course_id=?";  $params[] = $courseFilter; }
if ($ratingFilter) { $where[] = "r.rating=?";     $params[] = $ratingFilter; }
$whereSQL = implode(' AND ', $where);
$orderSQL = $sort==='highest' ? 'r.rating DESC' : ($sort==='lowest' ? 'r.rating ASC' : 'r.created_at DESC');

$total   = DB::row("SELECT COUNT(*) as c FROM reviews r JOIN courses c ON c.id=r.course_id WHERE $whereSQL", $params)['c'] ?? 0;
$reviews = DB::query("SELECT r.*, u.name as learner_name, c.title as course_title FROM reviews r JOIN courses c ON c.id=r.course_id JOIN users u ON u.id=r.learner_id WHERE $whereSQL ORDER BY $orderSQL LIMIT $perPage OFFSET $offset", $params);
$totalPages = ceil($total/$perPage);

$overallRating = DB::row("SELECT COALESCE(AVG(r.rating),0) as avg, COUNT(r.id) as total FROM reviews r JOIN courses c ON c.id=r.course_id WHERE c.provider_id=? AND r.status='published'", [$provider['id']]);
$ratingDist    = DB::query("SELECT r.rating, COUNT(*) as cnt FROM reviews r JOIN courses c ON c.id=r.course_id WHERE c.provider_id=? AND r.status='published' GROUP BY r.rating ORDER BY r.rating DESC", [$provider['id']]);
$dist = []; foreach($ratingDist as $rd) $dist[$rd['rating']] = $rd['cnt'];
$myCourses = DB::query("SELECT id,title FROM courses WHERE provider_id=?", [$provider['id']]);

$pageTitle='Reviews & Ratings'; $sidebarRole='provider'; $activePage='reviews';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">Reviews & Ratings</h3>
</div>

<div style="padding:24px 32px;">

  <!-- Overview Card -->
  <div class="card card-red-top mb-24">
    <div style="display:flex;gap:40px;align-items:center;flex-wrap:wrap;">
      <div style="text-align:center;flex-shrink:0;">
        <div style="font-size:56px;font-weight:800;color:var(--red);line-height:1;"><?=number_format($overallRating['avg'],1)?></div>
        <div style="display:flex;gap:3px;justify-content:center;margin:8px 0;">
          <?php for($s=1;$s<=5;$s++): ?><i class="fas fa-star" style="color:<?=$s<=$overallRating['avg']?'var(--gold)':'var(--border)'?>;font-size:16px;"></i><?php endfor; ?>
        </div>
        <div style="font-size:13px;color:var(--text-3);"><?=number_format($overallRating['total'])?> total reviews</div>
      </div>
      <div style="flex:1;min-width:200px;">
        <?php for($star=5;$star>=1;$star--): ?>
        <?php $cnt=$dist[$star]??0; $pct=$overallRating['total']>0?round($cnt/$overallRating['total']*100):0; ?>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
          <span style="font-size:12px;width:14px;text-align:right;"><?=$star?></span>
          <i class="fas fa-star" style="color:var(--gold);font-size:11px;"></i>
          <div style="flex:1;background:var(--border);border-radius:4px;height:8px;overflow:hidden;">
            <div style="background:var(--red);border-radius:4px;height:8px;width:<?=$pct?>%;"></div>
          </div>
          <span style="font-size:12px;color:var(--text-3);width:32px;"><?=$pct?>%</span>
          <span style="font-size:11px;color:var(--text-3);width:24px;">(<?=$cnt?>)</span>
        </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" class="filter-bar">
    <select name="course" class="form-control" style="width:auto;">
      <option value="">All Courses</option>
      <?php foreach($myCourses as $c): ?><option value="<?=$c['id']?>" <?=$courseFilter==$c['id']?'selected':''?>><?=htmlspecialchars($c['title'])?></option><?php endforeach; ?>
    </select>
    <select name="rating" class="form-control" style="width:auto;">
      <option value="">All Ratings</option>
      <?php for($r=5;$r>=1;$r--): ?><option value="<?=$r?>" <?=$ratingFilter==$r?'selected':''?>><?=$r?> Star<?=$r!==1?'s':''?></option><?php endfor; ?>
    </select>
    <select name="sort" class="form-control" style="width:auto;">
      <option value="newest"  <?=$sort==='newest'?'selected':''?>>Newest First</option>
      <option value="highest" <?=$sort==='highest'?'selected':''?>>Highest Rating</option>
      <option value="lowest"  <?=$sort==='lowest'?'selected':''?>>Lowest Rating</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="reviews.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>

  <?php if(empty($reviews)): ?>
  <div class="empty-state card">
    <i class="fas fa-star" style="font-size:48px;color:var(--border);margin-bottom:16px;"></i>
    <div class="empty-title">No reviews yet</div>
    <div class="empty-text">Reviews from learners will appear here after they complete your courses.</div>
  </div>
  <?php else: ?>
  <div style="display:flex;flex-direction:column;gap:14px;">
    <?php foreach($reviews as $r): ?>
    <div class="card">
      <div style="display:flex;gap:12px;align-items:flex-start;">
        <div style="width:40px;height:40px;background:var(--red);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;font-weight:700;flex-shrink:0;"><?=strtoupper(substr($r['learner_name'],0,1))?></div>
        <div style="flex:1;">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;flex-wrap:wrap;">
            <span style="font-weight:600;font-size:13px;"><?=htmlspecialchars($r['learner_name'])?></span>
            <div style="display:flex;gap:2px;">
              <?php for($s=1;$s<=5;$s++): ?><i class="fas fa-star" style="font-size:12px;color:<?=$s<=$r['rating']?'var(--gold)':'var(--border)'?>;"></i><?php endfor; ?>
            </div>
            <span style="font-size:11px;color:var(--text-3);"><?=date('d M Y',strtotime($r['created_at']))?></span>
          </div>
          <div style="font-size:11px;color:var(--text-3);margin-bottom:6px;">
            <i class="fas fa-book-open"></i> <?=htmlspecialchars($r['course_title'])?>
          </div>
          <?php if($r['review_text']): ?>
          <p style="font-size:13px;color:var(--text-2);line-height:1.6;"><?=htmlspecialchars($r['review_text'])?></p>
          <?php else: ?>
          <p style="font-size:12px;color:var(--text-3);font-style:italic;">No written review provided.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if($totalPages>1): ?>
  <div class="pagination mt-24">
    <div class="page-info">Page <?=$page?> of <?=$totalPages?></div>
    <?php if($page>1): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page-1]))?>" class="page-btn"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
    <?php for($pi=max(1,$page-2);$pi<=min($totalPages,$page+2);$pi++): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$pi]))?>" class="page-btn <?=$pi===$page?'active':''?>"><?=$pi?></a><?php endfor; ?>
    <?php if($page<$totalPages): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$page+1]))?>" class="page-btn"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
</div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
