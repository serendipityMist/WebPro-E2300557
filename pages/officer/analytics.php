<?php // pages/officer/analytics.php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');
$year = (int)($_GET['year'] ?? date('Y'));

$kpi = [
  'providers'  => DB::row("SELECT COUNT(*) as c FROM providers WHERE status='approved'")['c']??0,
  'courses'    => DB::row("SELECT COUNT(*) as c FROM courses WHERE status='active'")['c']??0,
  'learners'   => DB::row("SELECT COUNT(*) as c FROM users WHERE role='learner'")['c']??0,
  'enrolments' => DB::row("SELECT COUNT(*) as c FROM enrolments WHERE status='paid'")['c']??0,
  'revenue'    => DB::row("SELECT COALESCE(SUM(amount_paid),0) as s FROM enrolments WHERE status='paid'")['s']??0,
];

$monthly = DB::query("SELECT MONTH(enrolled_at) as m, COUNT(*) as cnt, SUM(amount_paid) as revenue FROM enrolments WHERE status='paid' AND YEAR(enrolled_at)=? GROUP BY m ORDER BY m", [$year]);
$months  = array_fill(1,12,['cnt'=>0,'revenue'=>0]);
foreach ($monthly as $r) $months[$r['m']] = ['cnt'=>(int)$r['cnt'],'revenue'=>(float)$r['revenue']];

$catData = DB::query("SELECT category, COUNT(*) as cnt FROM courses WHERE status='active' AND category IS NOT NULL GROUP BY category ORDER BY cnt DESC LIMIT 8");
$topProviders = DB::query("SELECT p.org_name, COUNT(DISTINCT c.id) as courses, COUNT(e.id) as enrolments, COALESCE(SUM(e.amount_paid),0) as revenue, p.status FROM providers p LEFT JOIN courses c ON c.provider_id=p.id LEFT JOIN enrolments e ON e.course_id=c.id AND e.status='paid' WHERE p.status='approved' GROUP BY p.id ORDER BY enrolments DESC LIMIT 10");

$pageTitle = 'System Analytics'; $sidebarRole='officer'; $activePage='analytics';
$mnLabels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">
<div class="page-title-bar">
  <h3 class="page-title">System Analytics</h3>
  <div style="display:flex;gap:10px;align-items:center;">
    <form method="GET" style="display:flex;gap:8px;">
      <select name="year" class="form-control" style="width:auto;">
        <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?><option value="<?=$y?>" <?=$year==$y?'selected':''?>><?=$y?></option><?php endfor; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Generate</button>
    </form>
    <button onclick="window.print()" class="btn btn-dark btn-sm"><i class="fas fa-print"></i> Export PDF</button>
  </div>
</div>
<div style="padding:24px 32px;">
  <!-- KPI -->
  <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:16px;margin-bottom:24px;">
    <?php foreach([
      ['<i class="fas fa-building"></i>','Providers',$kpi['providers'],'red'],
      ['<i class="fas fa-book-open"></i>','Courses',$kpi['courses'],'blue'],
      ['<i class="fas fa-user"></i>','Learners',$kpi['learners'],'green'],
      ['<i class="fas fa-clipboard-list"></i>','Enrolments',$kpi['enrolments'],'orange'],
      ['<i class="fas fa-dollar-sign"></i>','Revenue',formatCurrency($kpi['revenue']),'gold'],
    ] as $k): ?>
    <div class="kpi-card" style="padding:16px;">
      <div class="kpi-icon kpi-<?=$k[3]?>" style="width:40px;height:40px;font-size:18px;"><?=$k[0]?></div>
      <div>
        <div class="kpi-number" style="font-size:20px;"><?=$k[2]?></div>
        <div class="kpi-label" style="font-size:11px;"><?=$k[1]?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="grid-2 mb-24">
    <div class="card card-red-top">
      <h4 style="margin-bottom:16px;">System-wide Enrolments — <?=$year?></h4>
      <canvas id="sysEnrolChart" height="200"></canvas>
    </div>
    <div class="card card-red-top">
      <h4 style="margin-bottom:16px;">Courses by Category</h4>
      <canvas id="catChart" height="200"></canvas>
    </div>
  </div>

  <!-- Top Providers Table -->
  <div class="card card-red-top">
    <div class="flex-between mb-16">
      <h4>Provider Performance</h4>
      <span style="font-size:12px;color:var(--text-3);">Showing top 10 by enrolments</span>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th class="sortable-th">Provider</th><th class="sortable-th">Courses</th><th class="sortable-th">Enrolments</th><th class="sortable-th">Revenue (RM)</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach($topProviders as $i=>$p): ?>
          <tr>
            <td style="color:var(--text-3);"><?=$i+1?></td>
            <td style="font-weight:600;"><?=htmlspecialchars($p['org_name'])?></td>
            <td><?=$p['courses']?></td>
            <td><?=number_format($p['enrolments'])?></td>
            <td style="font-weight:600;color:var(--red);"><?=formatCurrency($p['revenue'])?></td>
            <td><span class="badge badge-<?=$p['status']?>"><?=ucfirst($p['status'])?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  const gc = isDark ? '#2C2C2C' : '#E0E0E0';
  const mnLabels = <?=json_encode(array_values($mnLabels))?>;
  const enrolData = <?=json_encode(array_values(array_map(fn($m)=>$m['cnt'],$months)))?>;
  new Chart(document.getElementById('sysEnrolChart').getContext('2d'), {
    type: 'bar',
    data: { labels: mnLabels, datasets: [{ label: 'Enrolments', data: enrolData, backgroundColor: 'rgba(31,163,74,0.75)', borderColor: '#1FA34A', borderWidth: 1, borderRadius: 4 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { color: gc } }, y: { grid: { color: gc }, beginAtZero: true, ticks: { precision: 0 } } } }
  });
  const catLabels = <?=json_encode(array_column($catData,'category'))?>;
  const catCnts   = <?=json_encode(array_column($catData,'cnt'))?>;
  const palette = ['#1FA34A','#2ECC71','#147536','#7CD992','#239B56','#58D68D','#1E8449','#82E0AA'];
  new Chart(document.getElementById('catChart').getContext('2d'), {
    type: 'doughnut',
    data: { labels: catLabels, datasets: [{ data: catCnts, backgroundColor: palette.slice(0, catLabels.length), borderWidth: 0 }] },
    options: { responsive: true, plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } } }
  });
});
</script>
<?php include '../../includes/footer.php'; ?>
