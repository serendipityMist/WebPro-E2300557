<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');
$user = Auth::user();
$pageTitle = 'Officer Dashboard';
$sidebarRole = 'officer'; $activePage = 'dashboard';
$hideTopNavbar = true;

$kpi = [
  'providers'  => DB::row("SELECT COUNT(*) as c FROM providers WHERE status='approved'")['c'] ?? 0,
  'pending'    => DB::row("SELECT COUNT(*) as c FROM providers WHERE status='pending'")['c'] ?? 0,
  'courses'    => DB::row("SELECT COUNT(*) as c FROM courses WHERE status='active'")['c'] ?? 0,
  'enrolments' => DB::row("SELECT COUNT(*) as c FROM enrolments WHERE status='paid'")['c'] ?? 0,
];
$pendingProviders = DB::query("SELECT p.*, u.email FROM providers p JOIN users u ON u.id=p.user_id WHERE p.status='pending' ORDER BY p.created_at DESC LIMIT 5");
$allProviders     = DB::query("SELECT p.*, u.email, (SELECT COUNT(*) FROM courses WHERE provider_id=p.id) as course_count, (SELECT COUNT(*) FROM enrolments WHERE provider_id=p.id AND status='paid') as enrol_count FROM providers p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 20");
$activityData     = DB::query("SELECT DATE(enrolled_at) as day, COUNT(*) as cnt FROM enrolments WHERE enrolled_at >= DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY DATE(enrolled_at) ORDER BY day");

include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <div>
    <h3 class="page-title">Officer Dashboard</h3>
    <p style="font-size:13px;color:var(--text-3);margin-top:2px;"><?=date('l, d F Y')?></p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?=APP_URL?>/index.php" class="btn btn-ghost btn-sm"><i class="fas fa-house"></i></a>
    <a href="<?=APP_URL?>/pages/courses.php" class="btn btn-ghost btn-sm"><i class="fas fa-book-open"></i></a>
    <a href="<?=APP_URL?>/pages/officer/analytics.php" class="btn btn-outline btn-sm"><i class="fas fa-chart-line"></i> Analytics</a>
    <div class="theme-toggle" title="Toggle dark/light mode">
      <div class="theme-toggle-btn active" data-mode="light" title="Light mode"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark" title="Dark mode"><i class="fas fa-moon"></i></div>
    </div>
  </div>
</div>

