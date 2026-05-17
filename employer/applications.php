<?php
require_once '../php/config.php';
requireRole('employer');
$userId = $_SESSION['user_id'];

// Update status action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'], $_POST['status'])) {
    $appId  = (int)$_POST['app_id'];
    $status = $_POST['status'];
    if (in_array($status, ['pending','accepted','rejected'])) {
        // Verify the application belongs to this employer's job
        $stmt = $pdo->prepare("
            UPDATE applications a
            JOIN jobs j ON a.job_id = j.id
            SET a.status = ?
            WHERE a.id = ? AND j.employer_id = ?
        ");
        $stmt->execute([$status, $appId, $userId]);
        setFlash('success', 'Application status updated.');
    }
    header("Location: applications.php" . ($_GET['job_id'] ? "?job_id=".(int)$_GET['job_id'] : ''));
    exit;
}

// Filter by job
$filterJobId = (int)($_GET['job_id'] ?? 0);
$filterStatus = $_GET['status'] ?? '';

$where  = ["j.employer_id = ?"];
$params = [$userId];

if ($filterJobId) { $where[] = "a.job_id = ?"; $params[] = $filterJobId; }
if ($filterStatus && in_array($filterStatus, ['pending','accepted','rejected'])) {
    $where[] = "a.status = ?"; $params[] = $filterStatus;
}

