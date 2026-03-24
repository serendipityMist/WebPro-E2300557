<?php
require_once __DIR__ . '/../includes/config.php';
$id = (int)($_GET['id'] ?? 0);
$course = DB::row("SELECT c.*, p.org_name as provider_name, p.id as pid, p.description as provider_desc FROM courses c JOIN providers p ON p.id=c.provider_id WHERE c.id=? AND c.status='active'", [$id]);
if (!$course) { header("Location: ".APP_URL."/pages/courses.php"); exit; }
$reviews     = DB::query("SELECT r.*, u.name as learner_name FROM reviews r JOIN users u ON u.id=r.learner_id WHERE r.course_id=? AND r.status='published' ORDER BY r.created_at DESC LIMIT 10", [$id]);
$ratingDist  = DB::query("SELECT rating, COUNT(*) as cnt FROM reviews WHERE course_id=? GROUP BY rating ORDER BY rating DESC", [$id]);
$dist = []; foreach($ratingDist as $r) $dist[$r['rating']] = $r['cnt'];
$isEnrolled  = false;
$canReview   = false;
if (Auth::isLoggedIn() && Auth::role()==='learner') {
    $enrolment  = DB::row("SELECT * FROM enrolments WHERE learner_id=? AND course_id=?", [Auth::user()['id'], $id]);
    $isEnrolled = (bool)$enrolment;
    $hasReview  = $isEnrolled && DB::row("SELECT id FROM reviews WHERE learner_id=? AND course_id=?", [Auth::user()['id'], $id]);
    $canReview  = $isEnrolled && !$hasReview;
}
$pageTitle = htmlspecialchars($course['title']);
$role = 'public';
include '../includes/header.php';
?>

<!-- Breadcrumb -->
<div class="container"><div class="breadcrumb">
  <a href="<?=APP_URL?>">Home</a><span class="sep">›</span>
  <a href="<?=APP_URL?>/pages/courses.php">Courses</a><span class="sep">›</span>
  <?php if($course['category']): ?><a href="<?=APP_URL?>/pages/courses.php?category=<?=urlencode($course['category'])?>"><?=esc_text($course['category'])?></a><span class="sep">›</span><?php endif; ?>
  <span class="current"><?=htmlspecialchars($course['title'])?></span>
</div></div>

<!-- Hero Banner -->
<div style="background:var(--black);padding:40px 0;">
  <div class="container">
    <div style="display:grid;grid-template-columns:1fr 380px;gap:40px;align-items:center;">
      <div>
        <?php if($course['category']): ?><span class="badge badge-red" style="margin-bottom:12px;"><?=esc_text($course['category'])?></span><?php endif; ?>
        <h1 style="color:#fff;font-size:30px;margin-bottom:12px;line-height:1.3;"><?=htmlspecialchars($course['title'])?></h1>
        <p style="color:rgba(255,255,255,0.6);font-size:14px;margin-bottom:16px;line-height:1.6;"><?=htmlspecialchars(substr($course['description']??'',0,180))?>...</p>
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
          <div style="display:flex;align-items:center;gap:6px;">
            <div class="stars stars-sm">
              <?php for($s=1;$s<=5;$s++): ?><span class="star <?=$s<=$course['avg_rating']?'filled':''?>"><i class="fas fa-star"></i></span><?php endfor; ?>
            </div>
            <span style="color:var(--gold);font-weight:600;"><?=number_format($course['avg_rating'],1)?></span>
            <span style="color:rgba(255,255,255,0.4);font-size:13px;">(<?=$course['total_reviews']?> reviews)</span>
          </div>
          <span style="color:rgba(255,255,255,0.4);font-size:13px;"><i class="fas fa-users"></i> <?=$course['total_enrolled']?> enrolled</span>
          <span class="badge badge-<?=$course['mode']?>"><?=ucfirst($course['mode'])?></span>
        </div>
        <div style="margin-top:12px;font-size:13px;color:rgba(255,255,255,0.5);">
          By <span style="color:var(--red);font-weight:600;"><?=htmlspecialchars($course['provider_name'])?></span>
          <span class="verified-badge" style="margin-left:6px;"><i class="fas fa-check"></i> Verified</span>
        </div>
      </div>
      <!-- Thumbnail placeholder -->
      <div style="background:var(--charcoal);border-radius:12px;aspect-ratio:16/9;display:flex;align-items:center;justify-content:center;font-size:64px;color:rgba(255,255,255,0.15);"><i class="fas fa-book-open"></i></div>
    </div>
  </div>
