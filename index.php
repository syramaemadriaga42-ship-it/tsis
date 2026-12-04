<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'trainer') redirect('trainer/dashboard.php');
    if ($role === 'student') redirect('student/dashboard.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $conn->prepare('SELECT id, role, first_name, last_name, email, password_hash, status FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['email'] = $user['email'];
            if ($user['role'] === 'admin') redirect('admin/dashboard.php');
            if ($user['role'] === 'trainer') redirect('trainer/dashboard.php');
            if ($user['role'] === 'student') redirect('student/dashboard.php');
            $error = 'Account role is not recognized.';
        } elseif ($user && $user['status'] !== 'active') {
            $error = 'Your account is inactive. Please contact the administrator.';
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$page_title = 'Login';
$body_class = 'login-body';
require __DIR__ . '/includes/header.php';
?>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <a href="<?php echo base_url('home.php'); ?>" class="text-decoration-none text-white d-inline-block mb-3"><div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div></a>
            <h1>Tenacity Student Information System</h1>
            <p class="tagline">Organizing Student Records, Simplifying Training Management.</p>
            <div class="meta">
                <div><i class="bi bi-building"></i> Tenacity Skills Training Institute and Assessment Center, Inc.</div>
                <div><i class="bi bi-shield-check"></i> Secure role-based access for students, trainers, and administrators.</div>
            </div>
            <div class="mt-4">
                <a href="<?php echo base_url('home.php'); ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-house me-1"></i>Back to Home</a>
                <a href="<?php echo base_url('about.php'); ?>" class="btn btn-outline-light btn-sm ms-1"><i class="bi bi-info-circle me-1"></i>About Us</a>
            </div>
        </div>
        <div class="login-form">
            <h2>Sign In</h2>
            <p class="sub">Enter your credentials to access your account.</p>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo sanitize($error); ?></div>
            <?php endif; ?>
            <?php $logout_msg = get_flash('flash_success'); if ($logout_msg): ?>
                <div class="alert alert-success py-2"><i class="bi bi-check-circle-fill me-1"></i><?php echo sanitize($logout_msg); ?></div>
            <?php endif; ?>
            <form method="post" action="<?php echo base_url('index.php'); ?>" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($email); ?>" required autocomplete="username" placeholder="you@example.com">
                </div>
                <div class="mb-2">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" disabled>
                        <label class="form-check-label small text-muted" for="remember">Remember Me</label>
                    </div>
                    <a href="<?php echo base_url('forgot_password.php'); ?>" class="small text-decoration-none">Forgot Password?</a>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right me-1"></i> Log In</button>
            </form>
            <div class="text-center mt-4">
                <span class="text-muted small">Don’t have an account?</span>
                <a href="<?php echo base_url('register.php'); ?>" class="small fw-semibold text-decoration-none">Create an Account</a>
            </div>
            <div class="mt-4 small text-muted border-top pt-3">
                <div class="fw-semibold text-dark mb-1">Demo accounts (after DB import):</div>
                <div>Admin: admin@tsis.local / Admin@123</div>
                <div>Trainer: trainer@tsis.local / Trainer@123</div>
                <div>Student: student@tsis.local / Student@123</div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