<div style="padding:24px 32px;">

  <?php if($kpi['pending'] > 0): ?>
  <div class="alert alert-danger mb-24" style="justify-content:space-between;align-items:center;">
    <div style="display:flex;gap:10px;align-items:center;">
      <span style="font-size:18px;"><i class="fas fa-exclamation-triangle"></i></span>
      <span>You have <strong><?=$kpi['pending']?> pending provider registration<?=$kpi['pending']!==1?'s':''?></strong> awaiting your review.</span>
    </div>
    <a href="<?=APP_URL?>/pages/officer/providers.php?status=pending" class="btn btn-danger btn-sm" style="flex-shrink:0;">Review Now <i class="fas fa-arrow-right"></i></a>
  </div>
  <?php endif; ?>

  <!-- KPI -->
  <div class="grid-4 mb-24">
    <?php foreach([
      ['<i class="fas fa-building"></i>','Registered Providers',$kpi['providers'],'red','Approved'],
      ['<i class="fas fa-hourglass-half"></i>','Pending Approvals',$kpi['pending'],'orange','Awaiting review'],
      ['<i class="fas fa-book-open"></i>','Active Courses',$kpi['courses'],'blue','Listed courses'],
      ['<i class="fas fa-users"></i>','Total Enrolments',$kpi['enrolments'],'green','Paid enrolments'],
    ] as $k): ?>
    <div class="kpi-card">
      <div class="kpi-icon kpi-<?=$k[3]?>"><?=$k[0]?></div>
      <div>
        <div class="kpi-number" style="<?=$k[3]==='orange'&&$k[2]>0?'color:var(--gold)':''?>"><?=$k[2]?></div>
        <div class="kpi-label"><?=$k[1]?></div>
        <div class="text-sm text-muted mt-8"><?=$k[4]?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="grid-2 mb-24">
    <!-- Pending Approvals -->
    <div class="card card-red-top">
      <div class="flex-between mb-16">
        <h4>Pending Approvals</h4>
        <a href="<?=APP_URL?>/pages/officer/providers.php?status=pending" class="btn btn-outline btn-sm" style="color:var(--gold);border-color:var(--gold);">View All (<?=$kpi['pending']?>)</a>
      </div>
      <?php if(empty($pendingProviders)): ?>
      <div class="empty-state" style="padding:32px;">
        <div class="empty-icon" style="font-size:40px;"><i class="fas fa-check-circle"></i></div>
        <div class="empty-title">All clear!</div>
        <div class="empty-text">No pending registrations.</div>
      </div>
      <?php else: ?>
      <?php foreach($pendingProviders as $p): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border);gap:12px;">
        <div style="flex:1;min-width:0;">
          <div style="font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=htmlspecialchars($p['org_name'])?></div>
          <div style="font-size:11px;color:var(--text-3);"><?=date('d M Y', strtotime($p['created_at']))?> | <?=htmlspecialchars($p['email'])?></div>
        </div>
        <a href="<?=APP_URL?>/pages/officer/providers.php?action=review&id=<?=$p['id']?>" class="btn btn-primary btn-sm">Review</a>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- 7-Day Activity Chart -->
    <div class="card card-red-top">
      <h4 style="margin-bottom:16px;">Platform Activity — Last 7 Days</h4>
      <canvas id="activityChart" height="200"></canvas>
    </div>
  </div>

  <!-- All Providers Table -->
  <div class="card card-red-top">
    <div class="flex-between mb-16">
      <h4>All Training Providers</h4>
      <div style="display:flex;gap:10px;">
        <input type="text" id="providerSearch" class="form-control" style="width:220px;" placeholder="Search providers...">
        <a href="<?=APP_URL?>/pages/officer/providers.php" class="btn btn-outline btn-sm">View All <i class="fas fa-arrow-right"></i></a>
      </div>
    </div>
    <div class="table-wrap">
      <table class="table" id="providerTable">
        <thead>
          <tr>
            <th class="sortable-th">Provider Name</th>
            <th>Reg. No.</th>
            <th class="sortable-th">Status</th>
            <th class="sortable-th">Courses</th>
            <th class="sortable-th">Enrolments</th>
            <th>Submitted</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="providerTbody">
          <?php foreach($allProviders as $p): ?>
          <tr>
            <td style="font-weight:600;"><?=htmlspecialchars($p['org_name'])?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=htmlspecialchars($p['reg_number'])?></td>
            <td><span class="badge badge-<?=$p['status']?>"><?=ucfirst($p['status'])?></span></td>
            <td><?=$p['course_count']?></td>
            <td><?=$p['enrol_count']?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=date('d M Y', strtotime($p['created_at']))?></td>
            <td>
              <a href="<?=APP_URL?>/pages/officer/providers.php?action=review&id=<?=$p['id']?>" class="btn btn-outline btn-sm">View</a>
            </td>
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
  const gridColor = isDark ? '#2C2C2C' : '#E0E0E0';
  const labels = <?=json_encode(array_map(fn($r)=>date('d M',strtotime($r['day'])), $activityData))?>;
  const data   = <?=json_encode(array_column($activityData,'cnt'))?>;
  new Chart(document.getElementById('activityChart').getContext('2d'), {
    type: 'line',
    data: { labels, datasets: [{ label: 'Enrolments', data, borderColor: '#1FA34A', backgroundColor: 'rgba(31,163,74,0.10)', fill: true, tension: 0.4, pointBackgroundColor: '#1FA34A', pointRadius: 4 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { color: gridColor } }, y: { grid: { color: gridColor }, beginAtZero: true, ticks: { precision: 0 } } } }
  });

  // Search filter
  document.getElementById('providerSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#providerTbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
});
</script>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
