<?php
require_once '../php/config.php';
requireRole('student');
$userId = $_SESSION['user_id'];

$profileStmt = $pdo->prepare("SELECT * FROM student_profiles WHERE user_id=?");
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();

$userStmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name       = trim($_POST['full_name'] ?? '');
    $university      = trim($_POST['university'] ?? '');
    $degree          = trim($_POST['degree'] ?? '');
    $graduation_year = (int)($_POST['graduation_year'] ?? 0);
    $skills          = trim($_POST['skills'] ?? '');
    $bio             = trim($_POST['bio'] ?? '');

    if (!$full_name) $errors[] = 'Full name is required.';

    if (!$errors) {
        $pdo->prepare("UPDATE users SET full_name=? WHERE id=?")->execute([$full_name, $userId]);
        $_SESSION['full_name'] = $full_name;

        if ($profile) {
            $stmt = $pdo->prepare("UPDATE student_profiles SET university=?,degree=?,graduation_year=?,skills=?,bio=? WHERE user_id=?");
            $stmt->execute([$university,$degree,$graduation_year?:null,$skills,$bio,$userId]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO student_profiles (user_id,university,degree,graduation_year,skills,bio) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$userId,$university,$degree,$graduation_year?:null,$skills,$bio]);
        }
        setFlash('success', 'Profile updated!');
        header("Location: profile.php"); exit;
    }
}

$flash = getFlash();
$v = fn($field) => e($_POST[$field] ?? $profile[$field] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Profile — TalentBridge</title>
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
        <li><a href="applications.php"><i class="fa-solid fa-file-lines"></i> My Applications</a></li>
        <li class="active"><a href="profile.php"><i class="fa-solid fa-user"></i> My Profile</a></li>
      </ul>
    </div>
  </aside>
  <main class="dashboard-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" data-autodismiss><i class="fa-solid fa-circle-check"></i> <?= e($flash['message']) ?></div>
    <?php endif; ?>
    <div class="page-header"><div class="page-title">My Profile</div><div class="page-subtitle">A complete profile helps employers learn more about you.</div></div>
    <?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= implode('<br>', array_map('e', $errors)) ?></div></div><?php endif; ?>

    <form method="POST" data-validate style="max-width:720px">
      <div class="card mb-4">
        <div class="card-header"><div class="card-title">Personal Information</div></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Full Name <span style="color:var(--danger)">*</span></label>
            <input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? $user['full_name']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="text" class="form-control" value="<?= e($user['email']) ?>" disabled style="background:var(--gray-100);color:var(--gray-400)">
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">Academic Details</div></div>
        <div class="card-body">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group">
              <label class="form-label">University</label>
              <input type="text" name="university" class="form-control" placeholder="e.g. MUET Jamshoro" value="<?= $v('university') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Degree Program</label>
              <input type="text" name="degree" class="form-control" placeholder="e.g. BSc Software Engineering" value="<?= $v('degree') ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Expected Graduation Year</label>
            <select name="graduation_year" class="form-control">
              <option value="">— Select Year —</option>
              <?php $curYear = (int)date('Y'); for ($y = $curYear; $y <= $curYear+5; $y++): ?>
              <option value="<?= $y ?>" <?= $v('graduation_year')==$y?'selected':'' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Skills</label>
            <input type="text" name="skills" class="form-control" placeholder="e.g. PHP, MySQL, JavaScript, Python" value="<?= $v('skills') ?>">
            <div class="form-hint">Comma-separated list of your skills.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Bio / Summary</label>
            <textarea name="bio" class="form-control" rows="4" data-maxlength="500" placeholder="A short intro about yourself, your interests, and career goals…"><?= $v('bio') ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Profile</button>
        </div>
      </div>
    </form>
  </main>
</div>
<script src="../js/main.js"></script>
</body>
</html>
