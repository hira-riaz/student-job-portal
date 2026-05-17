<?php
require_once '../php/config.php';
requireRole('employer');
$userId = $_SESSION['user_id'];

// Stats
$totalJobs = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id=?");
$totalJobs->execute([$userId]); $totalJobs = $totalJobs->fetchColumn();

$activeJobs = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id=? AND is_active=1 AND deadline>=CURDATE()");
$activeJobs->execute([$userId]); $activeJobs = $activeJobs->fetchColumn();

$totalApps = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job_id=j.id WHERE j.employer_id=?");
$totalApps->execute([$userId]); $totalApps = $totalApps->fetchColumn();

$pendingApps = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job_id=j.id WHERE j.employer_id=? AND a.status='pending'");
$pendingApps->execute([$userId]); $pendingApps = $pendingApps->fetchColumn();

// Recent applications
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name AS student_name, u.email AS student_email,
           j.title AS job_title, sp.university
    FROM applications a
    JOIN users u ON a.student_id = u.id
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    JOIN jobs j ON a.job_id = j.id
    WHERE j.employer_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentApps = $stmt->fetchAll();

// My jobs
$stmt = $pdo->prepare("
    SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id=j.id) AS app_count
    FROM jobs j WHERE j.employer_id=? ORDER BY j.created_at DESC LIMIT 5
");
$stmt->execute([$userId]);
$myJobs = $stmt->fetchAll();

// Company profile
$profileStmt = $pdo->prepare("SELECT * FROM employer_profiles WHERE user_id=?");
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Employer Dashboard — TalentBridge</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../php/navbar.php'; ?>

<div class="dashboard-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-section">
      <div class="sidebar-section-label">Menu</div>
      <ul class="sidebar-nav">
        <li class="active"><a href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a></li>
        <li><a href="post-job.php"><i class="fa-solid fa-plus-circle"></i> Post a Job</a></li>
        <li><a href="my-jobs.php"><i class="fa-solid fa-briefcase"></i> My Jobs</a></li>
        <li><a href="applications.php"><i class="fa-solid fa-users"></i> Applications</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-building"></i> Company Profile</a></li>
      </ul>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-section-label">Quick Stats</div>
      <ul class="sidebar-nav">
        <li><a href="my-jobs.php"><i class="fa-solid fa-briefcase"></i> <?= $activeJobs ?> Active Jobs</a></li>
        <li><a href="applications.php?status=pending"><i class="fa-solid fa-clock" style="color:var(--warning)"></i> <?= $pendingApps ?> Pending</a></li>
      </ul>
    </div>
    <div style="padding:16px 20px">
      <a href="post-job.php" class="btn btn-primary btn-sm btn-block">
        <i class="fa-solid fa-plus"></i> Post New Job
      </a>
    </div>
  </aside>

  <main class="dashboard-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" data-autodismiss>
      <i class="fa-solid fa-circle-check"></i> <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <div class="page-header d-flex justify-between align-center" style="flex-wrap:wrap;gap:12px">
      <div>
        <div class="page-title">Employer Dashboard</div>
        <div class="page-subtitle"><?= e($profile['company_name'] ?? $_SESSION['full_name']) ?></div>
      </div>
      <a href="post-job.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Post New Job
      </a>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-briefcase"></i></div>
        <div><div class="stat-value"><?= $totalJobs ?></div><div class="stat-label">Total Jobs Posted</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div><div class="stat-value"><?= $activeJobs ?></div><div class="stat-label">Active Listings</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div><div class="stat-value"><?= $totalApps ?></div><div class="stat-label">Total Applicants</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
        <div><div class="stat-value"><?= $pendingApps ?></div><div class="stat-label">Awaiting Review</div></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
      <!-- RECENT APPLICATIONS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fa-solid fa-users" style="color:var(--accent)"></i> Recent Applicants</div>
          <a href="applications.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <?php if (empty($recentApps)): ?>
        <div class="empty-state" style="padding:40px">
          <div class="empty-state-icon"><i class="fa-solid fa-user-slash"></i></div>
          <h3>No applicants yet</h3>
          <p>Post jobs to start receiving applications.</p>
        </div>
        <?php else: ?>
        <table class="table">
          <thead><tr><th>Applicant</th><th>Position</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($recentApps as $app): ?>
            <tr>
              <td>
                <div style="font-weight:600;color:var(--gray-800)"><?= e($app['student_name']) ?></div>
                <div style="font-size:0.78rem;color:var(--gray-400)"><?= e($app['university'] ?? 'Student') ?></div>
              </td>
              <td><?= e($app['job_title']) ?></td>
              <td><span class="job-badge badge-<?= $app['status'] ?>"><?= ucfirst($app['status']) ?></span></td>
              <td>
                <a href="view-application.php?id=<?= $app['id'] ?>" class="btn btn-ghost btn-sm">Review</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

      <!-- MY JOBS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title"><i class="fa-solid fa-briefcase" style="color:var(--accent)"></i> My Job Listings</div>
          <a href="my-jobs.php" class="btn btn-ghost btn-sm">Manage All</a>
        </div>
        <?php if (empty($myJobs)): ?>
        <div class="empty-state" style="padding:40px">
          <div class="empty-state-icon"><i class="fa-solid fa-briefcase"></i></div>
          <h3>No jobs posted</h3>
          <a href="post-job.php" class="btn btn-primary btn-sm mt-3">Post Your First Job</a>
        </div>
        <?php else: ?>
        <div style="padding:8px">
          <?php foreach ($myJobs as $j):
            $exp = isExpired($j['deadline']);
          ?>
          <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:var(--radius);margin-bottom:4px;border:1px solid var(--gray-100)">
            <div style="flex:1">
              <div style="font-weight:600;font-size:0.88rem;color:var(--gray-800)"><?= e($j['title']) ?></div>
              <div style="font-size:0.75rem;color:var(--gray-400)">
                <?= $j['app_count'] ?> applicant<?= $j['app_count']!==1?'s':'' ?> ·
                <?= $exp ? '<span style="color:var(--danger)">Expired</span>' : 'Active' ?>
              </div>
            </div>
            <span class="job-badge badge-<?= e($j['type']) ?>"><?= e($j['type']) ?></span>
            <a href="edit-job.php?id=<?= $j['id'] ?>" class="btn btn-ghost btn-sm"><i class="fa-solid fa-pen"></i></a>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($totalJobs == 0): ?>
    <div style="margin-top:24px;background:linear-gradient(135deg,var(--primary),#0f3460);border-radius:var(--radius-xl);padding:36px;color:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px">
      <div>
        <div style="font-family:var(--font-display);font-size:1.3rem;font-weight:800;margin-bottom:6px">Ready to hire student talent?</div>
        <p style="color:rgba(255,255,255,0.7);font-size:0.9rem">Post your first job and start receiving applications from university students.</p>
      </div>
      <a href="post-job.php" class="btn btn-lg" style="background:white;color:var(--primary);font-weight:700">
        <i class="fa-solid fa-plus"></i> Post First Job
      </a>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
