<?php
require_once 'php/config.php';
if (isLoggedIn()) { header("Location: index.php"); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['is_banned']) {
            $error = 'Your account has been suspended. Contact admin.';
        } else {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];

            setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');

            if ($user['role'] === 'admin')    header("Location: admin/dashboard.php");
            elseif ($user['role'] === 'employer') header("Location: employer/dashboard.php");
            else header("Location: student/dashboard.php");
            exit;
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — TalentBridge</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-page">

  <!-- LEFT -->
  <div class="auth-left">
    <div class="auth-left-content">
      <a href="index.php" class="navbar-brand" style="margin-bottom:40px;display:flex">
        <span class="brand-icon"><i class="fa-solid fa-bridge"></i></span>
        TalentBridge
      </a>
      <h1>Welcome Back</h1>
      <p>Sign in to access your dashboard, browse jobs, manage applications, and more.</p>
      <div class="auth-testimonial" style="margin-top:40px">
        <p>"Three accepted applications from TalentBridge in my final year. Landed a full-time offer before graduation!"</p>
        <div class="testimonial-author">
          <div class="ta-avatar">ZK</div>
          <div>
            <div class="ta-name">Zara Khan</div>
            <div class="ta-role">Software Engineer, Karachi</div>
          </div>
        </div>
      </div>
      <div style="margin-top:40px;padding:20px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:var(--radius-lg)">
        <p style="color:rgba(255,255,255,0.6);font-size:0.8rem;margin-bottom:8px">Demo Credentials</p>
        <p style="color:white;font-size:0.85rem">Admin: <code style="background:rgba(255,255,255,0.1);padding:2px 6px;border-radius:4px">admin@jobportal.com / password</code></p>
      </div>
    </div>
  </div>

  <!-- RIGHT -->
  <div class="auth-right">
    <div class="auth-form-wrap">
      <h2>Sign In</h2>
      <p>New here? <a href="register.php">Create a free account</a></p>

      <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" data-autodismiss>
        <i class="fa-solid fa-circle-check"></i> <?= e($flash['message']) ?>
      </div>
      <?php endif; ?>

      <?php if ($error): ?>
      <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation"></i> <?= e($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" data-validate>
        <div class="form-group">
          <label class="form-label" for="email">Email Address</label>
          <input type="email" id="email" name="email" class="form-control"
            placeholder="your@email.com" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div style="position:relative">
            <input type="password" id="password" name="password" class="form-control"
              placeholder="Your password" required style="padding-right:44px">
            <button type="button" onclick="togglePw()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--gray-400);cursor:pointer;font-size:1rem">
              <i class="fa-regular fa-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">
          <i class="fa-solid fa-right-to-bracket"></i> Sign In
        </button>
      </form>

      <div style="margin-top:32px;padding-top:24px;border-top:1px solid var(--gray-100)">
        <p class="text-muted text-center" style="font-size:0.82rem;margin-bottom:16px">Sign in as</p>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
          <a href="register.php" class="btn btn-secondary btn-sm text-center" style="flex-direction:column;gap:4px;padding:12px 8px">
            <i class="fa-solid fa-graduation-cap"></i>
            <span style="font-size:0.75rem">Student</span>
          </a>
          <a href="register.php?role=employer" class="btn btn-secondary btn-sm text-center" style="flex-direction:column;gap:4px;padding:12px 8px">
            <i class="fa-solid fa-building"></i>
            <span style="font-size:0.75rem">Employer</span>
          </a>
          <a href="login.php" class="btn btn-secondary btn-sm text-center" style="flex-direction:column;gap:4px;padding:12px 8px">
            <i class="fa-solid fa-shield-halved"></i>
            <span style="font-size:0.75rem">Admin</span>
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function togglePw() {
  const pw = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');
  if (pw.type === 'password') {
    pw.type = 'text';
    icon.className = 'fa-regular fa-eye-slash';
  } else {
    pw.type = 'password';
    icon.className = 'fa-regular fa-eye';
  }
}
</script>
<script src="js/main.js"></script>
</body>
</html>
