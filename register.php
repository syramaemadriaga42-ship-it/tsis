<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') redirect('admin/dashboard.php');
    if ($role === 'trainer') redirect('trainer/dashboard.php');
    if ($role === 'student') redirect('student/dashboard.php');
}

$errors = [];
$form = [
    'first_name' => '',
    'last_name' => '',
    'middle_name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'birth_date' => '',
    'gender' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $k => $_) {
        $form[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($form['first_name'] === '') $errors[] = 'First name is required.';
    if ($form['last_name'] === '') $errors[] = 'Last name is required.';
    if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($form['gender'] !== '' && !in_array($form['gender'], ['Male', 'Female', 'Other'], true)) $errors[] = 'Invalid gender selected.';
    if ($form['birth_date'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $form['birth_date']);
        if (!$d || $d->format('Y-m-d') !== $form['birth_date']) $errors[] = 'Invalid birth date.';
    }
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id, deleted_at FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $form['email']);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existing) {
            $errors[] = !empty($existing['deleted_at'])
                ? 'This email address belongs to an account in Trash. Please contact the administrator.'
                : 'An account with this email address already exists. Please log in or use Forgot Password.';
        }
    }

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'student';
            $status = 'active';
            $stmt = $conn->prepare('INSERT INTO users (role, first_name, last_name, email, password_hash, status) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $role, $form['first_name'], $form['last_name'], $form['email'], $hash, $status);
            $stmt->execute();
            $user_id = (int)$conn->insert_id;
            $stmt->close();

            // Generate a unique trainee code.
            $trainee_code = '';
            for ($i = 0; $i < 20; $i++) {
                $candidate = 'TRN-' . str_pad((string)random_int(1, 999999), 6, '0', STR_PAD_LEFT);
                $check = $conn->prepare('SELECT id FROM trainees WHERE trainee_code = ? LIMIT 1');
                $check->bind_param('s', $candidate);
                $check->execute();
                $exists = $check->get_result()->fetch_assoc();
                $check->close();
                if (!$exists) { $trainee_code = $candidate; break; }
            }
            if ($trainee_code === '') {
                throw new RuntimeException('Unable to generate a trainee code.');
            }

            $middle = $form['middle_name'] !== '' ? $form['middle_name'] : null;
            $email = $form['email'];
            $phone = $form['phone'] !== '' ? $form['phone'] : null;
            $address = $form['address'] !== '' ? $form['address'] : null;
            $birth = $form['birth_date'] !== '' ? $form['birth_date'] : null;
            $gender = $form['gender'] !== '' ? $form['gender'] : null;
            $tstatus = 'active';

            $stmt = $conn->prepare('INSERT INTO trainees (user_id, trainee_code, first_name, last_name, middle_name, email, phone, address, birth_date, gender, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('issssssssss', $user_id, $trainee_code, $form['first_name'], $form['last_name'], $middle, $email, $phone, $address, $birth, $gender, $tstatus);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            set_flash('flash_success', 'Registration successful. You can now log in using your email and password.');
            redirect('index.php');
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Registration failed: ' . $e->getMessage());
            $errors[] = 'Unable to complete registration at this time. Please try again.';
        }
    }
}

$page_title = 'Register';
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
                <a href="<?php echo base_url('register.php'); ?>" class="active btn btn-sm btn-light text-primary fw-semibold px-3">Register</a>
            </div>
        </div>
    </nav>

    <section class="public-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="content-card">
                        <div class="card-body p-4 p-md-5">
                            <div class="mb-4">
                                <p class="eyebrow text-primary mb-1">Student/Trainee Registration</p>
                                <h1 class="h3 mb-1" style="color:var(--navy);font-weight:700;">Create an Account</h1>
                                <p class="text-muted mb-0">Register to access your trainee dashboard, training programs, attendance, and assessment records.</p>
                            </div>

                            <?php if ($errors): ?>
                                <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?php echo sanitize($e); ?></li><?php endforeach; ?></ul></div>
                            <?php endif; ?>

                            <form method="post" action="<?php echo base_url('register.php'); ?>" novalidate>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label required" for="first_name">First Name</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" required value="<?php echo sanitize($form['first_name']); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="middle_name">Middle Name</label>
                                        <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?php echo sanitize($form['middle_name']); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label required" for="last_name">Last Name</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" required value="<?php echo sanitize($form['last_name']); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="email">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" required autocomplete="email" value="<?php echo sanitize($form['email']); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="phone">Phone Number</label>
                                        <input type="text" class="form-control" id="phone" name="phone" value="<?php echo sanitize($form['phone']); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="birth_date">Birth Date</label>
                                        <input type="date" class="form-control" id="birth_date" name="birth_date" value="<?php echo sanitize($form['birth_date']); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="gender">Gender</label>
                                        <select class="form-select" id="gender" name="gender">
                                            <option value="">Select gender</option>
                                            <?php foreach (['Male','Female','Other'] as $g): ?>
                                                <option value="<?php echo $g; ?>" <?php echo $form['gender'] === $g ? 'selected' : ''; ?>><?php echo $g; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="address">Address</label>
                                        <input type="text" class="form-control" id="address" name="address" value="<?php echo sanitize($form['address']); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="password">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                                        <div class="form-text">At least 8 characters.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="confirm_password">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-4">
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Create Account</button>
                                    <a href="<?php echo base_url('index.php'); ?>" class="btn btn-outline-secondary">Back to Login</a>
                                </div>
                            </form>

                            <hr class="my-4">
                            <p class="mb-0 small text-muted">Already have an account? <a href="<?php echo base_url('index.php'); ?>">Sign in here</a>.</p>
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
