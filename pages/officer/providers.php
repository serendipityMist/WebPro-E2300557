<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('officer');
$user = Auth::user();

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid    = (int)($_POST['provider_id'] ?? 0);
    $action = clean($_POST['action'] ?? '');
    $reason = clean($_POST['reason'] ?? '');
    if ($pid && in_array($action, ['approve','reject'])) {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        DB::execute("UPDATE providers SET status=?,rejection_reason=?,approved_by=?,approved_at=NOW() WHERE id=?",
            [$status, $reason, $user['id'], $pid]);
        // Notify provider
        $prov = DB::row("SELECT user_id,org_name FROM providers WHERE id=?", [$pid]);
        if ($prov) {
            $title = $status === 'approved' ? 'Registration Approved!' : 'Registration Update';
            $msg   = $status === 'approved'
                ? 'Congratulations! Your organisation "'.$prov['org_name'].'" has been approved. You can now list courses.'
                : 'Your registration for "'.$prov['org_name'].'" was not approved. Reason: '.$reason;
            DB::insert("INSERT INTO notifications (user_id,type,title,message) VALUES (?,'approval',?,?)",
                [$prov['user_id'], $title, $msg]);
        }
        header("Location: ".$_SERVER['PHP_SELF']."?msg=".urlencode("Provider ".ucfirst($status).".")); exit;
    }
}

$statusFilter = clean($_GET['status'] ?? '');
$search       = clean($_GET['search'] ?? '');
$action_view  = clean($_GET['action'] ?? '');
$viewId       = (int)($_GET['id'] ?? 0);

$where = []; $params = [];
if ($statusFilter) { $where[] = "p.status=?"; $params[] = $statusFilter; }
if ($search)        { $where[] = "(p.org_name LIKE ? OR p.reg_number LIKE ? OR u.email LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
$whereSQL = $where ? "WHERE ".implode(' AND ', $where) : '';
$providers = DB::query("SELECT p.*, u.email, u.name as contact_name FROM providers p JOIN users u ON u.id=p.user_id $whereSQL ORDER BY FIELD(p.status,'pending','approved','rejected'), p.created_at DESC", $params);

$counts = DB::row("SELECT SUM(status='pending') as pending, SUM(status='approved') as approved, SUM(status='rejected') as rejected, COUNT(*) as total FROM providers");

// For detail view
$viewProvider = null;
if ($action_view === 'review' && $viewId) {
    $viewProvider = DB::row("SELECT p.*, u.email, u.name as contact_name, u.phone as user_phone FROM providers p JOIN users u ON u.id=p.user_id WHERE p.id=?", [$viewId]);
}

$pageTitle = 'Provider Registrations';
$sidebarRole = 'officer'; $activePage = 'providers';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">Provider Registrations</h3>
  <div style="display:flex;gap:8px;">
    <a href="?status=pending" class="badge badge-pending" style="padding:8px 14px;cursor:pointer;font-size:12px;">⏳ Pending: <?=$counts['pending']?></a>
    <a href="?status=approved" class="badge badge-approved" style="padding:8px 14px;cursor:pointer;font-size:12px;"><i class="fas fa-check"></i> Approved: <?=$counts['approved']?></a>
    <a href="?status=rejected" class="badge badge-rejected" style="padding:8px 14px;cursor:pointer;font-size:12px;"><i class="fas fa-times"></i> Rejected: <?=$counts['rejected']?></a>
    <a href="?" class="badge badge-draft" style="padding:8px 14px;cursor:pointer;font-size:12px;">All: <?=$counts['total']?></a>
  </div>
</div>

<div style="padding:24px 32px;">

  <?php if(isset($_GET['msg'])): ?>
  <div class="alert alert-success mb-16"><span><i class="fas fa-check"></i></span><span><?=htmlspecialchars($_GET['msg'])?></span></div>
  <?php endif; ?>

  <!-- Filter Bar -->
  <div class="filter-bar">
    <input type="text" id="srch" class="form-control" placeholder="Search by name, registration no, email..." value="<?=htmlspecialchars($search)?>" style="flex:1;">
    <select id="stFlt" class="form-control" style="width:auto;">
      <option value="">All Status</option>
      <option value="pending"  <?=$statusFilter==='pending'?'selected':''?>>Pending</option>
      <option value="approved" <?=$statusFilter==='approved'?'selected':''?>>Approved</option>
      <option value="rejected" <?=$statusFilter==='rejected'?'selected':''?>>Rejected</option>
    </select>
    <button class="btn btn-primary btn-sm" onclick="window.location='?search='+encodeURIComponent(document.getElementById('srch').value)+'&status='+document.getElementById('stFlt').value">Filter</button>
    <a href="?" class="btn btn-ghost btn-sm">Reset</a>
  </div>

  <!-- Table -->
  <div class="card card-red-top">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th class="sortable-th">Provider Name</th>
            <th>Reg. No.</th>
            <th>Contact Email</th>
            <th class="sortable-th">Submitted</th>
            <th>Status</th>
            <th>Docs</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($providers)): ?>
          <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-3);">No providers found.</td></tr>
          <?php else: ?>
          <?php foreach($providers as $i=>$p): ?>
          <tr>
            <td style="color:var(--text-3);"><?=$i+1?></td>
            <td style="font-weight:600;"><?=htmlspecialchars($p['org_name'])?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=htmlspecialchars($p['reg_number'])?></td>
            <td style="font-size:12px;"><?=htmlspecialchars($p['email'])?></td>
            <td style="font-size:12px;color:var(--text-3);"><?=date('d M Y',strtotime($p['created_at']))?></td>
            <td><span class="badge badge-<?=$p['status']?>"><?=ucfirst($p['status'])?></span></td>
            <td style="font-size:12px;">
              <?=$p['doc_registration']?'<span title="Registration doc"><i class="fas fa-file-alt"></i></span>':''?>
              <?=$p['doc_accreditation']?'<span title="Accreditation doc"><i class="fas fa-trophy"></i></span>':''?>
              <?=!$p['doc_registration']&&!$p['doc_accreditation']?'<span style="color:var(--text-3);">—</span>':''?>
            </td>
            <td>
              <button onclick="openReview(<?=htmlspecialchars(json_encode($p))?>, event)" class="btn btn-<?=$p['status']==='pending'?'primary':'outline'?> btn-sm">
                <?=$p['status']==='pending'?'Review':'View'?>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>
