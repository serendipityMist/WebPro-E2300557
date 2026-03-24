<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('provider');
$user     = Auth::user();
$provider = DB::row("SELECT * FROM providers WHERE user_id=? AND status='approved'", [$user['id']]);
if (!$provider) { header("Location: ".APP_URL."/pages/provider/pending.php"); exit; }

$year  = (int)($_GET['year']  ?? date('Y'));
$month = (int)($_GET['month'] ?? 0);

// Monthly enrolments for year
$monthlyData = DB::query("SELECT MONTH(enrolled_at) as m, COUNT(*) as cnt, SUM(amount_paid) as revenue FROM enrolments WHERE provider_id=? AND status='paid' AND YEAR(enrolled_at)=? GROUP BY MONTH(enrolled_at) ORDER BY m", [$provider['id'], $year]);
$months = array_fill(1,12,['cnt'=>0,'revenue'=>0]);
foreach ($monthlyData as $r) $months[$r['m']] = ['cnt'=>(int)$r['cnt'],'revenue'=>(float)$r['revenue']];

// Category distribution
$catData = DB::query("SELECT c.category, COUNT(e.id) as cnt FROM enrolments e JOIN courses c ON c.id=e.course_id WHERE e.provider_id=? AND e.status='paid' GROUP BY c.category", [$provider['id']]);

// Top courses
$topCourses = DB::query("SELECT c.title, c.total_enrolled, c.avg_rating, COALESCE(SUM(e.amount_paid),0) as revenue FROM courses c LEFT JOIN enrolments e ON e.course_id=c.id AND e.status='paid' WHERE c.provider_id=? GROUP BY c.id ORDER BY c.total_enrolled DESC LIMIT 10", [$provider['id']]);

// Summary
$summary = DB::row("SELECT COUNT(DISTINCT e.id) as total_enrolments, COALESCE(SUM(e.amount_paid),0) as total_revenue FROM enrolments e WHERE e.provider_id=? AND e.status='paid'", [$provider['id']]);
$avgRating = DB::row("SELECT COALESCE(AVG(r.rating),0) as avg FROM reviews r JOIN courses c ON c.id=r.course_id WHERE c.provider_id=?", [$provider['id']]);

$pageTitle = 'Analytics & Reports';
$sidebarRole = 'provider'; $activePage = 'reports';
$hideTopNavbar = true;
include '../../includes/header.php';
$mnLabels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">Analytics & Reports</h3>
  <div style="display:flex;gap:10px;align-items:center;">
    <form method="GET" style="display:flex;gap:8px;align-items:center;">
      <select name="year" class="form-control" style="width:auto;">
        <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?>
        <option value="<?=$y?>" <?=$year==$y?'selected':''?>><?=$y?></option>
        <?php endfor; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Generate</button>
    </form>
    <button onclick="window.print()" class="btn btn-dark btn-sm"><i class="fas fa-print"></i> Download PDF</button>
  </div>
</div>

<div style="padding:24px 32px;">
  <!-- KPI -->
  <div class="grid-4 mb-24">
    <?php foreach([
      ['<i class="fas fa-book-open"></i>','Total Courses',DB::row("SELECT COUNT(*) as c FROM courses WHERE provider_id=?",[$provider['id']])['c']??0,'red'],
      ['<i class="fas fa-users"></i>','Total Enrolments',$summary['total_enrolments'],'green'],
      ['<i class="fas fa-dollar-sign"></i>','Total Revenue',formatCurrency($summary['total_revenue']),'gold'],
      ['<i class="fas fa-star"></i>','Avg Rating',number_format($avgRating['avg'],1).' / 5.0','red'],
    ] as $k): ?>
    <div class="kpi-card">
      <div class="kpi-icon kpi-<?=$k[3]?>"><?=$k[0]?></div>
      <div>
        <div class="kpi-number"><?=$k[2]?></div>
        <div class="kpi-label"><?=$k[1]?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="grid-2 mb-24">
    <!-- Monthly Enrolments Chart -->
    <div class="card card-red-top">
      <h4 style="margin-bottom:4px;">Monthly Enrolments — <?=$year?></h4>
      <p style="font-size:12px;color:var(--text-3);margin-bottom:16px;">Number of paid enrolments per month</p>
      <canvas id="enrolChart" height="220"></canvas>
    </div>
    <!-- Revenue Chart -->
    <div class="card card-red-top">
      <h4 style="margin-bottom:4px;">Monthly Revenue (RM) — <?=$year?></h4>
      <p style="font-size:12px;color:var(--text-3);margin-bottom:16px;">Total revenue collected per month</p>
      <canvas id="revenueChart" height="220"></canvas>
    </div>
  </div>

  <!-- Top Courses Table -->
  <div class="card card-red-top mb-24">
    <div class="flex-between mb-16">
      <h4>Course Performance</h4>
      <a href="<?=APP_URL?>/pages/provider/enrolments.php" class="btn btn-outline btn-sm">Export CSV</a>
    </div>
    <?php if(empty($topCourses)): ?>
    <div class="empty-state" style="padding:32px;"><div class="empty-icon" style="font-size:40px;"><i class="fas fa-chart-bar"></i></div><div class="empty-title">No data yet</div></div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th class="sortable-th">Course Title</th>
            <th class="sortable-th">Enrolments</th>
            <th class="sortable-th">Revenue (RM)</th>
            <th class="sortable-th">Avg Rating</th>
            <th>Trend</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($topCourses as $c): ?>
          <tr>
            <td style="font-weight:500;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=htmlspecialchars($c['title'])?></td>
            <td><?=number_format($c['total_enrolled'])?></td>
            <td style="color:var(--red);font-weight:600;"><?=formatCurrency($c['revenue'])?></td>
            <td>
              <div style="display:flex;align-items:center;gap:6px;">
                <div class="stars stars-sm">
                  <?php for($s=1;$s<=5;$s++): ?><span class="star <?=$s<=$c['avg_rating']?'filled':''?>"><i class="fas fa-star"></i></span><?php endfor; ?>
                </div>
                <span style="font-size:12px;"><?=number_format($c['avg_rating'],1)?></span>
              </div>
            </td>
            <td><span style="color:var(--success);font-size:16px;"><i class="fas fa-arrow-up"></i></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  const gridColor = isDark ? '#2C2C2C' : '#E0E0E0';
  const months = <?=json_encode(array_values($mnLabels))?>;
  const enrolData   = <?=json_encode(array_values(array_map(fn($m)=>$m['cnt'],     $months)))?>;
  const revenueData = <?=json_encode(array_values(array_map(fn($m)=>$m['revenue'], $months)))?>;

  new Chart(document.getElementById('enrolChart').getContext('2d'), {
    type: 'bar',
    data: { labels: months, datasets: [{ label: 'Enrolments', data: enrolData, backgroundColor: 'rgba(31,163,74,0.75)', borderColor: '#1FA34A', borderWidth: 1, borderRadius: 4 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { color: gridColor } }, y: { grid: { color: gridColor }, beginAtZero: true, ticks: { precision: 0 } } } }
  });
  new Chart(document.getElementById('revenueChart').getContext('2d'), {
    type: 'line',
    data: { labels: months, datasets: [{ label: 'Revenue (RM)', data: revenueData, borderColor: '#1FA34A', backgroundColor: 'rgba(31,163,74,0.10)', fill: true, tension: 0.4, pointBackgroundColor: '#1FA34A', pointRadius: 4 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { color: gridColor } }, y: { grid: { color: gridColor }, beginAtZero: true, ticks: { callback: v => 'RM '+v } } } }
  });
});
</script>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
