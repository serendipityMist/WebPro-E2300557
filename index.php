<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'EduSkill Marketplace — Upskill. Reskill. Grow.';
$role = 'public';

// Fetch stats
$stats = [
  'courses'   => DB::row("SELECT COUNT(*) as c FROM courses WHERE status='active'")['c'] ?? 0,
  'providers' => DB::row("SELECT COUNT(*) as c FROM providers WHERE status='approved'")['c'] ?? 0,
  'learners'  => DB::row("SELECT COUNT(*) as c FROM users WHERE role='learner'")['c'] ?? 0,
  'enrolments'=> DB::row("SELECT COUNT(*) as c FROM enrolments WHERE status='paid'")['c'] ?? 0,
];
$featured = DB::query("SELECT c.*, p.org_name as provider_name FROM courses c JOIN providers p ON c.provider_id=p.id WHERE c.status='active' ORDER BY c.total_enrolled DESC LIMIT 4");
include 'includes/header.php';
?>

<!-- Hero — full-width slider (CSS circles, stars & rings — no external images) -->
<section class="hero-full" data-hero-slider>
  <div class="hero-full-backgrounds" aria-hidden="true">
    <div class="hero-slide hero-slide-bg active">
      <div class="hero-graphic hero-graphic--orbit">
        <span class="hg-orbit hg-orbit--1"></span>
        <span class="hg-orbit hg-orbit--2"></span>
        <span class="hg-orbit hg-orbit--3"></span>
        <span class="hg-dot hg-dot--1"></span>
        <span class="hg-dot hg-dot--2"></span>
      </div>
    </div>
    <div class="hero-slide hero-slide-bg">
      <div class="hero-graphic hero-graphic--stars">
        <span class="hg-star hg-star--1"></span>
        <span class="hg-star hg-star--2"></span>
        <span class="hg-star hg-star--3"></span>
        <span class="hg-star hg-star--4"></span>
        <span class="hg-star hg-star--5"></span>
        <span class="hg-star hg-star--6"></span>
        <span class="hg-star hg-star--7"></span>
        <span class="hg-star hg-star--8"></span>
      </div>
    </div>
    <div class="hero-slide hero-slide-bg">
      <div class="hero-graphic hero-graphic--rings">
        <span class="hg-ring hg-ring--1"></span>
        <span class="hg-ring hg-ring--2"></span>
        <span class="hg-ring hg-ring--3"></span>
        <span class="hg-blob"></span>
      </div>
    </div>
  </div>
  <div class="hero-full-scrim" aria-hidden="true"></div>

  <div class="hero-full-body">
    <div class="container">
      <div class="hero-full-layout">
        <div class="hero-full-main">
          <div class="badge badge-red" style="margin-bottom:18px;font-size:12px;">
            <i class="fas fa-landmark"></i> Ministry of Human Resources | Malaysia
          </div>
          <h1 style="color:#fff;font-size:52px;font-weight:800;line-height:1.1;margin-bottom:20px;">
            Upskill.<br>Reskill.<br><span style="color:var(--red);">Grow.</span>
          </h1>
          <p style="color:rgba(255,255,255,0.85);font-size:16px;line-height:1.7;margin-bottom:28px;max-width:520px;">
            Discover certified short courses and workshops from government-approved training providers across Malaysia.
          </p>
          <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:28px;">
            <a href="pages/courses.php" class="btn btn-primary btn-lg">Browse Courses</a>
            <a href="auth/register_provider.php" class="btn btn-lg" style="border:2px solid rgba(255,255,255,0.4);color:#fff;background:transparent;">Register as Provider</a>
          </div>
          <div style="display:flex;gap:16px;flex-wrap:wrap;">
            <?php foreach([['500+','Courses'],['200+','Providers'],['10K+','Learners']] as $b): ?>
            <div class="badge" style="background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.85);font-size:13px;padding:8px 14px;border:1px solid rgba(255,255,255,0.12);">
              <strong style="color:#fff"><?=$b[0]?></strong>&nbsp;<?=$b[1]?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="hero-spotlight" aria-label="Highlights">
          <div class="hero-spotlight-inner">
            <div class="hero-spotlight-label">
              <i class="fas fa-sparkles" style="color:var(--red)"></i> Highlights
            </div>

            <div class="hero-caption-stack">
              <div class="hero-caption-item active" data-hero-caption>
                <div class="hero-slide-kicker"><i class="fas fa-laptop-code"></i> Skill Tracks</div>
                <div class="hero-slide-title">Build In-Demand Digital Skills</div>
                <div class="hero-slide-text">Join expert-led online and hybrid courses for IT, business, and leadership.</div>
              </div>
              <div class="hero-caption-item" data-hero-caption>
                <div class="hero-slide-kicker"><i class="fas fa-shield-check"></i> Trusted Platform</div>
                <div class="hero-slide-title">Government-Verified Training Providers</div>
                <div class="hero-slide-text">Learn confidently from approved organisations with quality assurance.</div>
              </div>
              <div class="hero-caption-item" data-hero-caption>
                <div class="hero-slide-kicker"><i class="fas fa-certificate"></i> Career Growth</div>
                <div class="hero-slide-title">Earn Certificates That Matter</div>
                <div class="hero-slide-text">Complete practical courses and strengthen your career opportunities.</div>
              </div>
            </div>

            <div class="hero-spotlight-actions">
              <a href="pages/courses.php" class="btn btn-outline btn-sm">
                <i class="fas fa-circle-nodes" style="margin-right:6px;"></i> Explore Courses
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <button type="button" class="hero-slider-control prev" data-hero-prev aria-label="Previous slide">
    <i class="fas fa-chevron-left"></i>
  </button>
  <button type="button" class="hero-slider-control next" data-hero-next aria-label="Next slide">
    <i class="fas fa-chevron-right"></i>
  </button>

  <div class="hero-slider-dots">
    <button type="button" class="hero-dot active" aria-label="Slide 1"></button>
    <button type="button" class="hero-dot" aria-label="Slide 2"></button>
    <button type="button" class="hero-dot" aria-label="Slide 3"></button>
  </div>
