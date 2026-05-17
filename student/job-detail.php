<?php
require_once '../php/config.php';
requireRole('student');
$userId = $_SESSION['user_id'];

$jobId = (int)($_GET['id'] ?? 0);
if (!$jobId) { header("Location: browse.php"); exit; }

// Fetch job
$stmt = $pdo->prepare("
    SELECT j.*, u.full_name AS employer_name,
           COALESCE(ep.company_name, u.full_name) AS company_name,
           ep.industry, ep.company_size, ep.company_website, ep.description AS company_desc
    FROM jobs j
    JOIN users u ON j.employer_id = u.id
    LEFT JOIN employer_profiles ep ON u.id = ep.user_id
    WHERE j.id = ? AND j.is_active = 1 AND j.is_flagged = 0
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) { header("Location: browse.php"); exit; }

// Already applied?
$appStmt = $pdo->prepare("SELECT * FROM applications WHERE job_id=? AND student_id=?");
$appStmt->execute([$jobId, $userId]);
$existingApp = $appStmt->fetch();

$errors = [];

// Handle application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingApp) {
    $coverNote = trim($_POST['cover_note'] ?? '');
    if (!$coverNote || strlen($coverNote) < 50) {
        $errors[] = 'Cover note must be at least 50 characters.';
    }
    if (isExpired($job['deadline'])) {
        $errors[] = 'This job listing has expired.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO applications (job_id, student_id, cover_note) VALUES (?,?,?)");
        $stmt->execute([$jobId, $userId, $coverNote]);
        setFlash('success', 'Application submitted successfully!');
        header("Location: applications.php");
        exit;
    }
}

