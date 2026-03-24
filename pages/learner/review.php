<?php // pages/learner/review.php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('learner');
$user     = Auth::user();
$courseId = (int)($_GET['course_id'] ?? 0);
$course   = DB::row("SELECT c.*,p.org_name as provider_name FROM courses c JOIN providers p ON p.id=c.provider_id WHERE c.id=?", [$courseId]);
$enrolment= $courseId ? DB::row("SELECT * FROM enrolments WHERE learner_id=? AND course_id=? AND status='paid'", [$user['id'],$courseId]) : null;
$existing = $courseId ? DB::row("SELECT * FROM reviews WHERE learner_id=? AND course_id=?", [$user['id'],$courseId]) : null;
if (!$course || !$enrolment) { header("Location: ".APP_URL."/pages/learner/enrolments.php"); exit; }
$state = 'form';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)($_POST['rating'] ?? 0);
    $text   = clean($_POST['review_text'] ?? '');
    if ($rating < 1 || $rating > 5) { $error = 'Please select a rating.'; }
    else {
        if ($existing) {
            DB::execute("UPDATE reviews SET rating=?,review_text=?,updated_at=NOW() WHERE id=?", [$rating,$text,$existing['id']]);
        } else {
            DB::insert("INSERT INTO reviews (course_id,learner_id,enrolment_id,rating,review_text) VALUES (?,?,?,?,?)", [$courseId,$user['id'],$enrolment['id'],$rating,$text]);
            DB::execute("UPDATE courses SET total_reviews=total_reviews+1, avg_rating=(SELECT AVG(rating) FROM reviews WHERE course_id=? AND status='published') WHERE id=?", [$courseId,$courseId]);
        }
        $state = 'success';
    }
}
$pageTitle = 'Rate & Review';
$role = 'learner';
include '../../includes/header.php';
?>
<div class="container-xs" style="padding:32px 24px;">
  <a href="enrolments.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to My Courses</a>
  <div class="card card-red-top" style="margin-top:16px;">
    <?php if($state === 'success'): ?>
    <div style="text-align:center;padding:32px 16px;">
      <div style="width:64px;height:64px;background:var(--success-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 16px;"><i class="fas fa-check"></i></div>
      <h3 style="color:var(--success);">Thank You!</h3>
      <p style="font-size:14px;color:var(--text-3);margin:10px 0 24px;">Your review has been published successfully.</p>
      <a href="enrolments.php" class="btn btn-primary">Back to My Courses</a>
    </div>
    <?php else: ?>
    <h3 style="margin-bottom:4px;">Rate & Review</h3>
    <p style="font-size:13px;color:var(--text-3);margin-bottom:20px;">Share your experience with other learners.</p>

    <div style="display:flex;gap:12px;align-items:center;padding:12px;background:var(--bg);border-radius:8px;margin-bottom:24px;">
      <div style="width:56px;height:40px;background:var(--black);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;"><i class="fas fa-book-open"></i></div>
      <div>
        <div style="font-weight:600;font-size:14px;"><?=htmlspecialchars($course['title'])?></div>
        <div style="font-size:12px;color:var(--text-3);"><?=htmlspecialchars($course['provider_name'])?></div>
      </div>
    </div>

    <?php if(isset($error)): ?><div class="alert alert-danger mb-16"><span><i class="fas fa-exclamation-triangle"></i></span><span><?=htmlspecialchars($error)?></span></div><?php endif; ?>

    <form method="POST">
      <div class="form-group" style="text-align:center;">
        <label class="form-label" style="display:block;text-align:center;margin-bottom:12px;">Your Rating <span class="req">*</span></label>
        <div class="star-rating-widget stars stars-lg" style="justify-content:center;">
          <?php for($s=1;$s<=5;$s++): ?>
          <span class="star <?=$existing&&$s<=$existing['rating']?'filled':''?>"><i class="fas fa-star"></i></span>
          <?php endfor; ?>
          <input type="hidden" name="rating" value="<?=$existing?$existing['rating']:0?>">
        </div>
        <div class="star-label" style="font-size:14px;font-weight:600;color:var(--red);margin-top:8px;min-height:20px;"><?php if($existing) echo ['','Poor','Fair','Good','Very Good','Excellent'][$existing['rating']] ?? ''; ?></div>
      </div>
      <div class="form-group">
        <label class="form-label">Written Review <span style="color:var(--text-3);font-weight:400">(Optional)</span></label>
        <textarea name="review_text" class="form-control" rows="5" placeholder="What did you think of this course? How was the content, instructor, and overall experience?" data-max-chars="500"><?=htmlspecialchars($existing?$existing['review_text']:'')?></textarea>
        <div style="text-align:right;"><span class="char-counter text-sm text-muted">0/500</span></div>
      </div>
      <div style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-primary btn-lg" style="flex:1;"><?=$existing?'Update Review':'Submit Review'?></button>
        <a href="enrolments.php" class="btn btn-ghost btn-lg">Cancel</a>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php include '../../includes/footer.php'; ?>