</section>

<!-- Stats Bar -->
<section class="home-stats">
  <div class="container">
    <?php
    $statItems = [
      ['number'=>$stats['courses'],   'label'=>'Active Courses',    'icon'=>'<i class="fas fa-book-open"></i>'],
      ['number'=>$stats['providers'], 'label'=>'Verified Providers', 'icon'=>'<i class="fas fa-building"></i>'],
      ['number'=>$stats['learners'],  'label'=>'Learners Enrolled',  'icon'=>'<i class="fas fa-user"></i>'],
      ['number'=>$stats['enrolments'],'label'=>'Certifications',     'icon'=>'<i class="fas fa-graduation-cap"></i>'],
    ];
    ?>
    <div class="home-stats-grid">
      <?php foreach($statItems as $s): ?>
        <div class="stat-card">
          <div class="stat-icon"><?=$s['icon']?></div>
          <div class="stat-number"><?=number_format($s['number'])?></div>
          <div class="stat-label"><?=$s['label']?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Features -->
<section class="home-features">
  <div class="container">
    <div class="home-section-head">
      <div class="label-caps" style="color:var(--red);margin-bottom:8px;">Why Choose EduSkill?</div>
      <h2>Everything You Need to Upskill</h2>
      <p class="home-section-sub">A government-backed learning marketplace built for trust, clarity, and career growth.</p>
    </div>

    <div class="home-features-grid">
      <?php foreach([
        ['<i class="fas fa-shield-alt"></i>','Verified Providers','All training providers are registered and approved by the Ministry of Human Resources before listing courses.'],
        ['<i class="fas fa-receipt"></i>','Official Receipts','Every enrolment comes with an official government-recognised digital receipt and certificate.'],
        ['<i class="fas fa-bullseye"></i>','Flexible Learning','Choose from online, physical, or hybrid courses that fit your schedule and learning style.'],
      ] as $f): ?>
      <div class="feature-card">
        <div class="feature-card-top">
          <div class="feature-icon"><?=$f[0]?></div>
          <div class="feature-title"><?=$f[1]?></div>
        </div>
        <div class="feature-divider"></div>
        <div class="feature-desc"><?=$f[2]?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Popular Courses -->
