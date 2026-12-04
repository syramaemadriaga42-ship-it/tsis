<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'trainer') redirect('trainer/dashboard.php');
    if ($role === 'student') redirect('student/dashboard.php');
}

$page_title = 'Home';
$body_class = 'public-body';
require __DIR__ . '/includes/header.php';
?>
<div class="public-page">
    <nav class="public-nav">
        <div class="container d-flex align-items-center justify-content-between gap-3">
            <a class="public-brand" href="<?php echo base_url('home.php'); ?>">
                <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
                <span>
                    <span class="brand-title">T-SIS</span>
                    <span class="brand-sub">Tenacity Skills Training Institute</span>
                </span>
            </a>
            <button class="btn btn-outline-light d-md-none public-nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
            <div class="collapse d-md-flex public-nav-links" id="publicNav">
                <a href="<?php echo base_url('home.php'); ?>" class="active">Home</a>
                <a href="<?php echo base_url('about.php'); ?>">About Us</a>
                <a href="<?php echo base_url('index.php'); ?>">Login</a>
                <a href="<?php echo base_url('register.php'); ?>" class="btn btn-sm btn-light text-primary fw-semibold px-3">Register</a>
            </div>
        </div>
    </nav>

    <section class="public-hero">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <p class="eyebrow">Tenacity Student Information System</p>
                    <h1>Organizing Student Records, Simplifying Training Management.</h1>
                    <p class="lead">A web-based system for Tenacity Skills Training Institute and Assessment Center, Inc. that helps manage trainee information, training programs, enrollment, attendance, and assessment records.</p>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a href="<?php echo base_url('index.php'); ?>" class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a>
                        <a href="<?php echo base_url('register.php'); ?>" class="btn btn-outline-primary btn-lg"><i class="bi bi-person-plus me-1"></i>Create an Account</a>
                        <a href="<?php echo base_url('about.php'); ?>" class="btn btn-link btn-lg text-decoration-none">Learn more <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="public-hero-card">
                        <div class="hero-icon"><i class="bi bi-mortarboard-fill"></i></div>
                        <h2>Secure Role-Based Access</h2>
                        <p class="mb-3 text-muted">Designed for Students/Trainees, Teachers/Trainers, and Registrar/Administrators.</p>
                        <ul class="hero-list">
                            <li><i class="bi bi-check-circle-fill"></i> Manage trainee records</li>
                            <li><i class="bi bi-check-circle-fill"></i> Track enrollment and training programs</li>
                            <li><i class="bi bi-check-circle-fill"></i> Monitor attendance and assessments</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="public-section">
        <div class="container">
            <div class="section-heading text-center">
                <h2>Built for Training Management</h2>
                <p>T-SIS supports the core processes of the institute in one organized system.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon icon-blue"><i class="bi bi-people"></i></div>
                        <h3>Trainee Records</h3>
                        <p>Keep trainee information organized and accessible to authorized users.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon icon-green"><i class="bi bi-journal-bookmark"></i></div>
                        <h3>Training &amp; Enrollment</h3>
                        <p>Manage training programs and monitor enrollment status efficiently.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon icon-gold"><i class="bi bi-clipboard-data"></i></div>
                        <h3>Attendance &amp; Assessment</h3>
                        <p>Record attendance and assessment results with accurate, role-based access.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="public-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
            <div>&copy; <?php echo date('Y'); ?> Tenacity Skills Training Institute and Assessment Center, Inc.</div>
            <div class="d-flex gap-3">
                <a href="<?php echo base_url('about.php'); ?>">About Us</a>
                <a href="<?php echo base_url('index.php'); ?>">Login</a>
                <a href="<?php echo base_url('register.php'); ?>">Register</a>
            </div>
        </div>
    </footer>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
