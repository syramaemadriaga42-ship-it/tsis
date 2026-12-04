<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'trainer') redirect('trainer/dashboard.php');
    if ($role === 'student') redirect('student/dashboard.php');
}

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$valid_reset = null;

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'This password reset link is invalid. Please request a new one.';
} else {
    $token_hash = hash('sha256', $token);
    $stmt = $conn->prepare('SELECT pr.id, pr.user_id, pr.email, pr.expires_at, pr.used_at, u.status, u.deleted_at FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.token_hash = ? LIMIT 1');
    $stmt->bind_param('s', $token_hash);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$reset) {
        $error = 'This password reset link is invalid or has already been used. Please request a new one.';
    } elseif (!empty($reset['used_at'])) {
        $error = 'This password reset link has already been used. Please request a new one.';
    } elseif (strtotime((string)$reset['expires_at']) < time()) {
        $error = 'This password reset link has expired. Please request a new one.';
    } elseif ($reset['status'] !== 'active' || !empty($reset['deleted_at'])) {
        $error = 'This account cannot reset its password right now. Please contact the administrator.';
    } else {
        $valid_reset = $reset;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_reset) {
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $conn->begin_transaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $uid = (int)$valid_reset['user_id'];
            $rid = (int)$valid_reset['id'];

            $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND deleted_at IS NULL');
            $stmt->bind_param('si', $hash, $uid);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
            $stmt->bind_param('i', $rid);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('DELETE FROM password_resets WHERE user_id = ? AND id != ?');
            $stmt->bind_param('ii', $uid, $rid);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            set_flash('flash_success', 'Your password has been reset successfully. Please log in with your new password.');
            redirect('index.php');
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Password reset failed: ' . $e->getMessage());
            $error = 'Unable to reset your password at this time. Please try again.';
        }
    }
}

$page_title = 'Reset Password';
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
                                <div class="feature-icon icon-green mx-auto mb-3"><i class="bi bi-key"></i></div>
                                <h1 class="h3 mb-1" style="color:var(--navy);font-weight:700;">Reset Password</h1>
                                <p class="text-muted mb-0">Create a new password for your account.</p>
                            </div>

                            <?php if ($error): ?>
                                <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo sanitize($error); ?></div>
                            <?php endif; ?>

                            <?php if ($valid_reset): ?>
                                <form method="post" action="<?php echo base_url('reset_password.php'); ?>" novalidate>
                                    <input type="hidden" name="token" value="<?php echo sanitize($token); ?>">
                                    <div class="mb-3">
                                        <label for="password" class="form-label required">New Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                                        <div class="form-text">At least 8 characters.</div>
                                    </div>
                                    <div class="mb-4">
                                        <label for="confirm_password" class="form-label required">Confirm New Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Reset Password</button>
                                        <a href="<?php echo base_url('index.php'); ?>" class="btn btn-outline-secondary">Back to Login</a>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="d-grid gap-2">
                                    <a href="<?php echo base_url('forgot_password.php'); ?>" class="btn btn-primary">Request New Reset Link</a>
                                    <a href="<?php echo base_url('index.php'); ?>" class="btn btn-outline-secondary">Back to Login</a>
                                </div>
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