</div>

<!-- Review Modal -->
<div class="modal-overlay" id="reviewModal">
  <div class="modal modal-wide">
    <div class="modal-header">
      <h4 class="modal-title" id="modalOrgName">Provider Details</h4>
      <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div style="display:grid;grid-template-columns:1fr 280px;gap:24px;">
        <!-- Details -->
        <div>
          <div class="label-caps" style="margin-bottom:12px;">Organisation Information</div>
          <table style="width:100%;font-size:13px;border-collapse:collapse;" id="modalDetails"></table>
          <div class="label-caps" style="margin:20px 0 12px;">Uploaded Documents</div>
          <div id="modalDocs" style="display:flex;gap:10px;flex-wrap:wrap;"></div>
          <div class="label-caps" style="margin:20px 0 12px;">Status Timeline</div>
          <div id="modalTimeline"></div>
        </div>
        <!-- Actions -->
        <div>
          <div style="background:var(--bg);border-radius:10px;padding:20px;">
            <div class="label-caps" style="margin-bottom:12px;">Current Status</div>
            <div id="modalStatusBadge" style="margin-bottom:20px;"></div>
            <form method="POST" id="approveForm">
              <input type="hidden" name="provider_id" id="modalPid" value="">
              <input type="hidden" name="action" id="modalAction" value="">
              <div class="form-group" id="reasonGroup" style="display:none;">
                <label class="form-label">Rejection Reason <span class="req">*</span></label>
                <textarea name="reason" id="rejReason" class="form-control" rows="3" placeholder="Explain why this application was rejected..."></textarea>
              </div>
              <button type="button" onclick="submitDecision('approve')" class="btn btn-success btn-full mb-12" id="approveBtn"><i class="fas fa-check"></i> Approve</button>
              <button type="button" onclick="submitDecision('reject')"  class="btn btn-danger btn-full" id="rejectBtn"><i class="fas fa-times"></i> Reject</button>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" data-modal-close>Close</button>
    </div>
  </div>
