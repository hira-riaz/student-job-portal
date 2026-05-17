<?php
require_once 'php/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') header("Location: admin/dashboard.php");
    elseif ($role === 'employer') header("Location: employer/dashboard.php");
    else header("Location: student/dashboard.php");
    exit;
}

// Fetch stats for hero
$totalJobs     = $pdo->query("SELECT COUNT(*) FROM jobs WHERE is_active=1 AND deadline >= CURDATE()")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalEmployers= $pdo->query("SELECT COUNT(*) FROM users WHERE role='employer'")->fetchColumn();

// Fetch recent active jobs
$stmt = $pdo->prepare("
    SELECT j.*, u.full_name AS employer_name, ep.company_name
    FROM jobs j
    JOIN users u ON j.employer_id = u.id
    LEFT JOIN employer_profiles ep ON u.id = ep.user_id
    WHERE j.is_active = 1 AND j.deadline >= CURDATE() AND j.is_flagged = 0
    ORDER BY j.created_at DESC
    LIMIT 6
");
$stmt->execute();
$jobs = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TalentBridge — Student Job Portal</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="container navbar-inner">
    <a href="index.php" class="navbar-brand">
      <span class="brand-icon"><i class="fa-solid fa-bridge"></i></span>
      TalentBridge
    </a>
    <ul class="navbar-nav">
      <li><a href="index.php" class="active">Home</a></li>
      <li><a href="index.php#jobs">Browse Jobs</a></li>
      <li><a href="login.php?role=employer">Post a Job</a></li>
    </ul>
    <div class="navbar-actions">
      <a href="login.php" class="btn btn-secondary btn-sm">Sign In</a>
      <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
    </div>
    <button class="navbar-toggle" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
  </div>
</nav>

<!-- FLASH -->
<?php if ($flash): ?>
<div class="container mt-3">
  <div class="alert alert-<?= e($flash['type']) ?>" data-autodismiss>
    <i class="fa-solid fa-circle-info"></i> <?= e($flash['message']) ?>
  </div>
</div>
<?php endif; ?>

<!-- HERO -->
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-content">
      <div class="hero-badge">
        <i class="fa-solid fa-star" style="color:#a78bfa"></i>
        Pakistan's Student Job Portal
      </div>
      <h1>Find Your <span>Dream</span><br>Internship Today</h1>
      <p>Connecting university students with top employers for part-time jobs and internships. Browse, apply, and track — all in one place.</p>
      <div class="d-flex gap-3">
        <a href="register.php" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-rocket"></i> Get Started Free
        </a>
        <a href="#jobs" class="btn btn-ghost btn-lg" style="color:rgba(255,255,255,0.8);border-color:rgba(255,255,255,0.25)">
          Browse Jobs <i class="fa-solid fa-arrow-down"></i>
        </a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat">
          <strong><?= $totalJobs ?>+</strong>
          <span>Active Jobs</span>
        </div>
        <div class="hero-stat">
          <strong><?= $totalStudents ?>+</strong>
          <span>Students</span>
        </div>
        <div class="hero-stat">
          <strong><?= $totalEmployers ?>+</strong>
          <span>Employers</span>
        </div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card-stack">
        <div class="floating-card">
          <div class="fc-company">
            <div class="fc-logo">SY</div>
            <div>
              <div class="fc-name">SysLogic PK</div>
              <div class="fc-role">Tech Company · Karachi</div>
            </div>
          </div>
          <div class="fc-title">Frontend Intern</div>
          <div class="fc-tags">
            <span class="fc-tag">React</span>
            <span class="fc-tag">CSS</span>
            <span class="fc-tag">Remote</span>
          </div>
        </div>
        <div class="floating-card">
          <div class="fc-company">
            <div class="fc-logo" style="background:#10b981">NX</div>
            <div>
              <div class="fc-name">NexGen Solutions</div>
              <div class="fc-role">Startup · Lahore</div>
            </div>
          </div>
          <div class="fc-title">Python Dev — Part-time</div>
          <div class="fc-tags">
            <span class="fc-tag">Python</span>
            <span class="fc-tag">Django</span>
            <span class="fc-tag">PKR 25k</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- SEARCH -->
<section class="search-section" id="jobs">
  <div class="container">
    <div class="search-bar">
      <i class="fa-solid fa-magnifying-glass" style="color:var(--gray-400)"></i>
      <input type="text" id="jobSearch" placeholder="Search jobs by title, company, or location…">
      <div class="search-divider"></div>
      <div class="search-filters">
        <select class="filter-select" id="jobTypeFilter">
          <option value="">All Types</option>
          <option value="internship">Internship</option>
          <option value="part-time">Part-time</option>
          <option value="full-time">Full-time</option>
          <option value="remote">Remote</option>
        </select>
      </div>
      <a href="register.php" class="btn btn-primary btn-sm">Search</a>
    </div>
  </div>
</section>

<!-- JOB LISTINGS -->
<section class="jobs-section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-title">Latest Opportunities</div>
        <div class="section-subtitle"><?= $totalJobs ?> active listings updated daily</div>
      </div>
      <a href="register.php" class="btn btn-secondary">
        View All <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <?php if (empty($jobs)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fa-solid fa-briefcase"></i></div>
      <h3>No jobs posted yet</h3>
      <p>Be the first employer to post a job listing!</p>
      <a href="register.php?role=employer" class="btn btn-primary mt-4">Post a Job</a>
    </div>
    <?php else: ?>
    <div class="jobs-grid">
      <?php foreach ($jobs as $job):
        $company = $job['company_name'] ?? $job['employer_name'];
        $initial = strtoupper(substr($company, 0, 2));
        $daysLeft = (strtotime($job['deadline']) - time()) / 86400;
      ?>
      <div class="job-card"
           data-title="<?= e(strtolower($job['title'])) ?>"
           data-company="<?= e(strtolower($company)) ?>"
           data-type="<?= e($job['type']) ?>"
           data-location="<?= e(strtolower($job['location'] ?? '')) ?>"
           onclick="window.location='login.php'">
        <div class="job-card-header">
          <div class="job-card-logo"><?= $initial ?></div>
          <div class="job-card-meta">
            <div class="job-company-name"><?= e($company) ?></div>
            <div class="job-title"><?= e($job['title']) ?></div>
          </div>
          <span class="job-badge badge-<?= e($job['type']) ?>"><?= e($job['type']) ?></span>
        </div>
        <div class="job-card-body">
          <p class="job-description"><?= e($job['description']) ?></p>
          <?php if ($job['location']): ?>
          <div class="job-card-tags">
            <span class="job-tag"><i class="fa-solid fa-location-dot"></i> <?= e($job['location']) ?></span>
            <?php if ($job['salary_range']): ?>
            <span class="job-tag"><i class="fa-solid fa-money-bill"></i> <?= e($job['salary_range']) ?></span>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="job-card-footer">
          <div class="job-card-info">
            <i class="fa-regular fa-clock"></i>
            <?= timeAgo($job['created_at']) ?>
          </div>
          <div class="job-card-info" style="color:<?= $daysLeft < 3 ? 'var(--danger)' : 'var(--gray-400)' ?>">
            <i class="fa-regular fa-calendar"></i>
            <?= $daysLeft < 1 ? 'Expires today' : ceil($daysLeft).' days left' ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div id="emptyState" class="empty-state" style="display:none">
      <div class="empty-state-icon"><i class="fa-solid fa-search"></i></div>
      <h3>No results found</h3>
      <p>Try a different keyword or filter.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- HOW IT WORKS -->
<section style="background:var(--white);padding:64px 0;border-top:1px solid var(--gray-100)">
  <div class="container">
    <div class="text-center mb-6">
      <div class="section-title">How It Works</div>
      <p style="margin-top:8px">Get hired in three simple steps</p>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:32px;margin-top:40px">
      <?php
      $steps = [
        ['fa-user-plus','Create Your Profile','Register as a student and fill in your university, skills, and interests.','#ede9fe','#7c3aed'],
        ['fa-magnifying-glass','Browse & Apply','Search jobs by type, location, or keyword. Apply with one click and a cover note.','#d1fae5','#059669'],
        ['fa-chart-line','Track Status','See real-time application status — Pending, Accepted, or Rejected — from your dashboard.','#dbeafe','#1d4ed8'],
      ];
      foreach ($steps as $i => [$icon, $title, $desc, $bg, $color]): ?>
      <div style="text-align:center;padding:32px 24px;border-radius:var(--radius-lg);border:1px solid var(--gray-100)">
        <div style="width:60px;height:60px;background:<?= $bg ?>;border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:1.4rem;color:<?= $color ?>">
          <i class="fa-solid <?= $icon ?>"></i>
        </div>
        <div style="font-family:var(--font-display);font-weight:700;font-size:1rem;color:var(--primary);margin-bottom:8px">
          <?= $i+1 ?>. <?= $title ?>
        </div>
        <p style="font-size:0.85rem"><?= $desc ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4" style="margin-top:40px">
      <a href="register.php" class="btn btn-primary btn-lg">
        <i class="fa-solid fa-rocket"></i> Start For Free
      </a>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand">TalentBridge</div>
        <p class="footer-brand-desc">Connecting university students with employers for internships and part-time opportunities across Pakistan.</p>
      </div>
      <div>
        <div class="footer-heading">Students</div>
        <ul class="footer-links">
          <li><a href="register.php">Create Profile</a></li>
          <li><a href="login.php">Browse Jobs</a></li>
          <li><a href="login.php">My Applications</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-heading">Employers</div>
        <ul class="footer-links">
          <li><a href="register.php?role=employer">Post a Job</a></li>
          <li><a href="login.php">Manage Listings</a></li>
          <li><a href="login.php">View Applicants</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-heading">CEP Info</div>
        <ul class="footer-links">
          <li><a href="#">Web Engineering</a></li>
          <li><a href="#">MUET Jamshoro</a></li>
          <li><a href="#">Semester 7</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2025 TalentBridge · Web Engineering CEP · MUET</span>
      <span>Built with PHP & MySQL</span>
    </div>
  </div>
</footer>

<script src="js/main.js"></script>
</body>
</html>
