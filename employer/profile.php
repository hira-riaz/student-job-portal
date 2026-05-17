<?php
require_once '../php/config.php';
requireRole('employer');
$userId = $_SESSION['user_id'];

$profileStmt = $pdo->prepare("SELECT * FROM employer_profiles WHERE user_id=?");
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name    = trim($_POST['company_name'] ?? '');
    $company_website = trim($_POST['company_website'] ?? '');
    $industry        = trim($_POST['industry'] ?? '');
    $company_size    = trim($_POST['company_size'] ?? '');
    $description     = trim($_POST['description'] ?? '');
    // User name update
    $full_name       = trim($_POST['full_name'] ?? '');

    if (!$company_name) $errors[] = 'Company name is required.';

    if (!$errors) {
        if ($profile) {
            $stmt = $pdo->prepare("UPDATE employer_profiles SET company_name=?,company_website=?,industry=?,company_size=?,description=? WHERE user_id=?");
            $stmt->execute([$company_name,$company_website,$industry,$company_size,$description,$userId]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO employer_profiles (user_id,company_name,company_website,industry,company_size,description) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$userId,$company_name,$company_website,$industry,$company_size,$description]);
        }
        if ($full_name) {
            $pdo->prepare("UPDATE users SET full_name=? WHERE id=?")->execute([$full_name,$userId]);
            $_SESSION['full_name'] = $full_name;
        }
        setFlash('success', 'Profile updated successfully.');
        header("Location: profile.php"); exit;
    }
    $profile = array_merge($profile ?: [], $_POST);
}

$flash = getFlash();
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Company Profile — TalentBridge</title>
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
        <li><a href="applications.php"><i class="fa-solid fa-users"></i> Applications</a></li>
        <li class="active"><a href="profile.php"><i class="fa-solid fa-building"></i> Company Profile</a></li>
      </ul>
    </div>
  </aside>
  <main class="dashboard-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" data-autodismiss><i class="fa-solid fa-circle-check"></i> <?= e($flash['message']) ?></div>
    <?php endif; ?>
    <div class="page-header"><div class="page-title">Company Profile</div><div class="page-subtitle">Keep your profile up to date to attract quality applicants.</div></div>
    <?php if ($errors): ?><div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= implode('<br>', array_map('e', $errors)) ?></div></div><?php endif; ?>
    <form method="POST" data-validate style="max-width:720px">
      <div class="card mb-4">
        <div class="card-header"><div class="card-title">Account Information</div></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Contact Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="text" class="form-control" value="<?= e($user['email']) ?>" disabled style="background:var(--gray-100);color:var(--gray-400)">
            <div class="form-hint">Email cannot be changed.</div>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title">Company Details</div></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Company Name <span style="color:var(--danger)">*</span></label>
            <input type="text" name="company_name" class="form-control" required value="<?= e($profile['company_name'] ?? '') ?>">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group">
              <label class="form-label">Industry</label>
              <select name="industry" class="form-control">
                <option value="">— Select —</option>
                <?php foreach (['Technology','Finance','Healthcare','Education','E-commerce','Marketing','Consulting','Manufacturing','Other'] as $ind): ?>
                <option value="<?= $ind ?>" <?= ($profile['industry']??'')===$ind?'selected':'' ?>><?= $ind ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Company Size</label>
              <select name="company_size" class="form-control">
                <option value="">— Select —</option>
                <?php foreach (['1–10','11–50','51–200','201–500','500+'] as $sz): ?>
                <option value="<?= $sz ?>" <?= ($profile['company_size']??'')===$sz?'selected':'' ?>><?= $sz ?> employees</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Website</label>
            <input type="url" name="company_website" class="form-control" placeholder="https://yourcompany.com" value="<?= e($profile['company_website'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Company Description</label>
            <textarea name="description" class="form-control" rows="5" data-maxlength="1000" placeholder="Tell students about your company, culture, and what you do…"><?= e($profile['description'] ?? '') ?></textarea>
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
