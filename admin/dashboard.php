<?php
require_once '../php/config.php';
requireRole('admin');

// Stats
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalEmployers= $pdo->query("SELECT COUNT(*) FROM users WHERE role='employer'")->fetchColumn();
$totalJobs     = $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
$activeJobs    = $pdo->query("SELECT COUNT(*) FROM jobs WHERE is_active=1 AND deadline>=CURDATE()")->fetchColumn();
$flaggedJobs   = $pdo->query("SELECT COUNT(*) FROM jobs WHERE is_flagged=1")->fetchColumn();
$totalApps     = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$bannedUsers   = $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned=1")->fetchColumn();

// Recent users
$recentUsers = $pdo->query("SELECT * FROM users WHERE role!='admin' ORDER BY created_at DESC LIMIT 6")->fetchAll();

// Recent jobs
$recentJobs = $pdo->query("
    SELECT j.*, COALESCE(ep.company_name, u.full_name) AS company_name,
           (SELECT COUNT(*) FROM applications WHERE job_id=j.id) AS app_count
    FROM jobs j JOIN users u ON j.employer_id=u.id
    LEFT JOIN employer_profiles ep ON u.id=ep.user_id
    ORDER BY j.created_at DESC LIMIT 5
")->fetchAll();

// Flagged jobs
$flagged = $pdo->query("
    SELECT j.*, COALESCE(ep.company_name, u.full_name) AS company_name
    FROM jobs j JOIN users u ON j.employer_id=u.id
    LEFT JOIN employer_profiles ep ON u.id=ep.user_id
    WHERE j.is_flagged=1
")->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Dashboard — TalentBridge</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../php/navbar.php'; ?>

<div class="dashboard-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-section">
      <div class="sidebar-section-label">Admin Panel</div>
      <ul class="sidebar-nav">
        <li class="active"><a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Overview</a></li>
        <li><a href="users.php"><i class="fa-solid fa-users"></i> Manage Users</a></li>
        <li><a href="jobs.php"><i class="fa-solid fa-briefcase"></i> Manage Jobs</a></li>
      </ul>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-section-label">Alerts</div>
      <ul class="sidebar-nav">
        <?php if ($flaggedJobs > 0): ?>
        <li><a href="jobs.php?filter=flagged" style="color:var(--danger)">
          <i class="fa-solid fa-flag" style="color:var(--danger)"></i>
          <?= $flaggedJobs ?> Flagged Jobs
        </a></li>
        <?php endif; ?>
        <?php if ($bannedUsers > 0): ?>
        <li><a href="users.php?filter=banned">
          <i class="fa-solid fa-ban" style="color:var(--warning)"></i>
          <?= $bannedUsers ?> Banned Users
        </a></li>
        <?php endif; ?>
      </ul>
    </div>
  </aside>

  <main class="dashboard-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" data-autodismiss>
      <i class="fa-solid fa-circle-check"></i> <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <div class="page-header">
      <div class="page-title">Admin Overview</div>
      <div class="page-subtitle">Platform health at a glance · <?= date('l, F j, Y') ?></div>
    </div>

    <!-- TOP STATS -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
      <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Total Users</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-briefcase"></i></div>
        <div><div class="stat-value"><?= $totalJobs ?></div><div class="stat-label">Total Jobs</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-paper-plane"></i></div>
        <div><div class="stat-value"><?= $totalApps ?></div><div class="stat-label">Applications</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-circle-dot"></i></div>
        <div><div class="stat-value"><?= $activeJobs ?></div><div class="stat-label">Active Listings</div></div>
      </div>
    </div>

    <!-- SECONDARY STATS -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:32px">
      <?php
      $secondaryStats = [
        [$totalStudents, 'Students', '#dbeafe', '#1d4ed8', 'fa-graduation-cap'],
        [$totalEmployers, 'Employers', '#ede9fe', '#7c3aed', 'fa-building'],
        [$flaggedJobs, 'Flagged Jobs', '#fee2e2', '#991b1b', 'fa-flag'],
        [$bannedUsers, 'Banned Users', '#fef3c7', '#92400e', 'fa-ban'],
      ];
      foreach ($secondaryStats as [$val, $label, $bg, $col, $icon]): ?>
      <div style="background:<?= $bg ?>;border-radius:var(--radius);padding:16px 20px;display:flex;align-items:center;gap:12px">
        <i class="fa-solid <?= $icon ?>" style="color:<?= $col ?>;font-size:1.2rem"></i>
        <div>
          <div style="font-family:var(--font-display);font-weight:700;font-size:1.4rem;color:<?= $col ?>"><?= $val ?></div>
          <div style="font-size:0.78rem;color:<?= $col ?>;opacity:0.8"><?= $label ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($flagged)): ?>
    <!-- FLAGGED JOBS ALERT -->
    <div class="card" style="border-color:var(--danger);margin-bottom:24px">
      <div class="card-header" style="background:var(--danger-light)">
        <div class="card-title" style="color:var(--danger)"><i class="fa-solid fa-triangle-exclamation"></i> Flagged Jobs Require Review</div>
        <a href="jobs.php?filter=flagged" class="btn btn-danger btn-sm">Review All</a>
      </div>
      <table class="table">
        <thead><tr><th>Title</th><th>Company</th><th>Posted</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($flagged as $j): ?>
          <tr>
            <td style="font-weight:600"><?= e($j['title']) ?></td>
            <td><?= e($j['company_name']) ?></td>
            <td><?= timeAgo($j['created_at']) ?></td>
            <td>
              <a href="jobs.php?unflag=<?= $j['id'] ?>" class="btn btn-ghost btn-sm">Approve</a>
              <a href="jobs.php?delete=<?= $j['id'] ?>" class="btn btn-danger btn-sm"
                 data-confirm="Permanently delete this job?">Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
      <!-- RECENT USERS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fa-solid fa-users" style="color:var(--accent)"></i> Recent Users</div>
          <a href="users.php" class="btn btn-ghost btn-sm">Manage All</a>
        </div>
        <table class="table">
          <thead><tr><th>User</th><th>Role</th><th>Joined</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($recentUsers as $u): ?>
            <tr>
              <td>
                <div style="font-weight:600;color:var(--gray-800)"><?= e($u['full_name']) ?></div>
                <div style="font-size:0.75rem;color:var(--gray-400)"><?= e($u['email']) ?></div>
              </td>
              <td><span class="job-badge badge-<?= $u['role']==='student'?'internship':'part-time' ?>"><?= ucfirst($u['role']) ?></span></td>
              <td><?= timeAgo($u['created_at']) ?></td>
              <td>
                <?php if ($u['is_banned']): ?>
                <span class="job-badge badge-rejected">Banned</span>
                <?php else: ?>
                <span class="job-badge badge-accepted">Active</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- RECENT JOBS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fa-solid fa-briefcase" style="color:var(--accent)"></i> Recent Job Posts</div>
          <a href="jobs.php" class="btn btn-ghost btn-sm">Manage All</a>
        </div>
        <table class="table">
          <thead><tr><th>Job</th><th>Company</th><th>Apps</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($recentJobs as $j): ?>
            <tr>
              <td>
                <div style="font-weight:600;color:var(--gray-800)"><?= e($j['title']) ?></div>
                <span class="job-badge badge-<?= e($j['type']) ?>"><?= e($j['type']) ?></span>
              </td>
              <td><?= e($j['company_name']) ?></td>
              <td><?= $j['app_count'] ?></td>
              <td>
                <a href="jobs.php?flag=<?= $j['id'] ?>" class="btn btn-ghost btn-sm" title="Flag">
                  <i class="fa-solid fa-flag" style="color:<?= $j['is_flagged']?'var(--danger)':'var(--gray-400)' ?>"></i>
                </a>
                <a href="jobs.php?delete=<?= $j['id'] ?>" class="btn btn-ghost btn-sm" style="color:var(--danger)"
                   data-confirm="Delete this job permanently?">
                  <i class="fa-solid fa-trash"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
