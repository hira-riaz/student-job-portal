<?php
require_once '../php/config.php';
requireRole('student');

$userId = $_SESSION['user_id'];
$name   = $_SESSION['full_name'];

// Stats
$totalApps    = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id=?");
$totalApps->execute([$userId]);
$totalApps = $totalApps->fetchColumn();

$accepted = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id=? AND status='accepted'");
$accepted->execute([$userId]);
$accepted = $accepted->fetchColumn();

$pending = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id=? AND status='pending'");
$pending->execute([$userId]);
$pending = $pending->fetchColumn();

$totalJobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE is_active=1 AND deadline>=CURDATE()")->fetchColumn();

// Recent applications
$stmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.type AS job_type, j.location,
           COALESCE(ep.company_name, u.full_name) AS company_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN users u ON j.employer_id = u.id
    LEFT JOIN employer_profiles ep ON u.id = ep.user_id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentApps = $stmt->fetchAll();

// Recommended jobs (latest, not yet applied)
$stmt = $pdo->prepare("
    SELECT j.*, COALESCE(ep.company_name, u.full_name) AS company_name
    FROM jobs j
    JOIN users u ON j.employer_id = u.id
    LEFT JOIN employer_profiles ep ON u.id = ep.user_id
    WHERE j.is_active=1 AND j.deadline>=CURDATE() AND j.is_flagged=0
      AND j.id NOT IN (SELECT job_id FROM applications WHERE student_id=?)
    ORDER BY j.created_at DESC
    LIMIT 4
");
$stmt->execute([$userId]);
$recommendedJobs = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Student Dashboard — TalentBridge</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php include '../php/navbar.php'; ?>

<div class="dashboard-layout">
  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-section">
      <div class="sidebar-section-label">Menu</div>
      <ul class="sidebar-nav">
        <li class="active"><a href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a></li>
        <li><a href="browse.php"><i class="fa-solid fa-magnifying-glass"></i> Browse Jobs</a></li>
        <li><a href="applications.php"><i class="fa-solid fa-file-lines"></i> My Applications</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-user"></i> My Profile</a></li>
      </ul>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-section-label">Quick Stats</div>
      <ul class="sidebar-nav">
        <li><a href="applications.php?status=pending"><i class="fa-solid fa-clock"></i> <?= $pending ?> Pending</a></li>
        <li><a href="applications.php?status=accepted"><i class="fa-solid fa-circle-check" style="color:var(--success)"></i> <?= $accepted ?> Accepted</a></li>
      </ul>
    </div>
    <div style="padding:16px 20px;margin-top:auto">
      <a href="../logout.php" class="btn btn-ghost btn-sm btn-block">
        <i class="fa-solid fa-right-from-bracket"></i> Sign Out
      </a>
    </div>
  </aside>

  <!-- CONTENT -->
  <main class="dashboard-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" data-autodismiss>
      <i class="fa-solid fa-circle-check"></i> <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <div class="page-header">
      <div class="page-title">Welcome back, <?= e(explode(' ',$name)[0]) ?> 👋</div>
      <div class="page-subtitle">Here's what's happening with your job search.</div>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-paper-plane"></i></div>
        <div>
          <div class="stat-value"><?= $totalApps ?></div>
          <div class="stat-label">Total Applied</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
        <div>
          <div class="stat-value"><?= $pending ?></div>
          <div class="stat-label">Pending Review</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div>
          <div class="stat-value"><?= $accepted ?></div>
          <div class="stat-label">Accepted</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-briefcase"></i></div>
        <div>
          <div class="stat-value"><?= $totalJobs ?></div>
          <div class="stat-label">Jobs Available</div>
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">

      <!-- RECENT APPLICATIONS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--accent)"></i> Recent Applications</div>
          <a href="applications.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <?php if (empty($recentApps)): ?>
        <div class="empty-state" style="padding:40px">
          <div class="empty-state-icon"><i class="fa-solid fa-paper-plane"></i></div>
          <h3>No applications yet</h3>
          <p>Start applying to jobs!</p>
          <a href="browse.php" class="btn btn-primary btn-sm mt-3">Browse Jobs</a>
        </div>
        <?php else: ?>
        <table class="table">
          <thead>
            <tr>
              <th>Job</th>
              <th>Company</th>
              <th>Status</th>
              <th>Applied</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentApps as $app): ?>
            <tr>
              <td>
                <div style="font-weight:600;color:var(--gray-800)"><?= e($app['job_title']) ?></div>
                <div style="font-size:0.78rem;color:var(--gray-400)"><?= e($app['job_type']) ?> · <?= e($app['location']) ?></div>
              </td>
              <td><?= e($app['company_name']) ?></td>
              <td><span class="job-badge badge-<?= $app['status'] ?>"><?= ucfirst($app['status']) ?></span></td>
              <td><?= timeAgo($app['applied_at']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

      <!-- RECOMMENDED JOBS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fa-solid fa-star" style="color:var(--warning)"></i> Recommended For You</div>
          <a href="browse.php" class="btn btn-ghost btn-sm">Browse All</a>
        </div>
        <?php if (empty($recommendedJobs)): ?>
        <div class="empty-state" style="padding:40px">
          <div class="empty-state-icon"><i class="fa-solid fa-briefcase"></i></div>
          <h3>You've seen all jobs!</h3>
          <p>Check back soon for new listings.</p>
        </div>
        <?php else: ?>
        <div style="padding:8px">
          <?php foreach ($recommendedJobs as $job):
            $initial = strtoupper(substr($job['company_name'],0,2));
          ?>
          <a href="job-detail.php?id=<?= $job['id'] ?>" style="display:flex;align-items:center;gap:14px;padding:14px 16px;border-radius:var(--radius);text-decoration:none;transition:var(--transition);margin-bottom:4px" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background='transparent'">
            <div class="job-card-logo" style="width:40px;height:40px;font-size:0.9rem"><?= $initial ?></div>
            <div style="flex:1">
              <div style="font-weight:600;font-size:0.88rem;color:var(--gray-800)"><?= e($job['title']) ?></div>
              <div style="font-size:0.78rem;color:var(--gray-400)"><?= e($job['company_name']) ?> · <?= e($job['location']) ?></div>
            </div>
            <span class="job-badge badge-<?= $job['type'] ?>"><?= e($job['type']) ?></span>
          </a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- CTA if no apps -->
    <?php if ($totalApps == 0): ?>
    <div style="margin-top:24px;background:linear-gradient(135deg,var(--accent),#7c3aed);border-radius:var(--radius-xl);padding:36px;color:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px">
      <div>
        <div style="font-family:var(--font-display);font-size:1.3rem;font-weight:800;margin-bottom:6px">Ready to land your first internship?</div>
        <p style="color:rgba(255,255,255,0.8);font-size:0.9rem">Browse <?= $totalJobs ?> active jobs and apply with a single cover note.</p>
      </div>
      <a href="browse.php" class="btn btn-lg" style="background:white;color:var(--accent);font-weight:700">
        <i class="fa-solid fa-search"></i> Browse Jobs
      </a>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
