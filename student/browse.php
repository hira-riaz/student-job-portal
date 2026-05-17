<?php
require_once '../php/config.php';
requireRole('student');
$userId = $_SESSION['user_id'];

// Filters
$search   = trim($_GET['q'] ?? '');
$type     = $_GET['type'] ?? '';
$location = trim($_GET['location'] ?? '');

$where  = ["j.is_active=1", "j.deadline>=CURDATE()", "j.is_flagged=0"];
$params = [];

if ($search) {
    $where[]  = "(j.title LIKE ? OR j.description LIKE ? OR ep.company_name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($type && in_array($type, ['internship','part-time','full-time','remote'])) {
    $where[]  = "j.type = ?"; $params[] = $type;
}
if ($location) {
    $where[]  = "j.location LIKE ?"; $params[] = "%$location%";
}

$sql = "SELECT j.*, u.full_name AS employer_name, COALESCE(ep.company_name, u.full_name) AS company_name
        FROM jobs j
        JOIN users u ON j.employer_id = u.id
        LEFT JOIN employer_profiles ep ON u.id = ep.user_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY j.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// Jobs user already applied to
$appliedStmt = $pdo->prepare("SELECT job_id FROM applications WHERE student_id=?");
$appliedStmt->execute([$userId]);
$appliedJobIds = $appliedStmt->fetchAll(PDO::FETCH_COLUMN);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Browse Jobs — TalentBridge</title>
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
        <li class="active"><a href="browse.php"><i class="fa-solid fa-magnifying-glass"></i> Browse Jobs</a></li>
        <li><a href="applications.php"><i class="fa-solid fa-file-lines"></i> My Applications</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-user"></i> My Profile</a></li>
      </ul>
    </div>
    <!-- Sidebar Filters -->
    <div class="sidebar-section" style="padding:0 16px">
      <div class="sidebar-section-label" style="padding:0 4px">Filter Jobs</div>
      <form method="GET" style="margin-top:8px">
        <div class="form-group">
          <input type="text" name="q" class="form-control" placeholder="Search keyword…" value="<?= e($search) ?>">
        </div>
        <div class="form-group">
          <select name="type" class="form-control">
            <option value="">All Types</option>
            <option value="internship"  <?= $type==='internship'?'selected':'' ?>>Internship</option>
            <option value="part-time"   <?= $type==='part-time'?'selected':'' ?>>Part-time</option>
            <option value="full-time"   <?= $type==='full-time'?'selected':'' ?>>Full-time</option>
            <option value="remote"      <?= $type==='remote'?'selected':'' ?>>Remote</option>
          </select>
        </div>
        <div class="form-group">
          <input type="text" name="location" class="form-control" placeholder="Location…" value="<?= e($location) ?>">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-sm">Apply Filters</button>
        <?php if ($search || $type || $location): ?>
        <a href="browse.php" class="btn btn-ghost btn-block btn-sm mt-2">Clear Filters</a>
        <?php endif; ?>
      </form>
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
        <div class="page-title">Browse Jobs</div>
        <div class="page-subtitle"><?= count($jobs) ?> listing<?= count($jobs)!==1?'s':'' ?> found<?= $search?" for \"".e($search)."\"":'' ?></div>
      </div>
    </div>

    <?php if (empty($jobs)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
      <h3>No jobs found</h3>
      <p>Try adjusting your filters or search terms.</p>
      <a href="browse.php" class="btn btn-primary mt-4">Clear Filters</a>
    </div>
    <?php else: ?>
    <div class="jobs-grid">
      <?php foreach ($jobs as $job):
        $alreadyApplied = in_array($job['id'], $appliedJobIds);
        $initial = strtoupper(substr($job['company_name'],0,2));
        $daysLeft = ceil((strtotime($job['deadline']) - time()) / 86400);
      ?>
      <div class="job-card" style="cursor:default">
        <div class="job-card-header">
          <div class="job-card-logo"><?= $initial ?></div>
          <div class="job-card-meta">
            <div class="job-company-name"><?= e($job['company_name']) ?></div>
            <div class="job-title"><?= e($job['title']) ?></div>
          </div>
          <span class="job-badge badge-<?= e($job['type']) ?>"><?= e($job['type']) ?></span>
        </div>
        <div class="job-card-body">
          <p class="job-description"><?= e($job['description']) ?></p>
          <div class="job-card-tags">
            <?php if ($job['location']): ?><span class="job-tag"><i class="fa-solid fa-location-dot"></i> <?= e($job['location']) ?></span><?php endif; ?>
            <?php if ($job['salary_range']): ?><span class="job-tag"><i class="fa-solid fa-money-bill"></i> <?= e($job['salary_range']) ?></span><?php endif; ?>
            <span class="job-tag" style="color:<?= $daysLeft <= 3 ? 'var(--danger)' : '' ?>">
              <i class="fa-regular fa-calendar"></i> <?= $daysLeft <= 0 ? 'Today' : $daysLeft.' days left' ?>
            </span>
          </div>
        </div>
        <div class="job-card-footer">
          <div class="job-card-info">
            <i class="fa-regular fa-clock"></i> <?= timeAgo($job['created_at']) ?>
          </div>
          <?php if ($alreadyApplied): ?>
          <span class="job-badge badge-accepted"><i class="fa-solid fa-check"></i> Applied</span>
          <?php else: ?>
          <a href="job-detail.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm">
            Apply Now <i class="fa-solid fa-arrow-right"></i>
          </a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
