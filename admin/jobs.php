<?php
require_once '../php/config.php';
requireRole('admin');

// Flag / Unflag
if (isset($_GET['flag'])) {
    $jid = (int)$_GET['flag'];
    $pdo->prepare("UPDATE jobs SET is_flagged = NOT is_flagged WHERE id=?")->execute([$jid]);
    setFlash('success', 'Job flag status toggled.');
    header("Location: jobs.php"); exit;
}

// Delete job
if (isset($_GET['delete'])) {
    $jid = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM jobs WHERE id=?")->execute([$jid]);
    setFlash('success', 'Job deleted successfully.');
    header("Location: jobs.php"); exit;
}

// Unflag
if (isset($_GET['unflag'])) {
    $jid = (int)$_GET['unflag'];
    $pdo->prepare("UPDATE jobs SET is_flagged=0 WHERE id=?")->execute([$jid]);
    setFlash('success', 'Job approved and unflagged.');
    header("Location: jobs.php"); exit;
}

// Toggle active
if (isset($_GET['toggle'])) {
    $jid = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE jobs SET is_active = NOT is_active WHERE id=?")->execute([$jid]);
    setFlash('success', 'Job status updated.');
    header("Location: jobs.php"); exit;
}

$filterStatus = $_GET['filter'] ?? '';
$filterType   = $_GET['type'] ?? '';
$search       = trim($_GET['q'] ?? '');

$where  = ["1=1"];
$params = [];

if ($filterStatus === 'flagged')  { $where[] = "j.is_flagged=1"; }
if ($filterStatus === 'expired')  { $where[] = "j.deadline < CURDATE()"; }
if ($filterStatus === 'active')   { $where[] = "j.is_active=1 AND j.deadline>=CURDATE()"; }
if ($filterType && in_array($filterType,['internship','part-time','full-time','remote'])) {
    $where[] = "j.type=?"; $params[] = $filterType;
}
if ($search) {
    $where[] = "(j.title LIKE ? OR ep.company_name LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}

$stmt = $pdo->prepare("
    SELECT j.*, COALESCE(ep.company_name, u.full_name) AS company_name,
           (SELECT COUNT(*) FROM applications WHERE job_id=j.id) AS app_count
    FROM jobs j JOIN users u ON j.employer_id=u.id
    LEFT JOIN employer_profiles ep ON u.id=ep.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY j.is_flagged DESC, j.created_at DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Jobs — TalentBridge</title>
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
        <li><a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i> Overview</a></li>
        <li><a href="users.php"><i class="fa-solid fa-users"></i> Manage Users</a></li>
        <li class="active"><a href="jobs.php"><i class="fa-solid fa-briefcase"></i> Manage Jobs</a></li>
      </ul>
    </div>
    <div class="sidebar-section" style="padding:0 16px">
      <div class="sidebar-section-label" style="padding:0 4px">Filters</div>
      <form method="GET" style="margin-top:8px">
        <div class="form-group">
          <input type="text" name="q" class="form-control" placeholder="Search title or company…" value="<?= e($search) ?>">
        </div>
        <div class="form-group">
          <select name="filter" class="form-control" onchange="this.form.submit()">
            <option value="">All Jobs</option>
            <option value="active"  <?= $filterStatus==='active'?'selected':'' ?>>Active Only</option>
            <option value="flagged" <?= $filterStatus==='flagged'?'selected':'' ?>>Flagged Only</option>
            <option value="expired" <?= $filterStatus==='expired'?'selected':'' ?>>Expired Only</option>
          </select>
        </div>
        <div class="form-group">
          <select name="type" class="form-control" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach (['internship','part-time','full-time','remote'] as $t): ?>
            <option value="<?= $t ?>" <?= $filterType===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm btn-block">Search</button>
        <?php if ($filterStatus || $filterType || $search): ?>
        <a href="jobs.php" class="btn btn-ghost btn-sm btn-block mt-2">Clear</a>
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
      <div class="page-title">Manage Job Listings</div>
      <div class="page-subtitle"><?= count($jobs) ?> listing<?= count($jobs)!==1?'s':'' ?> found</div>
    </div>

    <?php if (empty($jobs)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fa-solid fa-briefcase"></i></div>
      <h3>No jobs found</h3>
      <p>Try adjusting your search or filters.</p>
    </div>
    <?php else: ?>
    <div class="card">
      <table class="table">
        <thead>
          <tr>
            <th>Job Title</th>
            <th>Company</th>
            <th>Type</th>
            <th>Apps</th>
            <th>Deadline</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($jobs as $j):
            $expired = isExpired($j['deadline']);
          ?>
          <tr style="<?= $j['is_flagged'] ? 'background:#fff5f5' : '' ?>">
            <td>
              <div style="font-weight:600;color:var(--gray-800)">
                <?= $j['is_flagged'] ? '<i class="fa-solid fa-flag" style="color:var(--danger);margin-right:6px"></i>' : '' ?>
                <?= e($j['title']) ?>
              </div>
              <div style="font-size:0.75rem;color:var(--gray-400)">ID #<?= $j['id'] ?> · <?= timeAgo($j['created_at']) ?></div>
            </td>
            <td><?= e($j['company_name']) ?></td>
            <td><span class="job-badge badge-<?= e($j['type']) ?>"><?= e($j['type']) ?></span></td>
            <td style="font-weight:600"><?= $j['app_count'] ?></td>
            <td style="color:<?= $expired?'var(--danger)':'var(--gray-600)' ?>">
              <?= date('M j, Y', strtotime($j['deadline'])) ?>
              <?php if ($expired): ?><div style="font-size:0.72rem;color:var(--danger)">Expired</div><?php endif; ?>
            </td>
            <td>
              <?php if ($j['is_flagged']): ?>
                <span class="job-badge badge-rejected">Flagged</span>
              <?php elseif ($expired): ?>
                <span class="job-badge" style="background:var(--gray-100);color:var(--gray-400)">Expired</span>
              <?php elseif ($j['is_active']): ?>
                <span class="job-badge badge-accepted">Active</span>
              <?php else: ?>
                <span class="job-badge badge-pending">Hidden</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                <?php if ($j['is_flagged']): ?>
                <a href="jobs.php?unflag=<?= $j['id'] ?>" class="btn btn-success btn-sm">
                  <i class="fa-solid fa-check"></i> Approve
                </a>
                <?php else: ?>
                <a href="jobs.php?flag=<?= $j['id'] ?>" class="btn btn-secondary btn-sm" title="Flag as spam">
                  <i class="fa-solid fa-flag"></i>
                </a>
                <?php endif; ?>
                <a href="jobs.php?toggle=<?= $j['id'] ?>" class="btn btn-ghost btn-sm" title="Toggle active">
                  <i class="fa-solid fa-eye<?= $j['is_active'] ? '-slash' : '' ?>"></i>
                </a>
                <a href="jobs.php?delete=<?= $j['id'] ?>"
                   class="btn btn-danger btn-sm"
                   data-confirm="Permanently delete '<?= e($j['title']) ?>' and all its applications?">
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