$isExpired = isExpired($job['deadline']);
$daysLeft  = ceil((strtotime($job['deadline']) - time()) / 86400);
$initial   = strtoupper(substr($job['company_name'],0,2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= e($job['title']) ?> — TalentBridge</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../php/navbar.php'; ?>

<div class="container" style="padding-top:40px;padding-bottom:60px">
  <a href="browse.php" class="btn btn-ghost btn-sm mb-4" style="color:var(--gray-500)">
    <i class="fa-solid fa-arrow-left"></i> Back to Jobs
  </a>

  <div class="job-detail-layout">
    <!-- MAIN CONTENT -->
    <div>
      <div class="job-detail-card">
        <!-- Header -->
        <div class="job-detail-header">
          <div class="job-detail-logo"><?= $initial ?></div>
          <div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
              <span class="job-badge badge-<?= e($job['type']) ?>"><?= e($job['type']) ?></span>
              <?php if ($isExpired): ?>
              <span class="job-badge" style="background:var(--danger-light);color:var(--danger)">Expired</span>
              <?php elseif ($daysLeft <= 3): ?>
              <span class="job-badge" style="background:var(--warning-light);color:#92400e">Closing soon</span>
              <?php endif; ?>
            </div>
            <div class="job-detail-title"><?= e($job['title']) ?></div>
            <div style="font-size:1rem;color:var(--gray-500);font-weight:500"><?= e($job['company_name']) ?></div>
            <div class="job-meta-row">
              <?php if ($job['location']): ?>
              <div class="job-meta-item"><i class="fa-solid fa-location-dot"></i> <?= e($job['location']) ?></div>
              <?php endif; ?>
              <?php if ($job['salary_range']): ?>
              <div class="job-meta-item"><i class="fa-solid fa-money-bill-wave"></i> <?= e($job['salary_range']) ?></div>
              <?php endif; ?>
              <div class="job-meta-item"><i class="fa-regular fa-calendar"></i>
                Deadline: <?= date('M j, Y', strtotime($job['deadline'])) ?>
                <?php if (!$isExpired): ?> (<?= $daysLeft ?> days left)<?php endif; ?>
              </div>
              <div class="job-meta-item"><i class="fa-regular fa-clock"></i> Posted <?= timeAgo($job['created_at']) ?></div>
            </div>
          </div>
        </div>

        <!-- Description -->
        <div class="job-section-title">Job Description</div>
        <div class="job-description-text"><?= e($job['description']) ?></div>

        <?php if ($job['requirements']): ?>
        <div class="job-section-title">Requirements</div>
        <div class="job-description-text"><?= e($job['requirements']) ?></div>
        <?php endif; ?>

        <!-- Company info -->
        <?php if ($job['company_desc'] || $job['industry']): ?>
        <div class="job-section-title">About the Company</div>
        <?php if ($job['industry']): ?>
        <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:12px">
          <span class="job-tag"><i class="fa-solid fa-industry"></i> <?= e($job['industry']) ?></span>
          <?php if ($job['company_size']): ?><span class="job-tag"><i class="fa-solid fa-users"></i> <?= e($job['company_size']) ?></span><?php endif; ?>
          <?php if ($job['company_website']): ?><a href="<?= e($job['company_website']) ?>" target="_blank" class="job-tag" style="color:var(--accent)"><i class="fa-solid fa-globe"></i> Website</a><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ($job['company_desc']): ?>
        <div class="job-description-text"><?= e($job['company_desc']) ?></div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- APPLY SIDEBAR -->
    <div>
      <div class="apply-card">
        <?php if ($existingApp): ?>
          <div style="text-align:center;padding:20px 0">
            <div style="width:56px;height:56px;background:var(--success-light);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:1.4rem;color:var(--success)">
              <i class="fa-solid fa-check"></i>
            </div>
            <h3>Application Submitted</h3>
            <p style="font-size:0.85rem;color:var(--gray-500);margin:8px 0 16px">Applied <?= timeAgo($existingApp['applied_at']) ?></p>
            <span class="job-badge badge-<?= $existingApp['status'] ?>" style="font-size:0.85rem;padding:6px 16px">
              <?= ucfirst($existingApp['status']) ?>
            </span>
            <div style="margin-top:20px">
              <a href="applications.php" class="btn btn-secondary btn-sm btn-block">View All Applications</a>
            </div>
          </div>

        <?php elseif ($isExpired): ?>
          <div style="text-align:center;padding:20px 0">
            <div style="font-size:2rem;color:var(--gray-300);margin-bottom:12px"><i class="fa-solid fa-calendar-xmark"></i></div>
            <h3>Listing Expired</h3>
            <p style="font-size:0.85rem;color:var(--gray-400)">This job is no longer accepting applications.</p>
            <a href="browse.php" class="btn btn-secondary btn-sm btn-block mt-3">Browse Other Jobs</a>
          </div>

        <?php else: ?>
          <h3>Apply for this Job</h3>
          <p style="font-size:0.85rem;color:var(--gray-500);margin-bottom:20px">Write a short cover note to introduce yourself.</p>

          <?php if ($errors): ?>
          <div class="alert alert-danger">
            <?= implode('<br>', array_map('e', $errors)) ?>
          </div>
          <?php endif; ?>

          <form method="POST" data-validate>
            <div class="form-group">
              <label class="form-label">Your Cover Note <span style="color:var(--danger)">*</span></label>
              <textarea name="cover_note" class="form-control" rows="7" required
                placeholder="Introduce yourself, mention relevant skills or experience, and explain why you're a great fit for this role…"
                data-maxlength="1000"><?= e($_POST['cover_note'] ?? '') ?></textarea>
              <div class="form-hint">Minimum 50 characters. Be specific and genuine.</div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">
              <i class="fa-solid fa-paper-plane"></i> Submit Application
            </button>
          </form>
        <?php endif; ?>

        <!-- Job quick info -->
        <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--gray-100)">
          <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--gray-400);margin-bottom:12px">Job Details</div>
          <div style="display:flex;flex-direction:column;gap:10px">
            <div style="display:flex;justify-content:space-between;font-size:0.85rem">
              <span style="color:var(--gray-500)">Type</span>
              <span class="job-badge badge-<?= e($job['type']) ?>"><?= ucfirst(e($job['type'])) ?></span>
            </div>
            <?php if ($job['location']): ?>
            <div style="display:flex;justify-content:space-between;font-size:0.85rem">
              <span style="color:var(--gray-500)">Location</span>
              <span style="font-weight:500;color:var(--gray-700)"><?= e($job['location']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($job['salary_range']): ?>
            <div style="display:flex;justify-content:space-between;font-size:0.85rem">
              <span style="color:var(--gray-500)">Salary</span>
              <span style="font-weight:500;color:var(--gray-700)"><?= e($job['salary_range']) ?></span>
            </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;font-size:0.85rem">
              <span style="color:var(--gray-500)">Deadline</span>
              <span style="font-weight:500;color:<?= $daysLeft<=3?'var(--danger)':'var(--gray-700)' ?>"><?= date('M j, Y', strtotime($job['deadline'])) ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="../js/main.js"></script>
</body>
</html>
