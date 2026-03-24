<?php // pages/learner/enrolments.php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('learner');
$user   = Auth::user();
$filter = clean($_GET['status'] ?? '');
$where  = ["e.learner_id=?","e.status='paid'"]; $params = [$user['id']];
if ($filter === 'completed') { $where[] = "e.completed_at IS NOT NULL"; }
elseif ($filter === 'inprogress') { $where[] = "e.completed_at IS NULL"; }
$enrolments = DB::query("SELECT e.*,c.title,c.mode,c.duration,c.category,p.org_name as provider_name FROM enrolments e JOIN courses c ON c.id=e.course_id JOIN providers p ON p.id=c.provider_id WHERE ".implode(' AND ',$where)." ORDER BY e.enrolled_at DESC", $params);
$hasReviews = [];
foreach ($enrolments as $e) {
    if (DB::row("SELECT id FROM reviews WHERE learner_id=? AND course_id=?", [$user['id'], $e['course_id']])) {
        $hasReviews[$e['course_id']] = true;
    }
}
$pageTitle = 'My Enrolments';
$role = 'learner';
include '../../includes/header.php';
?>
<div class="container" style="padding:32px 24px;">
  <div class="flex-between mb-24">
    <h2>My Enrolments</h2>
    <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-primary btn-sm">Browse More Courses</a>
  </div>
  <!-- Tabs -->
  <div class="tabs" style="margin-bottom:24px;">
    <a href="?status=" class="tab-btn <?=!$filter?'active':''?>" style="text-decoration:none;">All</a>
    <a href="?status=inprogress" class="tab-btn <?=$filter==='inprogress'?'active':''?>" style="text-decoration:none;">In Progress</a>
    <a href="?status=completed" class="tab-btn <?=$filter==='completed'?'active':''?>" style="text-decoration:none;">Completed</a>
  </div>
  <?php if(empty($enrolments)): ?>
  <div class="empty-state card"><div class="empty-icon"><i class="fas fa-book-open"></i></div><div class="empty-title">No courses found</div><div class="empty-text">You haven't enrolled in any courses yet.</div><a href="<?=APP_URL?>/pages/courses.php" class="btn btn-primary mt-8">Browse Courses</a></div>
  <?php else: ?>
  <div style="display:flex;flex-direction:column;gap:16px;">
    <?php foreach($enrolments as $e): ?>
    <div class="card" style="display:flex;gap:16px;align-items:center;padding:16px;flex-wrap:wrap;">
      <div style="width:120px;height:80px;background:var(--black);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:28px;color:rgba(255,255,255,0.2);flex-shrink:0;"><i class="fas fa-book-open"></i></div>
      <div style="flex:1;min-width:200px;">
        <div style="font-weight:700;font-size:15px;margin-bottom:4px;"><?=htmlspecialchars($e['title'])?></div>
        <div style="font-size:12px;color:var(--text-3);margin-bottom:8px;"><?=htmlspecialchars($e['provider_name'])?></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <span class="badge badge-<?=$e['mode']?>"><?=ucfirst($e['mode'])?></span>
          <?php if($e['category']): ?><span class="badge badge-red"><?=esc_text($e['category'])?></span><?php endif; ?>
          <span class="badge <?=$e['completed_at']?'badge-approved':'badge-pending'?>"><?=$e['completed_at']?'Completed':'In Progress'?></span>
        </div>
      </div>
      <div style="text-align:right;flex-shrink:0;">
        <div style="font-size:18px;font-weight:800;color:var(--red);margin-bottom:4px;"><?=formatCurrency($e['amount_paid'])?></div>
        <div style="font-size:11px;color:var(--text-3);margin-bottom:12px;">Enrolled <?=date('d M Y',strtotime($e['enrolled_at']))?></div>
        <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
          <a href="<?=APP_URL?>/pages/course_detail.php?id=<?=$e['course_id']?>" class="btn btn-ghost btn-sm">View Course</a>
          <?php if(!$e['completed_at'] && !isset($hasReviews[$e['course_id']])): ?>
          <form method="POST" action="<?=APP_URL?>/api/mark_complete.php" style="display:inline;">
            <input type="hidden" name="enrolment_id" value="<?=$e['id']?>">
            <button type="submit" class="btn btn-outline btn-sm">Mark Complete</button>
          </form>
          <?php endif; ?>
          <?php if($e['completed_at'] && !isset($hasReviews[$e['course_id']])): ?>
          <a href="review.php?course_id=<?=$e['course_id']?>" class="btn btn-primary btn-sm">Write Review <i class="fas fa-star"></i></a>
          <?php elseif(isset($hasReviews[$e['course_id']])): ?>
          <a href="review.php?course_id=<?=$e['course_id']?>" class="btn btn-ghost btn-sm">Edit Review</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php include '../../includes/footer.php'; ?>