<section class="home-popular">
  <div class="container">
    <div class="flex-between mb-32 home-popular-head">
      <div>
        <div class="label-caps" style="color:var(--red);margin-bottom:4px;">Trending Now</div>
        <h2>Popular Courses</h2>
      </div>
      <a href="pages/courses.php" class="btn btn-outline">View All Courses <i class="fas fa-arrow-right"></i></a>
    </div>

    <div class="home-popular-panel">
      <?php if(empty($featured)): ?>
        <div class="empty-state">
          <div class="empty-icon"><i class="fas fa-book-open"></i></div>
          <div class="empty-title">No courses yet</div>
          <div class="empty-text">Courses will appear here once providers list them.</div>
        </div>
      <?php else: ?>
        <div class="grid-4 home-popular-grid" style="grid-template-columns:repeat(4,1fr);">
          <?php foreach($featured as $c): ?>
          <div class="course-card home-course-card">
            <div class="course-thumb">
              <div class="course-thumb-placeholder">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span>Course</span>
            </div>
              <div class="course-thumb-badge"><span class="badge badge-red"><?=esc_text($c['category']??'General')?></span></div>
            </div>
            <div class="course-body">
              <div class="course-title"><?=htmlspecialchars($c['title'])?></div>
              <div class="course-provider">
                <?=htmlspecialchars($c['provider_name'])?>
                <span class="verified-badge"><i class="fas fa-check"></i> Verified</span>
              </div>
              <div class="course-meta">
                <span class="stars stars-sm">
                  <?php for($s=1;$s<=5;$s++): ?>
                  <span class="star <?=$s<=$c['avg_rating']?'filled':''?>"><i class="fas fa-star"></i></span>
                  <?php endfor; ?>
                </span>
                <span style="font-size:11px;">(<?=$c['total_reviews']?>)</span>
              </div>
              <div class="course-meta">
                <span class="badge badge-<?=strtolower($c['mode'])?>"><?=ucfirst($c['mode'])?></span>
                <span><?=$c['duration']?></span>
              </div>
            </div>
            <div class="course-footer">
              <div class="course-price"><?=formatCurrency($c['price'])?></div>
              <a href="pages/course_detail.php?id=<?=$c['id']?>" class="btn btn-outline btn-full mt-8 btn-sm">View Details</a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="home-steps">
  <div class="container">
    <div class="home-section-head home-section-head--dark">
      <div class="label-caps" style="color:var(--red);margin-bottom:8px;">Simple Process</div>
      <h2 style="color:#fff;">How It Works</h2>
      <p class="home-section-sub home-section-sub--muted">A clear 3-step flow from discovery to certification.</p>
    </div>

    <div class="home-steps-grid">
      <?php foreach([
        ['1','Browse Courses','Explore hundreds of certified courses across IT, business, design and more.'],
        ['2','Enrol & Pay','Secure online payment with instant confirmation and official receipt.'],
        ['3','Learn & Grow','Complete your course and earn a recognised certificate of completion.'],
      ] as $step): ?>
      <div class="step-card">
        <div class="step-number"><?=$step[0]?></div>
        <div class="step-title"><?=$step[1]?></div>
        <div class="step-desc"><?=$step[2]?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA Banner -->
<section class="home-cta">
  <div class="container">
    <div class="home-cta-head">
      <div class="label-caps" style="color:rgba(255,255,255,0.7);margin-bottom:8px;">Get Started</div>
      <h2 style="color:#fff;margin-bottom:10px;">Ready to Upskill?</h2>
      <p style="color:rgba(255,255,255,0.82);margin-bottom:24px;font-size:15px;">Browse courses, enrol instantly, and keep your official receipt for records.</p>
    </div>

    <div class="home-cta-grid">
      <div class="cta-card cta-card--learner">
        <div class="cta-card-title"><i class="fas fa-user-graduate" style="color:#fff;margin-right:10px;"></i> Learner Account</div>
        <div class="cta-card-text">Create your account and start enrolling today.</div>
        <a href="auth/register.php" class="btn btn-cta btn-primary">
          Create Free Account <i class="fas fa-arrow-right"></i>
        </a>
      </div>

      <div class="cta-card cta-card--courses">
        <div class="cta-card-title"><i class="fas fa-book-open" style="color:#fff;margin-right:10px;"></i> Browse Courses</div>
        <div class="cta-card-text">Explore trending courses by category, mode, and provider.</div>
        <a href="pages/courses.php" class="btn btn-cta btn-ghost btn-full">
          Browse Courses <i class="fas fa-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
