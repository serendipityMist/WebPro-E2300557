<?php
// includes/header.php
// Usage: include with $pageTitle and optional $role set
$pageTitle = $pageTitle ?? APP_NAME;
$role = $role ?? 'public';
$hideTopNavbar = $hideTopNavbar ?? false;
$user = Auth::isLoggedIn() ? Auth::user() : null;
$unreadNotifs = 0;
if ($user) {
    $row = DB::row("SELECT COUNT(*) as c FROM notifications WHERE user_id=? AND is_read=0", [$user['id']]);
    $unreadNotifs = $row['c'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — EMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <meta name="description" content="EduSkill Marketplace System — Government-backed online learning platform">
</head>
<body>

<!-- Toast Container -->
<div id="toast-container" class="toast-container"></div>

<?php if (!$hideTopNavbar): ?>
<!-- Navbar -->
<nav class="navbar">
  <button class="hamburger" id="hamburger-btn" aria-label="Menu"><i class="fas fa-bars"></i></button>

  <a href="<?= APP_URL ?>/index.php" class="navbar-brand">
    <img src="<?= APP_URL ?>/assets/img/brand-logo.png" alt="EduSkill" class="brand-logo-img">
    <span class="navbar-name" style="display:none;">Edu<span>Skill</span></span>
  </a>

  <?php if ($role === 'public'): ?>
  <div class="navbar-links">
    <a href="<?= APP_URL ?>/index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">Home</a>
    <a href="<?= APP_URL ?>/pages/courses.php">Browse Courses</a>
    <a href="<?= APP_URL ?>/pages/about.php">About</a>
    <a href="<?= APP_URL ?>/pages/faq.php">FAQ</a>
    <a href="<?= APP_URL ?>/pages/contact.php">Contact</a>
  </div>
  <?php elseif ($user): ?>
  <div class="navbar-links">
    <a href="<?= APP_URL ?>/index.php"><i class="fas fa-house"></i> Home</a>
    <a href="<?= APP_URL ?>/pages/courses.php"><i class="fas fa-book-open"></i> Courses</a>
    <a href="<?= APP_URL ?>/pages/<?= $user['role'] ?>/dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
  </div>
  <?php endif; ?>

  <div class="navbar-right">
    <!-- Theme Toggle -->
    <div class="theme-toggle" title="Toggle dark/light mode">
      <div class="theme-toggle-btn active" data-mode="light" title="Light mode"><i class="fas fa-sun"></i></div>
      <div class="theme-toggle-btn" data-mode="dark" title="Dark mode"><i class="fas fa-moon"></i></div>
    </div>

    <?php if ($user): ?>
    <!-- Notifications -->
    <a href="<?= APP_URL ?>/pages/<?= $user['role'] ?>/notifications.php" class="notif-btn" title="Notifications">
      <i class="fas fa-bell"></i>
      <?php if ($unreadNotifs > 0): ?>
      <span class="notif-badge"><?= $unreadNotifs > 9 ? '9+' : $unreadNotifs ?></span>
      <?php endif; ?>
    </a>

    <!-- User Menu -->
    <div class="user-menu">
      <div class="user-avatar" data-dropdown="#user-dropdown">
        <div class="avatar-circle"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
        <div>
          <div class="avatar-name"><?= htmlspecialchars($user['name']) ?></div>
          <div class="avatar-role"><?= ucfirst($user['role']) ?></div>
        </div>
        <span style="font-size:10px;color:var(--text-3)"><i class="fas fa-chevron-down" style="font-size:10px"></i></span>
      </div>
      <div class="dropdown-menu" id="user-dropdown">
        <a href="<?= APP_URL ?>/pages/<?= $user['role'] ?>/dashboard.php" class="dropdown-item"><i class="fas fa-chart-bar" style="width:16px"></i> Dashboard</a>
        <div class="dropdown-divider"></div>
        <a href="<?= APP_URL ?>/auth/logout.php" class="dropdown-item danger"><i class="fas fa-sign-out-alt" style="width:16px"></i> Logout</a>
      </div>
    </div>

    <?php else: ?>
    <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-outline btn-sm">Login</a>
    <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Register</a>
    <?php endif; ?>
  </div>
</nav>
<?php endif; ?>
