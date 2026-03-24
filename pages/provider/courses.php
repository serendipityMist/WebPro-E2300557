<?php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('provider');
$user     = Auth::user();
$provider = DB::row("SELECT * FROM providers WHERE user_id=? AND status='approved'", [$user['id']]);
if (!$provider) { header("Location: ".APP_URL."/pages/provider/pending.php"); exit; }

// Handle CRUD
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean($_POST['action'] ?? '');
    if ($action === 'save') {
        $cid   = (int)($_POST['course_id'] ?? 0);
        $title = clean($_POST['title'] ?? '');
        $cat   = clean($_POST['category'] ?? '');
        $desc  = clean($_POST['description'] ?? '');
        $dur   = clean($_POST['duration'] ?? '');
        $mode  = clean($_POST['mode'] ?? 'online');
        $price = (float)($_POST['price'] ?? 0);
        $origP = (float)($_POST['original_price'] ?? 0);
        $max   = (int)($_POST['max_participants'] ?? 0) ?: null;
        $level = clean($_POST['level'] ?? 'all');
        $status= clean($_POST['status'] ?? 'draft');
        $slug  = strtolower(preg_replace('/[^a-z0-9]+/','-',trim($title))) . '-' . time();

        if ($cid) {
            DB::execute("UPDATE courses SET title=?,category=?,description=?,duration=?,mode=?,price=?,original_price=?,max_participants=?,level=?,status=?,updated_at=NOW() WHERE id=? AND provider_id=?",
                [$title,$cat,$desc,$dur,$mode,$price,$origP?:null,$max,$level,$status,$cid,$provider['id']]);
            $msg = 'Course updated successfully.';
        } else {
            DB::insert("INSERT INTO courses (provider_id,title,slug,category,description,duration,mode,price,original_price,max_participants,level,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                [$provider['id'],$title,$slug,$cat,$desc,$dur,$mode,$price,$origP?:null,$max,$level,$status]);
            $msg = 'Course added successfully.';
        }
    } elseif ($action === 'delete') {
        $cid = (int)($_POST['course_id'] ?? 0);
        DB::execute("DELETE FROM courses WHERE id=? AND provider_id=?", [$cid,$provider['id']]);
        $msg = 'Course deleted.';
    }
    header("Location: ".$_SERVER['PHP_SELF']."?msg=".urlencode($msg)); exit;
}

$filterStatus = clean($_GET['status'] ?? '');
$search       = clean($_GET['search'] ?? '');
$where = ["provider_id=?"]; $params = [$provider['id']];
if ($filterStatus) { $where[] = "status=?"; $params[] = $filterStatus; }
if ($search)        { $where[] = "title LIKE ?"; $params[] = "%$search%"; }
$courses = DB::query("SELECT * FROM courses WHERE ".implode(' AND ',$where)." ORDER BY created_at DESC", $params);

// Edit course
$editCourse = null;
if (isset($_GET['action']) && $_GET['action']==='edit' && isset($_GET['id'])) {
    $editCourse = DB::row("SELECT * FROM courses WHERE id=? AND provider_id=?", [(int)$_GET['id'], $provider['id']]);
}

$pageTitle = 'My Courses';
$sidebarRole = 'provider'; $activePage = 'courses';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div class="layout-sidebar">
<?php include '../../includes/sidebar.php'; ?>
<div class="sidebar-content">

<div class="page-title-bar">
  <h3 class="page-title">My Courses</h3>
  <button class="btn btn-primary" data-drawer-open="courseDrawer">+ Add New Course</button>
</div>

