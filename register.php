<?php
require_once 'php/config.php';
if (isLoggedIn()) { header("Location: index.php"); exit; }

$errors = [];
$success = false;
$prefillRole = $_GET['role'] ?? 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role      = $_POST['role'] ?? 'student';
    // Employer extras
    $company_name = trim($_POST['company_name'] ?? '');
    // Student extras
    $university = trim($_POST['university'] ?? '');

    // Validate
    if (!$full_name)  $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (!in_array($role, ['student','employer'])) $errors[] = 'Invalid role.';
    if ($role === 'employer' && !$company_name) $errors[] = 'Company name is required.';

    // Check email exists
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'Email already registered.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?,?,?,?)");
            $stmt->execute([$full_name, $email, $hash, $role]);
            $userId = $pdo->lastInsertId();

            if ($role === 'student') {
                $stmt = $pdo->prepare("INSERT INTO student_profiles (user_id, university) VALUES (?,?)");
                $stmt->execute([$userId, $university]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO employer_profiles (user_id, company_name) VALUES (?,?)");
                $stmt->execute([$userId, $company_name]);
            }

            $pdo->commit();
            setFlash('success', 'Account created! Please sign in.');
            header("Location: login.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — TalentBridge</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-page">

  <!-- LEFT PANEL -->
  <div class="auth-left">
    <div class="auth-left-content">
      <a href="index.php" class="navbar-brand" style="margin-bottom:40px;display:flex">
        <span class="brand-icon"><i class="fa-solid fa-bridge"></i></span>
        TalentBridge
      </a>
      <h1>Launch Your Career Journey</h1>
      <p>Join thousands of students and employers connecting through TalentBridge — Pakistan's student-first job portal.</p>
      <div class="auth-testimonial">
        <p>"I got my first internship within two weeks of signing up. The application tracking made the whole process stress-free."</p>
        <div class="testimonial-author">
          <div class="ta-avatar">AM</div>
          <div>
            <div class="ta-name">Ahmed Mirza</div>
            <div class="ta-role">CS Student, MUET Jamshoro</div>
          </div>
        </div>
      </div>
      <div class="hero-stats" style="margin-top:36px">
        <div class="hero-stat"><strong>500+</strong><span>Students</span></div>
        <div class="hero-stat"><strong>80+</strong><span>Employers</span></div>
        <div class="hero-stat"><strong>200+</strong><span>Placed</span></div>
      </div>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="auth-right">
    <div class="auth-form-wrap">
      <h2>Create Account</h2>
      <p>Already have one? <a href="login.php">Sign in here</a></p>

      <?php if ($errors): ?>
      <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <div><?= implode('<br>', array_map('e', $errors)) ?></div>
      </div>
      <?php endif; ?>

      <form method="POST" data-validate>
        <!-- ROLE SELECTOR -->
        <div class="form-group">
          <label class="form-label">I am a…</label>
          <div class="role-selector">
            <div>
              <input type="radio" name="role" id="role_student" value="student" class="role-option"
                <?= ($prefillRole !== 'employer') ? 'checked' : '' ?>>
              <label for="role_student" class="role-label">
                <span class="role-icon">🎓</span>
                <span class="role-name">Student</span>
                <span class="role-desc">Browse & apply for jobs</span>
              </label>
            </div>
            <div>
              <input type="radio" name="role" id="role_employer" value="employer" class="role-option"
                <?= ($prefillRole === 'employer') ? 'checked' : '' ?>>
              <label for="role_employer" class="role-label">
                <span class="role-icon">🏢</span>
                <span class="role-name">Employer</span>
                <span class="role-desc">Post jobs & hire talent</span>
              </label>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" class="form-control"
            placeholder="e.g. Ali Hassan" value="<?= e($_POST['full_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="email">Email Address</label>
          <input type="email" id="email" name="email" class="form-control"
            placeholder="your@email.com" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>

        <!-- Student-only field -->
        <div data-role-fields="student" class="form-group">
          <label class="form-label" for="university">University</label>
          <input type="text" id="university" name="university" class="form-control"
            placeholder="e.g. MUET Jamshoro" value="<?= e($_POST['university'] ?? '') ?>">
        </div>

        <!-- Employer-only field -->
        <div data-role-fields="employer" class="form-group" style="display:none">
          <label class="form-label" for="company_name">Company Name</label>
          <input type="text" id="company_name" name="company_name" class="form-control"
            placeholder="e.g. TechCorp Pakistan" value="<?= e($_POST['company_name'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control"
            placeholder="Minimum 6 characters" required>
          <div class="form-hint">Use at least 6 characters with a mix of letters and numbers.</div>
        </div>

        <div class="form-group">
          <label class="form-label" for="confirm_password">Confirm Password</label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control"
            placeholder="Repeat your password" required>
          <div class="form-error" id="pwError"></div>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">
          <i class="fa-solid fa-user-plus"></i> Create My Account
        </button>

        <p class="text-muted text-center mt-3" style="font-size:0.78rem">
          By signing up you agree to our terms. No spam, ever.
        </p>
      </form>
    </div>
  </div>
</div>
<script src="js/main.js"></script>
</body>
</html>
