<?php
require_once '../php/config.php';
requireRole('student');
$userId = $_SESSION['user_id'];

$filterStatus = $_GET['status'] ?? '';
$where  = ["a.student_id = ?"];
$params = [$userId];

if ($filterStatus && in_array($filterStatus, ['pending','accepted','rejected'])) {
    $where[]  = "a.status = ?";
    $params[] = $filterStatus;
}

$stmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.type AS job_type, j.location, j.deadline, j.id AS job_id,
           COALESCE(ep.company_name, u.full_name) AS company_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN users u ON j.employer_id = u.id
    LEFT JOIN employer_profiles ep ON u.id = ep.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Counts for tab badges
$counts = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM applications WHERE student_id=? GROUP BY status");
$counts->execute([$userId]);
$statusCounts = ['pending'=>0,'accepted'=>0,'rejected'=>0];
foreach ($counts->fetchAll() as $row) $statusCounts[$row['status']] = $row['cnt'];

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Applications — TalentBridge</title>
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
        <li><a href="browse.php"><i class="fa-solid fa-magnifying-glass"></i> Browse Jobs</a></li>
        <li class="active"><a href="applications.php"><i class="fa-solid fa-file-lines"></i> My Applications</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-user"></i> My Profile</a></li>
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
      <div class="page-title">My Applications</div>
      <div class="page-subtitle">Track the status of all your job applications.</div>
    </div>

    <!-- Status Filter Tabs -->
    <div style="display:flex;gap:8px;margin-bottom:28px;flex-wrap:wrap">
      <?php
      $tabs = [
        '' => ['All', $statusCounts['pending']+$statusCounts['accepted']+$statusCounts['rejected'], 'var(--gray-600)'],
        'pending'  => ['Pending',  $statusCounts['pending'],  '#92400e'],
        'accepted' => ['Accepted', $statusCounts['accepted'], '#065f46'],
        'rejected' => ['Rejected', $statusCounts['rejected'], '#991b1b'],
      ];
      foreach ($tabs as $val => [$label, $count, $textColor]):
        $isActive = $filterStatus === $val;
      ?>
      <a href="?status=<?= $val ?>"
         style="display:inline-flex;align-items:center;gap:8px;padding:8px 18px;border-radius:100px;font-size:0.85rem;font-weight:600;text-decoration:none;transition:var(--transition);
                background:<?= $isActive ? 'var(--accent)' : 'var(--white)' ?>;
                color:<?= $isActive ? 'white' : 'var(--gray-600)' ?>;
                border:1.5px solid <?= $isActive ? 'var(--accent)' : 'var(--gray-200)' ?>">
        <?= $label ?>
        <span style="background:<?= $isActive ? 'rgba(255,255,255,0.25)' : 'var(--gray-100)' ?>;color:<?= $isActive ? 'white' : $textColor ?>;padding:1px 7px;border-radius:100px;font-size:0.72rem"><?= $count ?></span>
      </a>
      <?php endforeach; ?>
    </div>

    <?php if (empty($applications)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fa-solid fa-file-circle-xmark"></i></div>
      <h3><?= $filterStatus ? "No $filterStatus applications" : "No applications yet" ?></h3>
      <p>Start applying to jobs to see them here.</p>
      <a href="browse.php" class="btn btn-primary mt-4">Browse Jobs</a>
    </div>
    <?php else: ?>
    <div class="card">
      <table class="table">
        <thead>
          <tr>
            <th>Position</th>
            <th>Company</th>
            <th>Type</th>
            <th>Applied</th>
            <th>Deadline</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($applications as $app):
            $expired = isExpired($app['deadline']);
          ?>
          <tr>
            <td>
              <div style="font-weight:600;color:var(--gray-800)"><?= e($app['job_title']) ?></div>
              <?php if ($app['location']): ?><div style="font-size:0.78rem;color:var(--gray-400)"><i class="fa-solid fa-location-dot"></i> <?= e($app['location']) ?></div><?php endif; ?>
            </td>
            <td style="font-weight:500"><?= e($app['company_name']) ?></td>
            <td><span class="job-badge badge-<?= e($app['job_type']) ?>"><?= e($app['job_type']) ?></span></td>
            <td><?= timeAgo($app['applied_at']) ?></td>
            <td style="color:<?= $expired ? 'var(--danger)' : 'var(--gray-600)' ?>">
              <?= date('M j, Y', strtotime($app['deadline'])) ?>
              <?php if ($expired): ?><div style="font-size:0.72rem;color:var(--danger)">Expired</div><?php endif; ?>
            </td>
            <td>
              <span class="job-badge badge-<?= $app['status'] ?>"><?= ucfirst($app['status']) ?></span>
            </td>
            <td>
              <a href="job-detail.php?id=<?= $app['job_id'] ?>" class="btn btn-ghost btn-sm">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Summary cards -->
    <div class="stats-grid" style="margin-top:24px">
      <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-paper-plane"></i></div>
        <div><div class="stat-value"><?= array_sum($statusCounts) ?></div><div class="stat-label">Total Applied</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
        <div><div class="stat-value"><?= $statusCounts['pending'] ?></div><div class="stat-label">Awaiting Response</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-thumbs-up"></i></div>
        <div><div class="stat-value"><?= $statusCounts['accepted'] ?></div><div class="stat-label">Accepted</div></div>
      </div>
      <div class="stat-card" style="--stat-bg:var(--danger-light)">
        <div class="stat-icon" style="background:var(--danger-light);color:var(--danger)"><i class="fa-solid fa-thumbs-down"></i></div>
        <div><div class="stat-value"><?= $statusCounts['rejected'] ?></div><div class="stat-label">Not Selected</div></div>
      </div>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