</div>

<!-- Content -->
<div class="container" style="padding:32px 24px;">
  <div style="display:grid;grid-template-columns:1fr 360px;gap:32px;align-items:start;">

    <!-- Left: Tabs -->
    <div>
      <div class="tabs">
        <button class="tab-btn active" data-tab="tab-overview">Overview</button>
        <button class="tab-btn" data-tab="tab-reviews">Reviews (<?=$course['total_reviews']?>)</button>
        <button class="tab-btn" data-tab="tab-provider">Provider</button>
      </div>

      <!-- Overview -->
      <div id="tab-overview" class="tab-content active">
        <?php if($course['description']): ?>
        <div class="card mb-16">
          <h4 style="margin-bottom:12px;">Course Description</h4>
          <p style="font-size:14px;line-height:1.8;color:var(--text-2);"><?=nl2br(htmlspecialchars($course['description']))?></p>
        </div>
        <?php endif; ?>
        <div class="card mb-16">
          <h4 style="margin-bottom:16px;">Course Details</h4>
          <div class="grid-2">
            <?php foreach([
              ['⏱','Duration',$course['duration']??'—'],
              ['<i class="fas fa-globe"></i>','Mode',ucfirst($course['mode'])],
              ['<i class="fas fa-chart-bar"></i>','Level',ucfirst($course['level']??'All levels')],
              ['<i class="fas fa-comment-alt"></i>','Language',$course['language']??'English'],
              ['<i class="fas fa-graduation-cap"></i>','Certificate','Yes, upon completion'],
              ['<i class="fas fa-users"></i>','Max Participants',$course['max_participants']?number_format($course['max_participants']).' seats':'Unlimited'],
            ] as $d): ?>
            <div style="display:flex;gap:10px;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--border);">
              <span style="font-size:18px;"><?=$d[0]?></span>
              <div>
                <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.6px;color:var(--text-3);"><?=$d[1]?></div>
                <div style="font-size:13px;font-weight:500;"><?=htmlspecialchars($d[2])?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Reviews -->
      <div id="tab-reviews" class="tab-content">
        <div class="card mb-16">
          <div style="display:flex;gap:32px;align-items:center;margin-bottom:24px;flex-wrap:wrap;">
            <div style="text-align:center;">
              <div style="font-size:56px;font-weight:800;color:var(--red);line-height:1;"><?=number_format($course['avg_rating'],1)?></div>
              <div class="stars" style="justify-content:center;margin:6px 0;">
                <?php for($s=1;$s<=5;$s++): ?><span class="star <?=$s<=$course['avg_rating']?'filled':''?>"><i class="fas fa-star"></i></span><?php endfor; ?>
              </div>
              <div style="font-size:12px;color:var(--text-3);"><?=$course['total_reviews']?> reviews</div>
            </div>
            <div style="flex:1;min-width:200px;">
              <?php for($star=5;$star>=1;$star--): ?>
              <?php $cnt=$dist[$star]??0; $pct=$course['total_reviews']>0?round($cnt/$course['total_reviews']*100):0; ?>
              <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                <span style="font-size:12px;width:20px;"><?=$star?><i class="fas fa-star"></i></span>
                <div style="flex:1;background:var(--border);border-radius:4px;height:8px;">
                  <div style="background:var(--red);border-radius:4px;height:8px;width:<?=$pct?>%;"></div>
                </div>
                <span style="font-size:12px;color:var(--text-3);width:30px;"><?=$pct?>%</span>
              </div>
              <?php endfor; ?>
            </div>
          </div>

          <?php if($canReview): ?>
          <div class="alert alert-info mb-16"><span><i class="fas fa-circle-info"></i></span><span>You've completed this course. <a href="<?=APP_URL?>/pages/learner/review.php?course_id=<?=$id?>">Write a review <i class="fas fa-arrow-right"></i></a></span></div>
          <?php endif; ?>

          <?php if(empty($reviews)): ?>
          <div class="empty-state" style="padding:32px;"><div class="empty-icon" style="font-size:40px;"><i class="fas fa-star"></i></div><div class="empty-title">No reviews yet</div></div>
          <?php else: ?>
          <?php foreach($reviews as $r): ?>
          <div style="padding:16px 0;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
              <div class="avatar-circle" style="width:36px;height:36px;font-size:13px;"><?=strtoupper(substr($r['learner_name'],0,1))?></div>
              <div>
                <div style="font-weight:600;font-size:13px;"><?=htmlspecialchars($r['learner_name'])?></div>
                <div style="font-size:11px;color:var(--text-3);"><?=date('d M Y',strtotime($r['created_at']))?></div>
              </div>
              <div class="stars stars-sm" style="margin-left:auto;">
                <?php for($s=1;$s<=5;$s++): ?><span class="star <?=$s<=$r['rating']?'filled':''?>"><i class="fas fa-star"></i></span><?php endfor; ?>
              </div>
            </div>
            <?php if($r['review_text']): ?>
            <p style="font-size:13px;color:var(--text-2);line-height:1.7;"><?=htmlspecialchars($r['review_text'])?></p>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Provider -->
      <div id="tab-provider" class="tab-content">
        <div class="card">
          <div style="display:flex;gap:16px;align-items:flex-start;margin-bottom:16px;">
            <div style="width:72px;height:72px;background:var(--black);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:28px;flex-shrink:0;"><i class="fas fa-building"></i></div>
            <div>
              <h4><?=htmlspecialchars($course['provider_name'])?></h4>
              <span class="verified-badge"><i class="fas fa-check"></i> Ministry Approved Provider</span>
            </div>
          </div>
          <?php if($course['provider_desc']): ?>
          <p style="font-size:13px;color:var(--text-2);line-height:1.7;margin-bottom:16px;"><?=htmlspecialchars($course['provider_desc'])?></p>
          <?php endif; ?>
          <a href="<?=APP_URL?>/pages/courses.php?provider=<?=$course['pid']?>" class="btn btn-outline btn-sm">View All Courses by This Provider <i class="fas fa-arrow-right"></i></a>
        </div>
      </div>
    </div>

    <!-- Right: Enrolment Card (sticky) -->
    <div style="position:sticky;top:80px;">
      <div class="card card-red-top">
        <div style="background:var(--black);border-radius:8px;aspect-ratio:16/9;display:flex;align-items:center;justify-content:center;font-size:40px;color:rgba(255,255,255,0.2);margin-bottom:16px;"><i class="fas fa-book-open"></i></div>
        <div style="display:flex;align-items:baseline;gap:10px;margin-bottom:4px;">
          <div style="font-size:28px;font-weight:800;color:var(--red);"><?=formatCurrency($course['price'])?></div>
          <?php if($course['original_price'] && $course['original_price'] > $course['price']): ?>
          <div style="font-size:14px;color:var(--text-3);text-decoration:line-through;"><?=formatCurrency($course['original_price'])?></div>
          <?php endif; ?>
        </div>
        <div class="divider"></div>

        <?php if($isEnrolled): ?>
        <div class="alert alert-success mb-12"><span><i class="fas fa-check"></i></span><span>You are enrolled in this course.</span></div>
        <a href="<?=APP_URL?>/pages/learner/enrolments.php" class="btn btn-dark btn-full">Go to My Courses</a>
        <?php elseif(!Auth::isLoggedIn()): ?>
        <a href="<?=APP_URL?>/auth/login.php" class="btn btn-primary btn-full btn-lg" style="margin-bottom:10px;">Login to Enrol</a>
        <a href="<?=APP_URL?>/auth/register.php" class="btn btn-outline btn-full">Create Free Account</a>
        <?php else: ?>
        <a href="<?=APP_URL?>/pages/learner/enrol.php?course_id=<?=$id?>" class="btn btn-primary btn-full btn-lg" style="margin-bottom:10px;">Enrol Now</a>
        <button class="btn btn-outline btn-full btn-sm"><i class="far fa-heart"></i> Add to Wishlist</button>
        <?php endif; ?>

        <div class="divider"></div>
        <div style="display:flex;flex-direction:column;gap:8px;font-size:12px;color:var(--text-3);">
          <?php foreach([['<i class="fas fa-globe"></i>','Mode',ucfirst($course['mode'])],['⏱','Duration',$course['duration']??'—'],['<i class="fas fa-graduation-cap"></i>','Certificate','Included'],['<i class="fas fa-calendar-alt"></i>','Enrol','Anytime']] as $d): ?>
          <div style="display:flex;justify-content:space-between;">
            <span><?=$d[0]?> <?=$d[1]?></span>
            <span style="font-weight:500;color:var(--text);"><?=htmlspecialchars($d[2])?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <div style="margin-top:14px;text-align:center;font-size:11px;color:var(--text-3);">
          <i class="fas fa-lock"></i> Secure payment · Official receipt provided
        </div>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
