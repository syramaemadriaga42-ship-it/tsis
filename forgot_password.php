<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'trainer') redirect('trainer/dashboard.php');
    if ($role === 'student') redirect('student/dashboard.php');
}

$email = '';
$error = '';
$reset_link = '';
$requested = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid registered email address.';
    } else {
        $stmt = $conn->prepare('SELECT id, email, status, deleted_at FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Always show generic response for existing active accounts; do not reveal password.
        if ($user && $user['status'] === 'active' && empty($user['deleted_at'])) {
            $token = bin2hex(random_bytes(32));
            $token_hash = hash('sha256', $token);
            $expires_at = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');
            $uid = (int)$user['id'];
            $uemail = $user['email'];

            $del = $conn->prepare('DELETE FROM password_resets WHERE user_id = ? OR expires_at < NOW() OR used_at IS NOT NULL');
            $del->bind_param('i', $uid);
            $del->execute();
            $del->close();

            $ins = $conn->prepare('INSERT INTO password_resets (user_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?)');
            $ins->bind_param('isss', $uid, $uemail, $token_hash, $expires_at);
            $ins->execute();
            $ins->close();

            // Email delivery may not be configured in XAMPP. Provide secure link directly.
            $reset_link = base_url('reset_password.php?token=' . urlencode($token));
        }

        $requested = true;
    }
}

$page_title = 'Forgot Password';
$body_class = 'public-body';
require __DIR__ . '/includes/header.php';
?>
<div class="public-page">
    <nav class="public-nav">
        <div class="container d-flex align-items-center justify-content-between gap-3">
            <a class="public-brand" href="<?php echo base_url('home.php'); ?>">
                <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
                <span><span class="brand-title">T-SIS</span><span class="brand-sub">Tenacity Skills Training Institute</span></span>
            </a>
            <button class="btn btn-outline-light d-md-none public-nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
            <div class="collapse d-md-flex public-nav-links" id="publicNav">
                <a href="<?php echo base_url('home.php'); ?>">Home</a>
                <a href="<?php echo base_url('about.php'); ?>">About Us</a>
                <a href="<?php echo base_url('index.php'); ?>">Login</a>
                <a href="<?php echo base_url('register.php'); ?>" class="btn btn-sm btn-light text-primary fw-semibold px-3">Register</a>
            </div>
        </div>
    </nav>

    <section class="public-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-7 col-lg-5">
                    <div class="content-card">
                        <div class="card-body p-4 p-md-5">
                            <div class="mb-4 text-center">
                                <div class="feature-icon icon-blue mx-auto mb-3"><i class="bi bi-shield-lock"></i></div>
                                <h1 class="h3 mb-1" style="color:var(--navy);font-weight:700;">Forgot Password</h1>
                                <p class="text-muted mb-0">Enter your registered email address to receive a secure password reset link.</p>
                            </div>

                            <?php if ($error): ?>
                                <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo sanitize($error); ?></div>
                            <?php endif; ?>

                            <?php if ($requested): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                    If an active account matches that email address, a secure password reset link has been generated.
                                </div>
                                <?php if ($reset_link): ?>
                                    <div class="alert alert-warning">
                                        <div class="fw-semibold mb-1"><i class="bi bi-info-circle-fill me-1"></i>Email delivery is not configured on this server.</div>
                                        <div class="small mb-2">Use this secure reset link instead. It expires in 1 hour and can be used once.</div>
                                        <a href="<?php echo sanitize($reset_link); ?>" class="btn btn-sm btn-primary">Reset Password</a>
                                        <div class="small text-muted mt-2 text-break"><?php echo sanitize($reset_link); ?></div>
                                    </div>
                                <?php endif; ?>
                                <div class="d-grid gap-2">
                                    <a href="<?php echo base_url('index.php'); ?>" class="btn btn-outline-primary">Back to Login</a>
                                </div>
                            <?php else: ?>
                                <form method="post" action="<?php echo base_url('forgot_password.php'); ?>" novalidate>
                                    <div class="mb-3">
                                        <label for="email" class="form-label required">Registered Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" required autocomplete="email" value="<?php echo sanitize($email); ?>" placeholder="you@example.com">
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary"><i class="bi bi-envelope me-1"></i>Request Password Reset</button>
                                        <a href="<?php echo base_url('index.php'); ?>" class="btn btn-outline-secondary">Back to Login</a>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="public-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
            <div>&copy; <?php echo date('Y'); ?> Tenacity Skills Training Institute and Assessment Center, Inc.</div>
            <div class="d-flex gap-3"><a href="<?php echo base_url('home.php'); ?>">Home</a><a href="<?php echo base_url('about.php'); ?>">About Us</a><a href="<?php echo base_url('index.php'); ?>">Login</a></div>
        </div>
    </footer>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