<div style="padding:24px 32px;">

  <?php if(isset($_GET['msg'])): ?>
  <div class="alert alert-success mb-16"><span><i class="fas fa-check"></i></span><span><?=htmlspecialchars($_GET['msg'])?></span></div>
  <?php endif; ?>

  <!-- Filter Bar -->
  <div class="filter-bar">
    <input type="text" id="courseSearch" class="form-control" placeholder="Search courses..." value="<?=htmlspecialchars($search)?>" style="flex:1;min-width:200px;">
    <select id="statusFilter" class="form-control" style="width:auto;">
      <option value="">All Status</option>
      <option value="active"   <?=$filterStatus==='active'?'selected':''?>>Active</option>
      <option value="draft"    <?=$filterStatus==='draft'?'selected':''?>>Draft</option>
      <option value="inactive" <?=$filterStatus==='inactive'?'selected':''?>>Inactive</option>
    </select>
    <button class="btn btn-primary btn-sm" onclick="applyFilters()">Filter</button>
    <div style="margin-left:auto;display:flex;gap:8px;font-size:12px;color:var(--text-3);">
      <span class="badge badge-active"><?=count(array_filter($courses,fn($c)=>$c['status']==='active'))?> Active</span>
      <span class="badge badge-draft"><?=count(array_filter($courses,fn($c)=>$c['status']==='draft'))?> Draft</span>
    </div>
  </div>

  <?php if(empty($courses)): ?>
  <div class="empty-state card">
    <div class="empty-icon"><i class="fas fa-book-open"></i></div>
    <div class="empty-title">No courses yet</div>
    <div class="empty-text">Add your first course to start attracting learners.</div>
    <button class="btn btn-primary mt-8" data-drawer-open="courseDrawer">+ Add Your First Course</button>
  </div>
  <?php else: ?>
  <div class="grid-3">
    <?php foreach($courses as $c): ?>
    <div class="card card-hover" style="padding:0;overflow:hidden;display:flex;flex-direction:column;">
      <div style="background:var(--black);height:120px;display:flex;align-items:center;justify-content:center;position:relative;">
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:48px;height:48px;opacity:0.2;">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        <div style="position:absolute;top:10px;right:10px;">
          <span class="badge badge-<?=$c['status']?>"><?=ucfirst($c['status'])?></span>
        </div>
      </div>
      <div style="padding:16px;flex:1;display:flex;flex-direction:column;gap:6px;">
        <div style="font-weight:700;font-size:14px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?=htmlspecialchars($c['title'])?></div>
        <?php if($c['category']): ?><span class="badge badge-red" style="align-self:flex-start;"><?=esc_text($c['category'])?></span><?php endif; ?>
        <div style="display:flex;gap:12px;font-size:12px;color:var(--text-3);">
          <?php if($c['duration']): ?><span>⏱ <?=htmlspecialchars($c['duration'])?></span><?php endif; ?>
          <span class="badge badge-<?=$c['mode']?>" style="font-size:10px;"><?=ucfirst($c['mode'])?></span>
        </div>
        <div style="display:flex;align-items:center;gap:8px;margin-top:auto;padding-top:8px;">
          <div style="font-size:18px;font-weight:800;color:var(--red);"><?=formatCurrency($c['price'])?></div>
          <div style="font-size:12px;color:var(--text-3);margin-left:auto;"><i class="fas fa-users"></i> <?=$c['total_enrolled']?> enrolled</div>
        </div>
      </div>
      <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;gap:8px;">
        <button onclick="editCourse(<?=htmlspecialchars(json_encode($c))?>, event)" class="btn btn-outline btn-sm" style="flex:1;"><i class="fas fa-pen"></i> Edit</button>
        <button onclick="confirmDelete(<?=$c['id']?>, '<?=addslashes($c['title'])?>')" class="btn btn-ghost btn-sm" style="flex:1;color:var(--red);border-color:var(--red);"><i class="fas fa-trash-alt"></i> Delete</button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</div>
</div>

