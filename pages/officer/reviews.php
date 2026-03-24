<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');

// Handle actions
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $rid = (int)($_POST['review_id'] ?? 0);
    $act = clean($_POST['action'] ?? '');
    if ($rid && in_array($act,['approve','hide','flag'])) {
        $status = $act === 'approve' ? 'published' : ($act === 'hide' ? 'hidden' : 'flagged');
        DB::execute("UPDATE reviews SET status=? WHERE id=?", [$status,$rid]);
        // Update course avg rating
        $rev = DB::row("SELECT course_id FROM reviews WHERE id=?", [$rid]);
        if ($rev) DB::execute("UPDATE courses SET avg_rating=(SELECT COALESCE(AVG(rating),0) FROM reviews WHERE course_id=? AND status='published'), total_reviews=(SELECT COUNT(*) FROM reviews WHERE course_id=? AND status='published') WHERE id=?", [$rev['course_id'],$rev['course_id'],$rev['course_id']]);
    }
    header("Location: ".$_SERVER['PHP_SELF']."?msg=Review+updated.&filter=".clean($_GET['filter']??'')); exit;
}

$filter = clean($_GET['filter'] ?? 'all');
$page   = max(1,(int)($_GET['page']??1));
$perPage= 15; $offset=($page-1)*$perPage;

$where = ['1=1']; $params = [];
if ($filter === 'flagged')   { $where[] = "r.status='flagged'"; }
elseif ($filter === 'hidden'){ $where[] = "r.status='hidden'"; }
elseif ($filter === 'published'){ $where[] = "r.status='published'"; }
$whereSQL = implode(' AND ', $where);

$total   = DB::row("SELECT COUNT(*) as c FROM reviews r WHERE $whereSQL", $params)['c'] ?? 0;
$reviews = DB::query("SELECT r.*, u.name as learner_name, c.title as course_title, p.org_name as provider_name FROM reviews r JOIN users u ON u.id=r.learner_id JOIN courses c ON c.id=r.course_id JOIN providers p ON p.id=c.provider_id WHERE $whereSQL ORDER BY r.created_at DESC LIMIT $perPage OFFSET $offset", $params);
$totalPages = ceil($total/$perPage);

$counts = DB::row("SELECT SUM(status='published') as published, SUM(status='flagged') as flagged, SUM(status='hidden') as hidden, COUNT(*) as total FROM reviews");

$pageTitle='Review Moderation'; $sidebarRole='officer'; $activePage='reviews';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">Review Moderation</h3>
  <div style="display:flex;gap:8px;">
    <span class="badge badge-approved" style="padding:8px 14px;"><?=$counts['published']?> Published</span>
    <span class="badge badge-pending"  style="padding:8px 14px;"><?=$counts['flagged']?> Flagged</span>
    <span class="badge badge-draft"    style="padding:8px 14px;"><?=$counts['hidden']?> Hidden</span>
  </div>
</div>

<div style="padding:24px 32px;">
  <?php if(isset($_GET['msg'])): ?><div class="alert alert-success mb-16"><i class="fas fa-check-circle"></i><span><?=htmlspecialchars($_GET['msg'])?></span></div><?php endif; ?>

  <!-- Filter Tabs -->
  <div class="tabs mb-24">
    <?php foreach([
      ['all','All Reviews'],
      ['flagged','<i class="fas fa-flag"></i> Flagged ('.$counts['flagged'].')'],
      ['hidden','<i class="fas fa-eye-slash"></i> Hidden'],
      ['published','<i class="fas fa-check-circle"></i> Published'],
    ] as $f): ?>
    <a href="?filter=<?=$f[0]?>" class="tab-btn <?=$filter===$f[0]?'active':''?>" style="text-decoration:none;"><?=$f[1]?></a>
    <?php endforeach; ?>
  </div>

  <?php if(empty($reviews)): ?>
  <div class="empty-state card">
    <i class="fas fa-star" style="font-size:48px;color:var(--border);margin-bottom:16px;"></i>
    <div class="empty-title">No reviews found</div>
  </div>
  <?php else: ?>
  <div style="display:flex;flex-direction:column;gap:16px;">
    <?php foreach($reviews as $r): ?>
    <div class="card" style="border-left:4px solid <?=$r['status']==='flagged'?'var(--gold)':($r['status']==='hidden'?'var(--border)':'var(--success)')?>;">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div style="flex:1;min-width:0;">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;flex-wrap:wrap;">
            <div style="width:36px;height:36px;background:var(--red);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px;font-weight:700;flex-shrink:0;"><?=strtoupper(substr($r['learner_name'],0,1))?></div>
            <div>
              <div style="font-weight:600;font-size:13px;"><?=htmlspecialchars($r['learner_name'])?></div>
              <div style="font-size:11px;color:var(--text-3);"><?=date('d M Y H:i',strtotime($r['created_at']))?></div>
            </div>
            <div style="display:flex;gap:2px;">
              <?php for($s=1;$s<=5;$s++): ?>
              <i class="fas fa-star" style="font-size:12px;color:<?=$s<=$r['rating']?'var(--gold)':'var(--border)'?>;"></i>
              <?php endfor; ?>
            </div>
            <span class="badge badge-<?=$r['status']==='published'?'approved':($r['status']==='flagged'?'pending':'draft')?>"><?=ucfirst($r['status'])?></span>
          </div>
          <div style="font-size:12px;color:var(--text-3);margin-bottom:6px;">
            <i class="fas fa-book-open"></i> <?=htmlspecialchars($r['course_title'])?>
            &nbsp;|&nbsp; <i class="fas fa-building"></i> <?=htmlspecialchars($r['provider_name'])?>
          </div>
          <?php if($r['review_text']): ?>
          <p style="font-size:13px;color:var(--text-2);line-height:1.6;<?=$r['status']==='hidden'?'text-decoration:line-through;opacity:0.5':''?>"><?=htmlspecialchars($r['review_text'])?></p>
          <?php else: ?>
          <p style="font-size:13px;color:var(--text-3);font-style:italic;">No written review.</p>
          <?php endif; ?>
        </div>
        <!-- Actions -->
        <div style="display:flex;gap:8px;flex-shrink:0;flex-wrap:wrap;">
          <?php if($r['status']!=='published'): ?>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="review_id" value="<?=$r['id']?>">
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Approve</button>
          </form>
          <?php endif; ?>
          <?php if($r['status']!=='flagged'): ?>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="review_id" value="<?=$r['id']?>">
            <input type="hidden" name="action" value="flag">
            <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--gold);border-color:var(--gold);"><i class="fas fa-flag"></i> Flag</button>
          </form>
          <?php endif; ?>
          <?php if($r['status']!=='hidden'): ?>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Hide this review?')">
            <input type="hidden" name="review_id" value="<?=$r['id']?>">
            <input type="hidden" name="action" value="hide">
            <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--red);"><i class="fas fa-eye-slash"></i> Hide</button>
          </form>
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
<?php include '../../includes/footer.php'; ?>
