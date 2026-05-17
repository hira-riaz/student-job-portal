<?php
require_once '../php/config.php';
requireRole('employer');
$userId = $_SESSION['user_id'];

// Toggle active/inactive
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $jid = (int)$_GET['id'];
    $stmt = $pdo->prepare("UPDATE jobs SET is_active = NOT is_active WHERE id=? AND employer_id=?");
    $stmt->execute([$jid, $userId]);
    setFlash('success', 'Job listing updated.');
    header("Location: my-jobs.php"); exit;
}

// Delete job
if (isset($_GET['delete'])) {
    $jid = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM jobs WHERE id=? AND employer_id=?");
    $stmt->execute([$jid, $userId]);
    setFlash('success', 'Job deleted successfully.');
    header("Location: my-jobs.php"); exit;
}

$stmt = $pdo->prepare("
    SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id=j.id) AS app_count,
                (SELECT COUNT(*) FROM applications WHERE job_id=j.id AND status='pending') AS pending_count
    FROM jobs j WHERE j.employer_id=? ORDER BY j.created_at DESC
");
$stmt->execute([$userId]);
$jobs = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Jobs — TalentBridge</title>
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
        <li><a href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a></li>
        <li><a href="post-job.php"><i class="fa-solid fa-plus-circle"></i> Post a Job</a></li>
        <li class="active"><a href="my-jobs.php"><i class="fa-solid fa-briefcase"></i> My Jobs</a></li>
        <li><a href="applications.php"><i class="fa-solid fa-users"></i> Applications</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-building"></i> Company Profile</a></li>
      </ul>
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
        <div class="page-title">My Job Listings</div>
        <div class="page-subtitle"><?= count($jobs) ?> total listing<?= count($jobs)!==1?'s':'' ?></div>
      </div>
      <a href="post-job.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Post New Job
      </a>
    </div>

    <?php if (empty($jobs)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fa-solid fa-briefcase"></i></div>
      <h3>No jobs posted yet</h3>
      <p>Create your first listing to start receiving applications from students.</p>
      <a href="post-job.php" class="btn btn-primary mt-4">Post Your First Job</a>
    </div>
    <?php else: ?>
    <div class="card">
      <table class="table">
        <thead>
          <tr>
            <th>Job Title</th>
            <th>Type</th>
            <th>Location</th>
            <th>Deadline</th>
            <th>Applicants</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($jobs as $job):
            $expired = isExpired($job['deadline']);
            $daysLeft = ceil((strtotime($job['deadline']) - time()) / 86400);
          ?>
          <tr>
            <td>
              <div style="font-weight:600;color:var(--gray-800)"><?= e($job['title']) ?></div>
              <div style="font-size:0.75rem;color:var(--gray-400)">Posted <?= timeAgo($job['created_at']) ?></div>
            </td>
            <td><span class="job-badge badge-<?= e($job['type']) ?>"><?= e($job['type']) ?></span></td>
            <td><?= e($job['location'] ?? '—') ?></td>
            <td>
              <div style="color:<?= $expired ? 'var(--danger)' : ($daysLeft<=3 ? 'var(--warning)' : 'var(--gray-600)') ?>;font-weight:500">
                <?= date('M j, Y', strtotime($job['deadline'])) ?>
              </div>
              <div style="font-size:0.75rem;color:var(--gray-400)">
                <?= $expired ? 'Expired' : "$daysLeft days left" ?>
              </div>
            </td>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <span style="font-weight:700;font-size:1rem;color:var(--primary)"><?= $job['app_count'] ?></span>
                <?php if ($job['pending_count'] > 0): ?>
                <span style="background:var(--warning-light);color:#92400e;padding:2px 8px;border-radius:100px;font-size:0.72rem;font-weight:600">
                  <?= $job['pending_count'] ?> new
                </span>
                <?php endif; ?>
              </div>
            </td>
            <td>
              <?php if ($expired): ?>
                <span class="job-badge" style="background:var(--gray-100);color:var(--gray-400)">Expired</span>
              <?php elseif ($job['is_active']): ?>
                <span class="job-badge" style="background:var(--success-light);color:#065f46">Active</span>
              <?php else: ?>
                <span class="job-badge" style="background:var(--gray-100);color:var(--gray-500)">Hidden</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                <a href="applications.php?job_id=<?= $job['id'] ?>" class="btn btn-ghost btn-sm" title="View Applications">
                  <i class="fa-solid fa-users"></i>
                </a>
                <a href="post-job.php?edit=<?= $job['id'] ?>" class="btn btn-ghost btn-sm" title="Edit">
                  <i class="fa-solid fa-pen"></i>
                </a>
                <?php if (!$expired): ?>
                <a href="my-jobs.php?toggle=1&id=<?= $job['id'] ?>" class="btn btn-ghost btn-sm" title="<?= $job['is_active']?'Hide':'Show' ?>">
                  <i class="fa-solid fa-eye<?= $job['is_active'] ? '-slash' : '' ?>"></i>
                </a>
                <?php endif; ?>
                <a href="my-jobs.php?delete=<?= $job['id'] ?>" class="btn btn-ghost btn-sm" style="color:var(--danger)"
                   data-confirm="Delete this job and all its applications? This cannot be undone."
                   title="Delete">
                  <i class="fa-solid fa-trash"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
