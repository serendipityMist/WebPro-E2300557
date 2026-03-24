<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('provider');
$user = Auth::user();
$provider = DB::row("SELECT * FROM providers WHERE user_id=?", [$user['id']]);
if (!$provider || $provider['status'] !== 'approved') { header("Location: ".APP_URL."/pages/provider/pending.php"); exit; }
$pageTitle = 'Provider Dashboard';
$sidebarRole = 'provider'; $activePage = 'dashboard';
$hideTopNavbar = true;

$kpi = [
  'courses'    => DB::row("SELECT COUNT(*) as c FROM courses WHERE provider_id=? AND status='active'", [$provider['id']])['c'] ?? 0,
  'enrolments' => DB::row("SELECT COUNT(*) as c FROM enrolments WHERE provider_id=? AND status='paid'", [$provider['id']])['c'] ?? 0,
  'revenue'    => DB::row("SELECT COALESCE(SUM(amount_paid),0) as s FROM enrolments WHERE provider_id=? AND status='paid'", [$provider['id']])['s'] ?? 0,
  'rating'     => DB::row("SELECT COALESCE(AVG(r.rating),0) as a FROM reviews r JOIN courses c ON c.id=r.course_id WHERE c.provider_id=?", [$provider['id']])['a'] ?? 0,
];
$recentEnrolments = DB::query("SELECT e.*, u.name as learner_name, c.title as course_title FROM enrolments e JOIN users u ON u.id=e.learner_id JOIN courses c ON c.id=e.course_id WHERE e.provider_id=? ORDER BY e.enrolled_at DESC LIMIT 6", [$provider['id']]);
$topCourses = DB::query("SELECT title, total_enrolled FROM courses WHERE provider_id=? ORDER BY total_enrolled DESC LIMIT 5", [$provider['id']]);
// Monthly revenue for chart
$monthlyRevenue = DB::query("SELECT DATE_FORMAT(enrolled_at,'%b') as month, SUM(amount_paid) as total FROM enrolments WHERE provider_id=? AND status='paid' AND enrolled_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY MONTH(enrolled_at), month ORDER BY enrolled_at", [$provider['id']]);

include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <div>
    <h3 class="page-title">Dashboard</h3>
    <p style="font-size:13px;color:var(--text-3);margin-top:2px;"><?=date('l, d F Y')?></p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?=APP_URL?>/index.php" class="btn btn-ghost btn-sm"><i class="fas fa-house"></i></a>
    <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-ghost btn-sm"><i class="fas fa-book-open"></i></a>
    <a href="<?=APP_URL?>/pages/provider/courses.php?action=add" class="btn btn-primary">+ Add New Course</a>
    <div class="theme-toggle" title="Toggle dark/light mode">
      <div class="theme-toggle-btn active" data-mode="light" title="Light mode"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark" title="Dark mode"><i class="fas fa-moon"></i></div>
    </div>
  </div>
</div>

