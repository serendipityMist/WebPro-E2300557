<?php // pages/provider/pending.php
require_once __DIR__ . '/../../includes/config.php';
Auth::requireRole('provider');
$user     = Auth::user();
$provider = DB::row("SELECT * FROM providers WHERE user_id=?", [$user['id']]);
if ($provider && $provider['status'] === 'approved') { header("Location: ".APP_URL."/pages/provider/dashboard.php"); exit; }
$pageTitle = 'Registration Under Review';
$role = 'provider';
$hideTopNavbar = true;
include '../../includes/header.php';
?>
<div style="min-height:80vh;display:flex;align-items:center;justify-content:center;padding:40px 24px;">
  <div class="card card-red-top" style="max-width:560px;width:100%;text-align:center;padding:40px;">
    <div style="font-size:56px;margin-bottom:20px;">⏳</div>
    <h2 style="margin-bottom:10px;">Registration Under Review</h2>
    <p style="font-size:14px;color:var(--text-3);line-height:1.7;margin-bottom:28px;">
      Your application for <strong><?=htmlspecialchars($provider['org_name']??'your organisation')?></strong> has been submitted and is currently being reviewed by a Ministry Officer. You will receive an email notification once a decision has been made.
    </p>
    <!-- Timeline -->
    <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:28px;">
      <?php
      $steps = [
        ['Submitted', true, date('d M Y',strtotime($provider['created_at']??'now'))],
        ['Under Review', $provider['status']!=='pending', '—'],
        ['Decision', $provider['status']!=='pending', $provider['approved_at']?date('d M Y',strtotime($provider['approved_at'])):'Pending'],
      ];
      foreach($steps as $i=>$s):
      ?>
      <div style="text-align:center;flex:1;">
        <div style="width:36px;height:36px;border-radius:50%;background:<?=$s[1]?'var(--success)':'var(--border)'?>;display:flex;align-items:center;justify-content:center;color:<?=$s[1]?'#fff':'var(--text-3)'?>;font-size:14px;font-weight:700;margin:0 auto 8px;"><?=$s[1]?'<i class="fas fa-check"></i>':$i+1?></div>
        <div style="font-size:12px;font-weight:600;"><?=$s[0]?></div>
        <div style="font-size:10px;color:var(--text-3);"><?=$s[2]?></div>
      </div>
      <?php if($i<count($steps)-1): ?><div style="flex:1;height:2px;background:<?=$s[1]?'var(--success)':'var(--border)'?>;max-width:60px;"></div><?php endif; ?>
      <?php endforeach; ?>
    </div>
    <div class="alert alert-info mb-20" style="text-align:left;">
      <span><i class="fas fa-circle-info"></i></span><span>Expected processing time: <strong>3–5 working days</strong>. Submitted on <?=date('d M Y',strtotime($provider['created_at']??'now'))?>.</span>
    </div>
    <?php if($provider['status']==='rejected'): ?>
    <div class="alert alert-danger mb-20" style="text-align:left;">
      <span><i class="fas fa-times"></i></span><div><strong>Application Not Approved</strong><br><?=htmlspecialchars($provider['rejection_reason']??'No reason provided.')?></div>
    </div>
    <a href="<?=APP_URL?>/pages/about.php#contact" class="btn btn-primary btn-full mb-12">Contact Support to Appeal</a>
    <?php else: ?>
    <a href="<?=APP_URL?>/pages/provider/pending.php" class="btn btn-outline btn-full mb-12" onclick="window.location.reload()"><i class="fas fa-sync-alt"></i> Check Status</a>
    <?php endif; ?>
    <a href="<?=APP_URL?>/auth/logout.php" class="btn btn-ghost btn-full">Logout</a>
  </div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
