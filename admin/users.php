<?php
require_once '../php/config.php';
requireRole('admin');

// Ban / Unban
if (isset($_GET['ban'])) {
    $uid = (int)$_GET['ban'];
    $pdo->prepare("UPDATE users SET is_banned = NOT is_banned WHERE id=? AND role != 'admin'")->execute([$uid]);
    $user = $pdo->prepare("SELECT is_banned, full_name FROM users WHERE id=?");
    $user->execute([$uid]); $u = $user->fetch();
    setFlash('success', ($u['is_banned'] ? 'Banned' : 'Unbanned') . ': ' . $u['full_name']);
    header("Location: users.php"); exit;
}

// Delete user
if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM users WHERE id=? AND role!='admin'")->execute([$uid]);
    setFlash('success', 'User deleted.');
    header("Location: users.php"); exit;
}

$filterRole   = $_GET['role'] ?? '';
$filterStatus = $_GET['filter'] ?? '';
$search       = trim($_GET['q'] ?? '');

$where  = ["u.role != 'admin'"];
$params = [];

if ($filterRole && in_array($filterRole, ['student','employer'])) {
    $where[] = "u.role = ?"; $params[] = $filterRole;
}
if ($filterStatus === 'banned') {
    $where[] = "u.is_banned = 1";
}
if ($search) {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}

$stmt = $pdo->prepare("
    SELECT u.*,
           COALESCE(ep.company_name, sp.university, '') AS extra_info
    FROM users u
    LEFT JOIN student_profiles sp ON u.id=sp.user_id
    LEFT JOIN employer_profiles ep ON u.id=ep.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Users — TalentBridge</title>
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
        <li class="active"><a href="users.php"><i class="fa-solid fa-users"></i> Manage Users</a></li>
        <li><a href="jobs.php"><i class="fa-solid fa-briefcase"></i> Manage Jobs</a></li>
      </ul>
    </div>
    <!-- Filters -->
    <div class="sidebar-section" style="padding:0 16px">
      <div class="sidebar-section-label" style="padding:0 4px">Filters</div>
      <form method="GET" style="margin-top:8px">
        <div class="form-group">
          <input type="text" name="q" class="form-control" placeholder="Search name or email…" value="<?= e($search) ?>">
        </div>
        <div class="form-group">
          <select name="role" class="form-control" onchange="this.form.submit()">
            <option value="">All Roles</option>
            <option value="student"  <?= $filterRole==='student'?'selected':'' ?>>Students</option>
            <option value="employer" <?= $filterRole==='employer'?'selected':'' ?>>Employers</option>
          </select>
        </div>
        <div class="form-group">
          <select name="filter" class="form-control" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="banned" <?= $filterStatus==='banned'?'selected':'' ?>>Banned Only</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm btn-block">Search</button>
        <?php if ($filterRole || $filterStatus || $search): ?>
        <a href="users.php" class="btn btn-ghost btn-sm btn-block mt-2">Clear</a>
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
      <div class="page-title">Manage Users</div>
      <div class="page-subtitle"><?= count($users) ?> user<?= count($users)!==1?'s':'' ?> found</div>
    </div>

    <?php if (empty($users)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fa-solid fa-users"></i></div>
      <h3>No users found</h3>
      <p>Try adjusting your filters.</p>
    </div>
    <?php else: ?>
    <div class="card">
      <table class="table">
        <thead>
          <tr>
            <th>User</th>
            <th>Role</th>
            <th>Info</th>
            <th>Joined</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr style="<?= $u['is_banned'] ? 'opacity:0.6' : '' ?>">
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div style="width:36px;height:36px;background:linear-gradient(135deg,<?= $u['role']==='student' ? '#4f46e5,#7c3aed' : '#10b981,#059669' ?>);border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:white;flex-shrink:0">
                  <?= strtoupper(substr($u['full_name'],0,2)) ?>
                </div>
                <div>
                  <div style="font-weight:600;color:var(--gray-800)"><?= e($u['full_name']) ?></div>
                  <div style="font-size:0.75rem;color:var(--gray-400)"><?= e($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <span class="job-badge" style="background:<?= $u['role']==='student'?'#dbeafe':'#d1fae5' ?>;color:<?= $u['role']==='student'?'#1d4ed8':'#065f46' ?>">
                <?= ucfirst($u['role']) ?>
              </span>
            </td>
            <td style="font-size:0.85rem;color:var(--gray-500)"><?= e($u['extra_info']) ?: '—' ?></td>
            <td><?= timeAgo($u['created_at']) ?></td>
            <td>
              <?php if ($u['is_banned']): ?>
              <span class="job-badge badge-rejected">Banned</span>
              <?php else: ?>
              <span class="job-badge badge-accepted">Active</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px">
                <a href="users.php?ban=<?= $u['id'] ?>"
                   class="btn btn-sm <?= $u['is_banned'] ? 'btn-success' : 'btn-secondary' ?>"
                   data-confirm="<?= $u['is_banned'] ? 'Unban' : 'Ban' ?> <?= e($u['full_name']) ?>?">
                  <i class="fa-solid fa-<?= $u['is_banned'] ? 'unlock' : 'ban' ?>"></i>
                  <?= $u['is_banned'] ? 'Unban' : 'Ban' ?>
                </a>
                <a href="users.php?delete=<?= $u['id'] ?>"
                   class="btn btn-danger btn-sm"
                   data-confirm="Permanently delete <?= e($u['full_name']) ?> and all their data?">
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