<div style="padding:24px 32px;">
  <!-- KPI -->
  <div class="grid-4 mb-24">
    <?php foreach([
      ['<i class="fas fa-book-open"></i>','Total Courses',$kpi['courses'],'red','Active listings'],
      ['<i class="fas fa-users"></i>','Total Enrolments',$kpi['enrolments'],'green','Paid enrolments'],
      ['<i class="fas fa-dollar-sign"></i>','Total Revenue',formatCurrency($kpi['revenue']),'gold','All time'],
      ['<i class="fas fa-star"></i>','Average Rating',number_format($kpi['rating'],1).' / 5.0','red','Course rating'],
    ] as $k): ?>
    <div class="kpi-card">
      <div class="kpi-icon kpi-<?=$k[3]?>"><?=$k[0]?></div>
      <div>
        <div class="kpi-number"><?=$k[2]?></div>
        <div class="kpi-label"><?=$k[1]?></div>
        <div class="text-sm text-muted mt-8"><?=$k[4]?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="grid-2 mb-24">
    <!-- Recent Enrolments -->
    <div class="card card-red-top">
      <div class="flex-between mb-16">
        <h4>Recent Enrolments</h4>
        <a href="<?=APP_URL?>/pages/provider/enrolments.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if(empty($recentEnrolments)): ?>
      <div class="empty-state" style="padding:32px;">
        <div class="empty-icon" style="font-size:40px;"><i class="fas fa-users"></i></div>
        <div class="empty-title">No enrolments yet</div>
      </div>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>Learner</th><th>Course</th><th>Date</th><th>Amount</th></tr></thead>
        <tbody>
          <?php foreach($recentEnrolments as $e): ?>
          <tr>
            <td style="font-weight:500;"><?=htmlspecialchars($e['learner_name'])?></td>
            <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=htmlspecialchars($e['course_title'])?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=date('d M', strtotime($e['enrolled_at']))?></td>
            <td style="font-weight:600;color:var(--red);"><?=formatCurrency($e['amount_paid'])?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <!-- Revenue Chart -->
    <div class="card card-red-top">
      <h4 style="margin-bottom:16px;">Revenue — Last 6 Months</h4>
      <?php if(empty($monthlyRevenue)): ?>
      <div class="empty-state" style="padding:32px;"><div class="empty-icon" style="font-size:40px;"><i class="fas fa-chart-line"></i></div><div class="empty-title">No data yet</div></div>
      <?php else: ?>
      <canvas id="revenueChart" height="200"></canvas>
      <script>
      document.addEventListener('DOMContentLoaded', function() {
        const labels = <?=json_encode(array_column($monthlyRevenue,'month'))?>;
        const data   = <?=json_encode(array_map('floatval',array_column($monthlyRevenue,'total')))?>;
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
          type: 'bar',
          data: { labels, datasets: [{ label: 'Revenue (RM)', data, backgroundColor: 'rgba(31,163,74,0.75)', borderColor: '#1FA34A', borderWidth: 1, borderRadius: 4 }] },
          options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { color: isDark?'#2C2C2C':'#E0E0E0' } }, y: { grid: { color: isDark?'#2C2C2C':'#E0E0E0' }, ticks: { callback: v => 'RM '+v } } } }
        });
      });
      </script>
      <?php endif; ?>
    </div>
  </div>

  <!-- Top Courses -->
  <?php if(!empty($topCourses)): ?>
  <div class="card card-red-top mb-24">
    <h4 style="margin-bottom:16px;">Top Performing Courses by Enrolment</h4>
    <div style="display:flex;flex-direction:column;gap:12px;">
      <?php $max = max(array_column($topCourses,'total_enrolled')) ?: 1; ?>
      <?php foreach($topCourses as $c): ?>
      <div style="display:flex;align-items:center;gap:14px;">
        <div style="font-size:13px;font-weight:500;width:200px;flex-shrink:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=htmlspecialchars($c['title'])?></div>
        <div style="flex:1;background:var(--border);border-radius:4px;height:10px;">
          <div style="background:var(--red);border-radius:4px;height:10px;width:<?=($c['total_enrolled']/$max*100)?>%;transition:width 0.5s;"></div>
        </div>
        <div style="font-size:13px;font-weight:600;color:var(--red);width:40px;text-align:right;"><?=$c['total_enrolled']?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Quick Actions -->
  <div style="display:flex;gap:12px;flex-wrap:wrap;">
    <a href="<?=APP_URL?>/pages/provider/courses.php?action=add" class="btn btn-primary">+ Add New Course</a>
    <a href="<?=APP_URL?>/pages/provider/reports.php" class="btn btn-dark"><i class="fas fa-chart-line"></i> View Reports</a>
    <a href="<?=APP_URL?>/pages/provider/enrolments.php" class="btn btn-outline"><i class="fas fa-users"></i> View Enrolments</a>
    <a href="<?=APP_URL?>/pages/provider/profile.php" class="btn btn-ghost"><i class="fas fa-cog"></i> Edit Profile</a>
  </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
