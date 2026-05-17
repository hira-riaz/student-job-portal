<?php
// php/navbar.php — include inside dashboard pages
// Expects $pdo and session to already be started via config.php
$role     = $_SESSION['role']      ?? '';
$name     = $_SESSION['full_name'] ?? 'User';
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', $name))));
$initials = substr($initials, 0, 2);
?>
<nav class="navbar">
  <div class="container navbar-inner">
    <a href="<?php
      if ($role==='admin') echo '../admin/dashboard.php';
      elseif ($role==='employer') echo '../employer/dashboard.php';
      else echo '../student/dashboard.php';
    ?>" class="navbar-brand">
      <span class="brand-icon"><i class="fa-solid fa-bridge"></i></span>
      TalentBridge
    </a>
    <ul class="navbar-nav">
      <?php if ($role === 'student'): ?>
        <li><a href="../student/dashboard.php">Dashboard</a></li>
        <li><a href="../student/browse.php">Browse Jobs</a></li>
        <li><a href="../student/applications.php">My Applications</a></li>
      <?php elseif ($role === 'employer'): ?>
        <li><a href="../employer/dashboard.php">Dashboard</a></li>
        <li><a href="../employer/post-job.php">Post Job</a></li>
        <li><a href="../employer/applications.php">Applications</a></li>
      <?php elseif ($role === 'admin'): ?>
        <li><a href="../admin/dashboard.php">Dashboard</a></li>
        <li><a href="../admin/users.php">Users</a></li>
        <li><a href="../admin/jobs.php">Jobs</a></li>
      <?php endif; ?>
    </ul>
    <div class="navbar-actions">
      <div style="display:flex;align-items:center;gap:10px">
        <div style="width:34px;height:34px;background:linear-gradient(135deg,var(--accent),#7c3aed);border-radius:10px;display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:700;font-size:0.85rem;color:white">
          <?= e($initials) ?>
        </div>
        <div style="display:flex;flex-direction:column">
          <span style="font-size:0.82rem;font-weight:600;color:var(--gray-800)"><?= e($name) ?></span>
          <span style="font-size:0.72rem;color:var(--gray-400);text-transform:capitalize"><?= e($role) ?></span>
        </div>
      </div>
      <a href="../logout.php" class="btn btn-ghost btn-sm">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
      </a>
    </div>
    <button class="navbar-toggle" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
  </div>
</nav>
