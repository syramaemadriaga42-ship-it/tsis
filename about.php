<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'trainer') redirect('trainer/dashboard.php');
    if ($role === 'student') redirect('student/dashboard.php');
}

$page_title = 'About Us';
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
                <a href="<?php echo base_url('home.php'); ?>">Home</a>
                <a href="<?php echo base_url('about.php'); ?>" class="active">About Us</a>
                <a href="<?php echo base_url('index.php'); ?>">Login</a>
                <a href="<?php echo base_url('register.php'); ?>" class="btn btn-sm btn-light text-primary fw-semibold px-3">Register</a>
            </div>
        </div>
    </nav>

    <section class="page-hero">
        <div class="container">
            <p class="eyebrow">About Us</p>
            <h1>Tenacity Skills Training Institute and Assessment Center, Inc.</h1>
            <p class="lead">Learn about the institution and the Tenacity Student Information System (T-SIS).</p>
        </div>
    </section>

    <section class="public-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="content-card h-100">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="section-title"><i class="bi bi-building me-2"></i>About Tenacity</h2>
                            <p class="mb-0">Tenacity Skills Training Institute and Assessment Center, Inc. is a training and assessment institution dedicated to providing skills development and competency assessment. The institute supports learners through structured training programs and organized record management.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="content-card h-100">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="section-title"><i class="bi bi-info-circle me-2"></i>About T-SIS</h2>
                            <p class="mb-0">The Tenacity Student Information System (T-SIS) is a web-based system designed to organize and manage student or trainee information, training programs, enrollment, attendance, and assessment records. It provides a secure, role-based platform for the institute’s daily operations.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mt-1">
                <div class="col-lg-7">
                    <div class="content-card h-100">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="section-title"><i class="bi bi-bullseye me-2"></i>Purpose of the System</h2>
                            <ul class="check-list">
                                <li><i class="bi bi-check2-circle"></i><span>Organize trainee information.</span></li>
                                <li><i class="bi bi-check2-circle"></i><span>Simplify student record management.</span></li>
                                <li><i class="bi bi-check2-circle"></i><span>Provide easier access to training programs.</span></li>
                                <li><i class="bi bi-check2-circle"></i><span>Improve enrollment monitoring.</span></li>
                                <li><i class="bi bi-check2-circle"></i><span>Manage attendance and assessment records.</span></li>
                                <li><i class="bi bi-check2-circle"></i><span>Help administrators maintain accurate information.</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="content-card h-100">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="section-title"><i class="bi bi-people me-2"></i>System Users</h2>
                            <div class="user-role-list">
                                <div class="user-role-item"><span class="role-dot role-admin-dot"></span><div><strong>Student/Trainee</strong><div class="text-muted small">Views profile, programs, enrollment status, attendance, and assessments.</div></div></div>
                                <div class="user-role-item"><span class="role-dot role-trainer-dot"></span><div><strong>Teacher/Trainer</strong><div class="text-muted small">Manages assigned trainee attendance and assessment records.</div></div></div>
                                <div class="user-role-item"><span class="role-dot role-student-dot"></span><div><strong>Registrar/Administrator</strong><div class="text-muted small">Manages records, programs, enrollment, users, and reports.</div></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5">
                <a href="<?php echo base_url('home.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-house me-1"></i>Back to Home</a>
                <a href="<?php echo base_url('index.php'); ?>" class="btn btn-primary ms-2"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a>
            </div>
        </div>
    </section>

    <footer class="public-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
            <div>&copy; <?php echo date('Y'); ?> Tenacity Skills Training Institute and Assessment Center, Inc.</div>
            <div class="d-flex gap-3">
                <a href="<?php echo base_url('home.php'); ?>">Home</a>
                <a href="<?php echo base_url('index.php'); ?>">Login</a>
                <a href="<?php echo base_url('register.php'); ?>">Register</a>
            </div>
        </div>
    </footer>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
