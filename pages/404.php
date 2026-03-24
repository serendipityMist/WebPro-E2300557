<?php // pages/404.php
$appUrl = defined('APP_URL') ? APP_URL : '/ems';
$pageTitle = '404 — Page Not Found';
?>
<!DOCTYPE html><html lang="en" data-theme="light">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>404 — Page Not Found | EduSkill</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?=$appUrl?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head>
<body>
<nav class="navbar">
  <a href="<?=$appUrl?>/index.php" class="navbar-brand">
    <img src="<?=$appUrl?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img">
    <span class="navbar-name" style="display:none;">Edu<span>Skill</span></span>
  </a>
  <div class="navbar-right">
    <div class="theme-toggle" style="display:inline-flex;">
      <div class="theme-toggle-btn active" data-mode="light"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark"><i class="fas fa-moon"></i></div>
    </div>
  </div>
</nav>
<div style="min-height:calc(100vh - 64px);display:flex;align-items:center;justify-content:center;padding:40px 24px;text-align:center;">
  <div>
    <div style="font-size:160px;font-weight:900;color:var(--red);line-height:1;margin-bottom:8px;letter-spacing:-8px;">404</div>
    <div style="font-size:48px;margin-bottom:16px;"><i class="fas fa-search"></i></div>
    <h2 style="margin-bottom:10px;">Page Not Found</h2>
    <p style="font-size:14px;color:var(--text-3);max-width:360px;margin:0 auto 28px;line-height:1.7;">The page you are looking for doesn't exist or has been moved. Let us help you get back on track.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:24px;">
      <a href="<?=$appUrl?>/index.php" class="btn btn-primary btn-lg"><i class="fas fa-arrow-left"></i> Back to Homepage</a>
      <a href="<?=$appUrl?>/pages/courses.php" class="btn btn-outline btn-lg">Browse Courses</a>
    </div>
    <div style="display:flex;justify-content:center;gap:8px;max-width:400px;margin:0 auto;">
      <input type="text" class="form-control" placeholder="Search for something..." id="s404" onkeydown="if(event.key==='Enter')window.location='<?=$appUrl?>/pages/courses.php?search='+this.value">
      <button class="btn btn-primary" onclick="window.location='<?=$appUrl?>/pages/courses.php?search='+document.getElementById('s404').value">Go</button>
    </div>
  </div>
</div>
<script src="<?=$appUrl?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body></html>