<!-- Course Drawer -->
<div class="drawer-overlay" id="courseDrawer_overlay"></div>
<div class="drawer" id="courseDrawer">
  <div class="drawer-header">
    <h4 class="drawer-title" id="drawerTitle">Add New Course</h4>
    <button class="modal-close" data-drawer-close><i class="fas fa-times"></i></button>
  </div>
  <div class="drawer-body">
    <form method="POST" id="courseForm" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="course_id" id="drawerCourseId" value="0">
      <div class="form-group">
        <label class="form-label">Course Title <span class="req">*</span></label>
        <input type="text" name="title" id="drawerTitle_" class="form-control" placeholder="e.g. Python for Beginners" required>
        <div class="form-error">Course title is required.</div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Category <span class="req">*</span></label>
          <select name="category" id="drawerCategory" class="form-control">
            <option value="">Select...</option>
            <?php foreach(['IT & Technology','Business & Management','Design & Creative','Healthcare','Language','Personal Development','Trades & Technical'] as $cat): ?>
            <option value="<?=$cat?>"><?=$cat?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Level</label>
          <select name="level" id="drawerLevel" class="form-control">
            <option value="all">All Levels</option>
            <option value="beginner">Beginner</option>
            <option value="intermediate">Intermediate</option>
            <option value="advanced">Advanced</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" id="drawerDesc" class="form-control" rows="4" placeholder="Describe what learners will gain..." data-max-chars="1000"></textarea>
        <div style="text-align:right;"><span class="char-counter text-sm text-muted">0/1000</span></div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Duration</label>
          <input type="text" name="duration" id="drawerDuration" class="form-control" placeholder="e.g. 2 days, 8 hours">
        </div>
        <div class="form-group">
          <label class="form-label">Mode <span class="req">*</span></label>
          <select name="mode" id="drawerMode" class="form-control">
            <option value="online">Online</option>
            <option value="physical">Physical</option>
            <option value="hybrid">Hybrid</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Price (RM) <span class="req">*</span></label>
          <input type="number" name="price" id="drawerPrice" class="form-control" placeholder="0.00" min="0" step="0.01" required>
        </div>
        <div class="form-group">
          <label class="form-label">Original Price (RM) <span style="color:var(--text-3);font-weight:400;">(Optional)</span></label>
          <input type="number" name="original_price" id="drawerOrigPrice" class="form-control" placeholder="For discount display" min="0" step="0.01">
        </div>
        <div class="form-group">
          <label class="form-label">Max Participants</label>
          <input type="number" name="max_participants" id="drawerMaxP" class="form-control" placeholder="Leave blank for unlimited" min="1">
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" id="drawerStatus" class="form-control">
            <option value="draft">Draft</option>
            <option value="active">Active (Published)</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
      </div>
    </form>
  </div>
  <div class="drawer-footer">
    <button type="button" class="btn btn-ghost" data-drawer-close>Cancel</button>
    <button type="submit" form="courseForm" class="btn btn-primary">Save Course</button>
  </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal modal-sm">
    <div class="modal-header"><h4 class="modal-title">Delete Course</h4><button class="modal-close" data-modal-close><i class="fas fa-times"></i></button></div>
    <div class="modal-body" style="text-align:center;">
      <div style="font-size:48px;margin-bottom:12px;"><i class="fas fa-exclamation-triangle"></i></div>
      <p style="font-weight:600;margin-bottom:8px;">Delete "<span id="deleteCourseName"></span>"?</p>
      <p style="font-size:13px;color:var(--text-3);">This will permanently remove the course and all associated enrolments. This action cannot be undone.</p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" data-modal-close>Cancel</button>
      <form method="POST" style="display:inline;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="course_id" id="deleteCourseId" value="">
        <button type="submit" class="btn btn-danger">Delete Course</button>
      </form>
    </div>
  </div>
</div>

<script>
function editCourse(c, e) {
  e.preventDefault();
  document.getElementById('drawerTitle').textContent = 'Edit Course';
  document.getElementById('drawerCourseId').value  = c.id;
  document.getElementById('drawerTitle_').value     = c.title;
  document.getElementById('drawerCategory').value   = c.category || '';
  document.getElementById('drawerLevel').value      = c.level    || 'all';
  document.getElementById('drawerDesc').value       = c.description || '';
  document.getElementById('drawerDuration').value   = c.duration || '';
  document.getElementById('drawerMode').value       = c.mode     || 'online';
  document.getElementById('drawerPrice').value      = c.price    || '';
  document.getElementById('drawerOrigPrice').value  = c.original_price || '';
  document.getElementById('drawerMaxP').value       = c.max_participants || '';
  document.getElementById('drawerStatus').value     = c.status   || 'draft';
  DrawerManager.open('courseDrawer');
}
function confirmDelete(id, name) {
  document.getElementById('deleteCourseId').value  = id;
  document.getElementById('deleteCourseName').textContent = name;
  ModalManager.open('deleteModal');
}
function applyFilters() {
  const s = document.getElementById('courseSearch').value;
  const st = document.getElementById('statusFilter').value;
  window.location = '?search=' + encodeURIComponent(s) + '&status=' + encodeURIComponent(st);
}
</script>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