</div>

<script>
function openReview(p, e) {
  e.preventDefault();
  document.getElementById('modalOrgName').textContent = p.org_name;
  document.getElementById('modalPid').value = p.id;
  document.getElementById('modalStatusBadge').innerHTML = `<span class="badge badge-${p.status}" style="font-size:13px;">${p.status.charAt(0).toUpperCase()+p.status.slice(1)}</span>`;

  const rows = [
    ['Organisation', p.org_name],
    ['Reg. Number', p.reg_number],
    ['Contact Person', p.contact_person || p.contact_name],
    ['Email', p.email],
    ['Phone', p.phone || '—'],
    ['Category', p.category || '—'],
    ['Description', p.description ? p.description.slice(0,200)+'...' : '—'],
    ['Submitted', new Date(p.created_at).toLocaleDateString('en-MY', {day:'2-digit',month:'short',year:'numeric'})],
  ];
  document.getElementById('modalDetails').innerHTML = rows.map(r =>
    `<tr style="border-bottom:1px solid var(--border);">
      <td style="padding:8px 4px;font-weight:600;color:var(--text-2);width:160px;">${r[0]}</td>
      <td style="padding:8px 4px;">${r[1]}</td>
    </tr>`).join('');

  const docs = [];
  if (p.doc_registration) docs.push(`<div class="badge badge-draft" style="font-size:12px;padding:8px 12px;"><i class="fas fa-file-alt"></i> Registration Doc</div>`);
  if (p.doc_accreditation) docs.push(`<div class="badge badge-draft" style="font-size:12px;padding:8px 12px;"><i class="fas fa-trophy"></i> Accreditation Doc</div>`);
  document.getElementById('modalDocs').innerHTML = docs.length ? docs.join('') : '<span style="font-size:13px;color:var(--text-3);">No documents uploaded.</span>';

  const timeline = [
    {label:'Submitted', done:true, date: new Date(p.created_at).toLocaleDateString()},
    {label:'Under Review', done: p.status !== 'pending', date: p.status !== 'pending' ? '—' : 'In progress'},
    {label: p.status === 'approved' ? 'Approved' : p.status === 'rejected' ? 'Rejected' : 'Decision', done: p.status !== 'pending', date: p.approved_at ? new Date(p.approved_at).toLocaleDateString() : '—'},
  ];
  document.getElementById('modalTimeline').innerHTML = timeline.map(t =>
    `<div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
      <div style="width:24px;height:24px;border-radius:50%;background:${t.done?'var(--success)':'var(--border)'};display:flex;align-items:center;justify-content:center;font-size:11px;color:#fff;flex-shrink:0;">${t.done?'<i class="fas fa-check"></i>':'○'}</div>
      <div><div style="font-size:13px;font-weight:600;">${t.label}</div><div style="font-size:11px;color:var(--text-3);">${t.date}</div></div>
    </div>`).join('');

  const isPending = p.status === 'pending';
  document.getElementById('approveBtn').disabled = !isPending;
  document.getElementById('rejectBtn').disabled  = !isPending;
  if (!isPending) {
    document.getElementById('approveBtn').classList.add('disabled');
    document.getElementById('rejectBtn').classList.add('disabled');
  }
  if (p.rejection_reason) {
    document.getElementById('reasonGroup').style.display = 'block';
    document.getElementById('rejReason').value = p.rejection_reason;
    document.getElementById('rejReason').disabled = true;
  } else {
    document.getElementById('reasonGroup').style.display = 'none';
    document.getElementById('rejReason').disabled = false;
  }
  ModalManager.open('reviewModal');
}
function submitDecision(action) {
  if (action === 'reject') {
    document.getElementById('reasonGroup').style.display = 'block';
    const reason = document.getElementById('rejReason').value.trim();
    if (!reason) { Toast.show('Please provide a rejection reason.','warning'); return; }
  }
  document.getElementById('modalAction').value = action;
  document.getElementById('approveForm').submit();
}
</script>
<?php include '../../includes/footer.php'; ?>
