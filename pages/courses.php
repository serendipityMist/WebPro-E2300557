<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Browse Courses';
$role = 'public';

$search   = clean($_GET['search']   ?? '');
$category = clean($_GET['category'] ?? '');
$mode     = clean($_GET['mode']     ?? '');
$minPrice = (float)($_GET['min_price'] ?? 0);
$maxPrice = (float)($_GET['max_price'] ?? 9999);
$rating   = (int)($_GET['rating']   ?? 0);
$sort     = clean($_GET['sort']     ?? 'popular');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;
$offset   = ($page - 1) * $perPage;

$where = ["c.status='active'"];
$params = [];
if ($search)   { $where[] = "(c.title LIKE ? OR c.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($category) { $where[] = "c.category=?"; $params[] = $category; }
if ($mode)     { $where[] = "c.mode=?"; $params[] = $mode; }
if ($minPrice) { $where[] = "c.price >= ?"; $params[] = $minPrice; }
if ($maxPrice < 9999) { $where[] = "c.price <= ?"; $params[] = $maxPrice; }
if ($rating)   { $where[] = "c.avg_rating >= ?"; $params[] = $rating; }

$whereSQL = implode(' AND ', $where);
$orderSQL = match($sort) {
  'newest'     => 'c.created_at DESC',
  'price_asc'  => 'c.price ASC',
  'price_desc' => 'c.price DESC',
  'rating'     => 'c.avg_rating DESC',
  default      => 'c.total_enrolled DESC',
};

$total   = DB::row("SELECT COUNT(*) as c FROM courses c WHERE $whereSQL", $params)['c'] ?? 0;
$courses = DB::query("SELECT c.*, p.org_name as provider_name FROM courses c JOIN providers p ON p.id=c.provider_id WHERE $whereSQL ORDER BY $orderSQL LIMIT $perPage OFFSET $offset", array_merge($params, []));

$totalPages = ceil($total / $perPage);
$categories = DB::query("SELECT category, COUNT(*) as cnt FROM courses WHERE status='active' AND category IS NOT NULL GROUP BY category ORDER BY cnt DESC");

include '../includes/header.php';
?>

<!-- Search Hero -->
<div style="background:var(--black);padding:40px 0;">
  <div class="container">
    <h2 style="color:#fff;text-align:center;margin-bottom:20px;">Browse Courses</h2>
    <form method="GET" style="display:flex;max-width:640px;margin:0 auto;gap:0;">
      <input type="text" name="search" class="form-control" value="<?=htmlspecialchars($search)?>"
             placeholder="Search courses, skills, topics..." style="border-radius:6px 0 0 6px;border-right:none;">
      <button type="submit" class="btn btn-primary" style="border-radius:0 6px 6px 0;padding:12px 24px;">Search</button>
    </form>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:16px;">
      <?php foreach(['Python','Digital Marketing','Project Management','Excel','Leadership','Design'] as $tag): ?>
      <a href="?search=<?=urlencode($tag)?>" class="badge" style="background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.7);cursor:pointer;font-size:12px;padding:6px 12px;text-decoration:none;"><?=$tag?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="container" style="padding:32px 24px;">
  <div style="display:grid;grid-template-columns:260px 1fr;gap:28px;align-items:start;">

    <!-- Sidebar Filters -->
    <div class="card card-red-top" style="position:sticky;top:80px;">
      <div class="flex-between mb-16">
        <h5>Filter Courses</h5>
        <a href="courses.php" style="font-size:12px;color:var(--red);">Reset All</a>
      </div>
      <form method="GET" id="filterForm">
        <?php if($search): ?><input type="hidden" name="search" value="<?=htmlspecialchars($search)?>"> <?php endif; ?>

        <!-- Category -->
        <div style="margin-bottom:20px;">
          <div class="label-caps" style="margin-bottom:10px;">Category</div>
          <?php foreach($categories as $cat): ?>
          <div class="form-check" style="margin-bottom:8px;">
            <input type="radio" name="category" id="cat_<?=md5($cat['category'])?>"
                   value="<?=htmlspecialchars($cat['category'])?>" <?=$category===$cat['category']?'checked':''?>>
            <label class="form-check-label" for="cat_<?=md5($cat['category'])?>">
              <?=esc_text($cat['category'])?> <span style="color:var(--text-3);">(<?=$cat['cnt']?>)</span>
            </label>
          </div>
          <?php endforeach; ?>
          <div class="form-check" style="margin-bottom:8px;">
            <input type="radio" name="category" value="" <?=!$category?'checked':''?>>
            <label class="form-check-label">All Categories</label>
          </div>
        </div>

        <div class="divider"></div>

        <!-- Mode -->
        <div style="margin-bottom:20px;">
          <div class="label-caps" style="margin-bottom:10px;">Mode</div>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <?php foreach([''=>'All','online'=>'Online','physical'=>'Physical','hybrid'=>'Hybrid'] as $val=>$lbl): ?>
            <button type="button" onclick="setMode('<?=$val?>')"
                    class="btn btn-sm <?=$mode===$val?'btn-primary':'btn-ghost'?>"
                    id="modeBtn_<?=$val?>"><?=$lbl?></button>
            <?php endforeach; ?>
          </div>
          <input type="hidden" name="mode" id="modeInput" value="<?=htmlspecialchars($mode)?>">
        </div>

        <div class="divider"></div>

        <!-- Price Range -->
        <div style="margin-bottom:20px;">
          <div class="label-caps" style="margin-bottom:10px;">Price Range (RM)</div>
          <div style="display:flex;gap:8px;">
            <input type="number" name="min_price" class="form-control" placeholder="Min" value="<?=$minPrice?:''?>" min="0" style="font-size:13px;">
            <input type="number" name="max_price" class="form-control" placeholder="Max" value="<?=$maxPrice<9999?$maxPrice:''?>" min="0" style="font-size:13px;">
          </div>
        </div>

        <div class="divider"></div>

        <!-- Rating -->
        <div style="margin-bottom:20px;">
          <div class="label-caps" style="margin-bottom:10px;">Minimum Rating</div>
          <?php foreach([[4,'4<i class="fas fa-star"></i> and above'],[3,'3<i class="fas fa-star"></i> and above'],[0,'All Ratings']] as $r): ?>
          <div class="form-check" style="margin-bottom:8px;">
            <input type="radio" name="rating" value="<?=$r[0]?>" <?=$rating==$r[0]?'checked':''?>>
            <label class="form-check-label"><?=$r[1]?></label>
          </div>
          <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-full">Apply Filters</button>
      </form>
    </div>

    <!-- Course Grid -->
    <div>
      <div class="flex-between mb-16" style="flex-wrap:wrap;gap:10px;">
        <div style="font-size:13px;color:var(--text-3);">
          Showing <strong><?=number_format($total)?></strong> course<?=$total!==1?'s':''?>
          <?=$search?' for "<strong>'.htmlspecialchars($search).'</strong>"':''?>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <span style="font-size:12px;color:var(--text-3);">Sort by:</span>
          <select class="form-control" style="width:auto;font-size:13px;" onchange="window.location='?<?=http_build_query(array_merge($_GET,['sort'=>'__']))?>'.replace('__',this.value)">
            <option value="popular" <?=$sort==='popular'?'selected':''?>>Most Popular</option>
            <option value="newest"  <?=$sort==='newest'?'selected':''?>>Newest</option>
            <option value="price_asc" <?=$sort==='price_asc'?'selected':''?>>Price: Low to High</option>
            <option value="price_desc" <?=$sort==='price_desc'?'selected':''?>>Price: High to Low</option>
            <option value="rating" <?=$sort==='rating'?'selected':''?>>Highest Rated</option>
          </select>
        </div>
      </div>

      <?php if(empty($courses)): ?>
      <div class="empty-state card">
        <div class="empty-icon"><i class="fas fa-search"></i></div>
        <div class="empty-title">No courses found</div>
        <div class="empty-text">Try adjusting your filters or search term.</div>
        <a href="courses.php" class="btn btn-primary mt-8">Clear All Filters</a>
      </div>
      <?php else: ?>
      <div class="grid-3">
        <?php foreach($courses as $c): ?>
        <div class="course-card">
          <div class="course-thumb">
            <div class="course-thumb-placeholder">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span>Course</span>
        </div>
            <div class="course-thumb-badge">
              <span class="badge badge-red"><?=esc_text($c['category']??'General')?></span>
            </div>
            <?php if(Auth::isLoggedIn() && Auth::role()==='learner'): ?>
            <button class="course-thumb-save" title="Save for later"><i class="far fa-heart"></i></button>
            <?php endif; ?>
          </div>
          <div class="course-body">
            <div class="course-title"><?=htmlspecialchars($c['title'])?></div>
            <div class="course-provider">
              <?=htmlspecialchars($c['provider_name'])?>
              <span class="verified-badge"><i class="fas fa-check"></i> Verified</span>
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
              <div class="stars stars-sm">
                <?php for($s=1;$s<=5;$s++): ?>
                <span class="star <?=$s<=$c['avg_rating']?'filled':''?>"><i class="fas fa-star"></i></span>
                <?php endfor; ?>
              </div>
              <span style="font-size:11px;color:var(--text-3);"><?=number_format($c['avg_rating'],1)?> (<?=$c['total_reviews']?>)</span>
            </div>
            <div class="course-meta">
              <span class="badge badge-<?=$c['mode']?>"><?=ucfirst($c['mode'])?></span>
              <?php if($c['duration']): ?><span>⏱ <?=htmlspecialchars($c['duration'])?></span><?php endif; ?>
            </div>
            <?php if($c['original_price'] && $c['original_price'] > $c['price']): ?>
            <div style="display:flex;align-items:baseline;gap:8px;">
              <div class="course-price"><?=formatCurrency($c['price'])?></div>
              <div style="font-size:12px;color:var(--text-3);text-decoration:line-through;"><?=formatCurrency($c['original_price'])?></div>
            </div>
            <?php else: ?>
            <div class="course-price"><?=formatCurrency($c['price'])?></div>
            <?php endif; ?>
          </div>
          <div class="course-footer">
            <a href="<?=APP_URL?>/pages/course_detail.php?id=<?=$c['id']?>" class="btn btn-outline btn-full btn-sm">View Details</a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if($totalPages > 1): ?>
      <div class="pagination mt-24">
        <div class="page-info">Page <?=$page?> of <?=$totalPages?></div>
        <?php if($page > 1): ?>
        <a href="?<?=http_build_query(array_merge($_GET,['page'=>$page-1]))?>" class="page-btn"><i class="fas fa-arrow-left"></i></a>
        <?php endif; ?>
        <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
        <a href="?<?=http_build_query(array_merge($_GET,['page'=>$i]))?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
        <?php endfor; ?>
        <?php if($page < $totalPages): ?>
        <a href="?<?=http_build_query(array_merge($_GET,['page'=>$page+1]))?>" class="page-btn"><i class="fas fa-arrow-right"></i></a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function setMode(val) {
  document.getElementById('modeInput').value = val;
  document.querySelectorAll('[id^="modeBtn_"]').forEach(btn => {
    const isActive = btn.id === 'modeBtn_' + val;
    btn.className = 'btn btn-sm ' + (isActive ? 'btn-primary' : 'btn-ghost');
  });
}
</script>
<?php include '../includes/footer.php'; ?>