$stmt = $pdo->prepare("
    SELECT a.*, u.full_name AS student_name, u.email AS student_email,
           sp.university, sp.degree, sp.skills,
           j.title AS job_title, j.type AS job_type, j.id AS job_id
    FROM applications a
    JOIN users u ON a.student_id = u.id
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    JOIN jobs j ON a.job_id = j.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Employer's jobs for filter dropdown
$jobsStmt = $pdo->prepare("SELECT id, title FROM jobs WHERE employer_id=? ORDER BY created_at DESC");
$jobsStmt->execute([$userId]);
$myJobs = $jobsStmt->fetchAll();

$flash = getFlash();

// Counts
$countStmt = $pdo->prepare("SELECT a.status, COUNT(*) AS cnt FROM applications a JOIN jobs j ON a.job_id=j.id WHERE j.employer_id=? GROUP BY a.status");
$countStmt->execute([$userId]);
$statusCounts = ['pending'=>0,'accepted'=>0,'rejected'=>0];
foreach ($countStmt->fetchAll() as $r) $statusCounts[$r['status']] = $r['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Applications — TalentBridge</title>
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
        <li><a href="my-jobs.php"><i class="fa-solid fa-briefcase"></i> My Jobs</a></li>
        <li class="active"><a href="applications.php"><i class="fa-solid fa-users"></i> Applications</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-building"></i> Company Profile</a></li>
      </ul>
    </div>
    <!-- Filters -->
    <div class="sidebar-section" style="padding:0 16px">
      <div class="sidebar-section-label" style="padding:0 4px">Filters</div>
      <form method="GET" style="margin-top:8px">
        <div class="form-group">
          <select name="job_id" class="form-control" onchange="this.form.submit()">
            <option value="">All Jobs</option>
            <?php foreach ($myJobs as $j): ?>
            <option value="<?= $j['id'] ?>" <?= $filterJobId==$j['id']?'selected':'' ?>><?= e(substr($j['title'],0,28)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="pending"  <?= $filterStatus==='pending'?'selected':'' ?>>Pending</option>
            <option value="accepted" <?= $filterStatus==='accepted'?'selected':'' ?>>Accepted</option>
            <option value="rejected" <?= $filterStatus==='rejected'?'selected':'' ?>>Rejected</option>
          </select>
        </div>
        <?php if ($filterJobId || $filterStatus): ?>
        <a href="applications.php" class="btn btn-ghost btn-sm btn-block">Clear Filters</a>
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

    <div class="page-header">
      <div class="page-title">Applications Received</div>
      <div class="page-subtitle"><?= count($applications) ?> application<?= count($applications)!==1?'s':'' ?> · <?= $statusCounts['pending'] ?> pending review</div>
    </div>

    <!-- Summary -->
    <div class="stats-grid" style="margin-bottom:28px">
      <div class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div><div class="stat-value"><?= array_sum($statusCounts) ?></div><div class="stat-label">Total</div></div></div>
      <div class="stat-card"><div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
        <div><div class="stat-value"><?= $statusCounts['pending'] ?></div><div class="stat-label">Pending</div></div></div>
      <div class="stat-card"><div class="stat-icon green"><i class="fa-solid fa-check"></i></div>
        <div><div class="stat-value"><?= $statusCounts['accepted'] ?></div><div class="stat-label">Accepted</div></div></div>
      <div class="stat-card"><div class="stat-icon" style="background:var(--danger-light);color:var(--danger)"><i class="fa-solid fa-times"></i></div>
        <div><div class="stat-value"><?= $statusCounts['rejected'] ?></div><div class="stat-label">Rejected</div></div></div>
    </div>

    <?php if (empty($applications)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fa-solid fa-inbox"></i></div>
      <h3>No applications yet</h3>
      <p>Applications from students will appear here.</p>
      <a href="post-job.php" class="btn btn-primary mt-4">Post a Job</a>
    </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px">
      <?php foreach ($applications as $app): ?>
      <div class="card" style="overflow:visible">
        <div class="card-body" style="padding:20px 24px">
          <div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap">
            <!-- Avatar -->
            <div style="width:44px;height:44px;background:linear-gradient(135deg,var(--accent),#7c3aed);border-radius:12px;display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:700;font-size:1rem;color:white;flex-shrink:0">
              <?= strtoupper(substr($app['student_name'],0,2)) ?>
            </div>
            <!-- Info -->
            <div style="flex:1;min-width:200px">
              <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:4px">
                <span style="font-family:var(--font-display);font-weight:700;font-size:1rem;color:var(--primary)"><?= e($app['student_name']) ?></span>
                <span class="job-badge badge-<?= $app['status'] ?>"><?= ucfirst($app['status']) ?></span>
              </div>
              <div style="font-size:0.82rem;color:var(--gray-500)">
                <?= e($app['student_email']) ?>
                <?php if ($app['university']): ?> · <?= e($app['university']) ?><?php endif; ?>
                <?php if ($app['degree']): ?> · <?= e($app['degree']) ?><?php endif; ?>
              </div>
              <div style="font-size:0.8rem;color:var(--gray-400);margin-top:4px">
                Applied for: <strong style="color:var(--gray-700)"><?= e($app['job_title']) ?></strong> ·
                <?= timeAgo($app['applied_at']) ?>
              </div>
              <?php if ($app['skills']): ?>
              <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap">
                <?php foreach (explode(',', $app['skills']) as $skill): ?>
                <span class="job-tag"><?= e(trim($skill)) ?></span>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </div>
            <!-- Actions -->
            <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end;flex-shrink:0">
              <form method="POST" style="display:flex;gap:6px">
                <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                <?php if ($app['status'] !== 'accepted'): ?>
                <button type="submit" name="status" value="accepted" class="btn btn-success btn-sm">
                  <i class="fa-solid fa-check"></i> Accept
                </button>
                <?php endif; ?>
                <?php if ($app['status'] !== 'rejected'): ?>
                <button type="submit" name="status" value="rejected" class="btn btn-danger btn-sm">
                  <i class="fa-solid fa-times"></i> Reject
                </button>
                <?php endif; ?>
                <?php if ($app['status'] !== 'pending'): ?>
                <button type="submit" name="status" value="pending" class="btn btn-secondary btn-sm">
                  <i class="fa-solid fa-rotate-left"></i> Reset
                </button>
                <?php endif; ?>
              </form>
              <button onclick="toggleNote(<?= $app['id'] ?>)" class="btn btn-ghost btn-sm" style="font-size:0.8rem">
                <i class="fa-solid fa-message"></i> Cover Note
              </button>
            </div>
          </div>
          <!-- Cover note (collapsible) -->
          <div id="note-<?= $app['id'] ?>" style="display:none;margin-top:16px;padding:16px;background:var(--gray-50);border-radius:var(--radius);border-left:3px solid var(--accent)">
            <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:var(--gray-400);margin-bottom:8px">Cover Note</div>
            <p style="font-size:0.88rem;line-height:1.7;white-space:pre-line"><?= e($app['cover_note']) ?></p>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="../js/main.js"></script>
<script>
function toggleNote(id) {
  const el = document.getElementById('note-' + id);
  el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
</body>
</html>
