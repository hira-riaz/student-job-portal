<?php
require_once '../php/config.php';
requireRole('employer');
$userId = $_SESSION['user_id'];

// Edit mode
$editId = (int)($_GET['edit'] ?? 0);
$job = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id=? AND employer_id=?");
    $stmt->execute([$editId, $userId]);
    $job = $stmt->fetch();
    if (!$job) { header("Location: my-jobs.php"); exit; }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $requirements= trim($_POST['requirements'] ?? '');
    $type        = $_POST['type'] ?? '';
    $location    = trim($_POST['location'] ?? '');
    $salary      = trim($_POST['salary_range'] ?? '');
    $deadline    = $_POST['deadline'] ?? '';

    if (!$title)       $errors[] = 'Job title is required.';
    if (!$description) $errors[] = 'Description is required.';
    if (!in_array($type, ['internship','part-time','full-time','remote'])) $errors[] = 'Select a valid job type.';
    if (!$deadline)    $errors[] = 'Deadline is required.';
    if ($deadline && $deadline < date('Y-m-d')) $errors[] = 'Deadline must be in the future.';

    if (!$errors) {
        if ($editId && $job) {
            $stmt = $pdo->prepare("UPDATE jobs SET title=?,description=?,requirements=?,type=?,location=?,salary_range=?,deadline=? WHERE id=? AND employer_id=?");
            $stmt->execute([$title,$description,$requirements,$type,$location,$salary,$deadline,$editId,$userId]);
            setFlash('success', 'Job listing updated successfully.');
            header("Location: my-jobs.php"); exit;
        } else {
            $stmt = $pdo->prepare("INSERT INTO jobs (employer_id,title,description,requirements,type,location,salary_range,deadline) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$userId,$title,$description,$requirements,$type,$location,$salary,$deadline]);
            setFlash('success', 'Job posted successfully! Students can now apply.');
            header("Location: my-jobs.php"); exit;
        }
    }
}

$v = fn($field) => e($_POST[$field] ?? $job[$field] ?? '');
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= $editId ? 'Edit Job' : 'Post a Job' ?> — TalentBridge</title>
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
        <li class="active"><a href="post-job.php"><i class="fa-solid fa-plus-circle"></i> Post a Job</a></li>
        <li><a href="my-jobs.php"><i class="fa-solid fa-briefcase"></i> My Jobs</a></li>
        <li><a href="applications.php"><i class="fa-solid fa-users"></i> Applications</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-building"></i> Company Profile</a></li>
      </ul>
    </div>
  </aside>

  <main class="dashboard-content">
    <div class="page-header">
      <div class="page-title"><?= $editId ? 'Edit Job Listing' : 'Post a New Job' ?></div>
      <div class="page-subtitle"><?= $editId ? 'Update your listing details below.' : 'Fill in the details to attract the right candidates.' ?></div>
    </div>

    <?php if ($errors): ?>
    <div class="alert alert-danger">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <div><?= implode('<br>', array_map('e', $errors)) ?></div>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:28px;align-items:start">
      <form method="POST" data-validate>
        <div class="card">
          <div class="card-header">
            <div class="card-title">Job Details</div>
          </div>
          <div class="card-body">
            <div class="form-group">
              <label class="form-label">Job Title <span style="color:var(--danger)">*</span></label>
              <input type="text" name="title" class="form-control" required
                placeholder="e.g. Frontend Developer Intern" value="<?= $v('title') ?>">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
              <div class="form-group">
                <label class="form-label">Job Type <span style="color:var(--danger)">*</span></label>
                <select name="type" class="form-control" required>
                  <option value="">— Select Type —</option>
                  <?php foreach (['internship','part-time','full-time','remote'] as $t): ?>
                  <option value="<?= $t ?>" <?= ($v('type')===$t)?'selected':'' ?>><?= ucfirst($t) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Location</label>
                <input type="text" name="location" class="form-control"
                  placeholder="e.g. Karachi or Remote" value="<?= $v('location') ?>">
              </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
              <div class="form-group">
                <label class="form-label">Salary / Stipend</label>
                <input type="text" name="salary_range" class="form-control"
                  placeholder="e.g. PKR 20,000 – 30,000" value="<?= $v('salary_range') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Application Deadline <span style="color:var(--danger)">*</span></label>
                <input type="date" name="deadline" class="form-control" required
                  min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                  value="<?= $v('deadline') ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Job Description <span style="color:var(--danger)">*</span></label>
              <textarea name="description" class="form-control" rows="7" required
                placeholder="Describe the role, responsibilities, work environment, and what students will learn…"
                data-maxlength="3000"><?= $v('description') ?></textarea>
            </div>

            <div class="form-group">
              <label class="form-label">Requirements</label>
              <textarea name="requirements" class="form-control" rows="4"
                placeholder="List required skills, qualifications, or experience (optional)…"
                data-maxlength="1500"><?= $v('requirements') ?></textarea>
              <div class="form-hint">Optional but recommended. Helps students self-screen.</div>
            </div>
          </div>
        </div>

        <div style="display:flex;gap:12px;margin-top:20px">
          <button type="submit" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-<?= $editId ? 'floppy-disk' : 'paper-plane' ?>"></i>
            <?= $editId ? 'Update Listing' : 'Publish Job' ?>
          </button>
          <a href="my-jobs.php" class="btn btn-secondary btn-lg">Cancel</a>
        </div>
      </form>

      <!-- Tips sidebar -->
      <div>
        <div class="card">
          <div class="card-header"><div class="card-title"><i class="fa-solid fa-lightbulb" style="color:var(--warning)"></i> Tips for a Great Post</div></div>
          <div class="card-body">
            <?php
            $tips = [
              ['Be specific', 'Use the actual job title, not just "Intern". Students search by keywords.'],
              ['Describe learning', 'What skills will students gain? This motivates quality applicants.'],
              ['Set a fair deadline', 'Give at least 1–2 weeks for applications.'],
              ['Include compensation', 'Even if it\'s a stipend, transparency builds trust.'],
              ['List requirements clearly', 'Help students self-select so you get relevant applications.'],
            ];
            foreach ($tips as [$head,$body]): ?>
            <div style="margin-bottom:16px">
              <div style="font-weight:600;font-size:0.85rem;color:var(--gray-800);margin-bottom:4px">
                <i class="fa-solid fa-check" style="color:var(--success);margin-right:6px"></i><?= $head ?>
              </div>
              <div style="font-size:0.8rem;color:var(--gray-500);padding-left:20px"><?= $body ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($editId && $job): ?>
        <div class="card" style="margin-top:16px;border-color:var(--danger-light)">
          <div class="card-header"><div class="card-title" style="color:var(--danger)"><i class="fa-solid fa-trash"></i> Danger Zone</div></div>
          <div class="card-body">
            <p style="font-size:0.85rem;margin-bottom:16px">Deleting this job will also remove all associated applications.</p>
            <a href="delete-job.php?id=<?= $editId ?>"
               class="btn btn-danger btn-sm btn-block"
               data-confirm="Delete this job and all its applications? This cannot be undone.">
              <i class="fa-solid fa-trash"></i> Delete This Job
            </a>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
