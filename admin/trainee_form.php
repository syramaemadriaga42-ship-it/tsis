<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editing = $id > 0;


$trainee = [
    'user_id'=>'','trainee_code'=>'','first_name'=>'','last_name'=>'','middle_name'=>'',
    'email'=>'','phone'=>'','address'=>'','birth_date'=>'','gender'=>'','status'=>'active'
];

if ($editing) {
    $stmt = $conn->prepare('SELECT * FROM trainees WHERE id = ? AND deleted_at IS NULL');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    if (!$row) { set_flash('flash_error', 'Trainee not found.'); redirect('admin/trainees.php'); }
    $trainee = $row;
}

// Student users for optional linking (users with role student not linked, or currently linked)
$student_users = $conn->query("SELECT u.id, u.first_name, u.last_name, u.email FROM users u WHERE u.role='student' AND u.status='active' AND (NOT EXISTS (SELECT 1 FROM trainees t WHERE t.user_id=u.id)" . ($editing && $trainee['user_id'] ? " OR u.id=" . (int)$trainee['user_id'] : "") . ") ORDER BY u.last_name, u.first_name");

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trainee['user_id'] = $_POST['user_id'] !== '' ? (int)$_POST['user_id'] : null;
    $trainee['trainee_code'] = trim($_POST['trainee_code'] ?? '');
    $trainee['first_name'] = trim($_POST['first_name'] ?? '');
    $trainee['last_name'] = trim($_POST['last_name'] ?? '');
    $trainee['middle_name'] = trim($_POST['middle_name'] ?? '');
    $trainee['email'] = trim($_POST['email'] ?? '');
    $trainee['phone'] = trim($_POST['phone'] ?? '');
    $trainee['address'] = trim($_POST['address'] ?? '');
    $trainee['birth_date'] = trim($_POST['birth_date'] ?? '');
    $trainee['gender'] = trim($_POST['gender'] ?? '');
    $trainee['status'] = trim($_POST['status'] ?? 'active');

    if ($trainee['trainee_code'] === '') $errors[] = 'Trainee code is required.';
    if ($trainee['first_name'] === '') $errors[] = 'First name is required.';
    if ($trainee['last_name'] === '') $errors[] = 'Last name is required.';
    if ($trainee['email'] !== '' && !filter_var($trainee['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (!in_array($trainee['status'], ['active','inactive'], true)) $errors[] = 'Invalid status.';
    if ($trainee['gender'] !== '' && !in_array($trainee['gender'], ['Male','Female','Other'], true)) $errors[] = 'Invalid gender.';

    // Unique trainee code (trashed records still reserve their code)
    $sql = 'SELECT id, deleted_at FROM trainees WHERE trainee_code = ?' . ($editing ? ' AND id != ?' : '');
    $stmt = $conn->prepare($sql);
    if ($editing) $stmt->bind_param('si', $trainee['trainee_code'], $id);
    else $stmt->bind_param('s', $trainee['trainee_code']);
    $stmt->execute();
    $code_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($code_row) {
        $errors[] = !empty($code_row['deleted_at'])
            ? 'Trainee code belongs to a record in Trash. Restore or permanently delete it first.'
            : 'Trainee code already exists.';
    }

    if (empty($errors)) {
        $uid = $trainee['user_id'] ?: null;
        $bd = $trainee['birth_date'] ?: null;
        $gender = $trainee['gender'] ?: null;
        $middle = $trainee['middle_name'] ?: null;
        $email = $trainee['email'] ?: null;
        $phone = $trainee['phone'] ?: null;
        $addr = $trainee['address'] ?: null;
        if ($editing) {
            $stmt = $conn->prepare('UPDATE trainees SET user_id=?, trainee_code=?, first_name=?, last_name=?, middle_name=?, email=?, phone=?, address=?, birth_date=?, gender=?, status=? WHERE id=?');
            $stmt->bind_param('issssssssssi', $uid, $trainee['trainee_code'], $trainee['first_name'], $trainee['last_name'], $middle, $email, $phone, $addr, $bd, $gender, $trainee['status'], $id);
            $ok = $stmt->execute();
            $stmt->close();
            if ($ok) { set_flash('flash_success', 'Trainee record updated.'); redirect('admin/trainees.php'); }
            $errors[] = 'Failed to update trainee record.';
        } else {
            $stmt = $conn->prepare('INSERT INTO trainees (user_id, trainee_code, first_name, last_name, middle_name, email, phone, address, birth_date, gender, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->bind_param('issssssssss', $uid, $trainee['trainee_code'], $trainee['first_name'], $trainee['last_name'], $middle, $email, $phone, $addr, $bd, $gender, $trainee['status']);
            $ok = $stmt->execute();
            $stmt->close();
            if ($ok) { set_flash('flash_success', 'Trainee record added.'); redirect('admin/trainees.php'); }
            $errors[] = 'Failed to add trainee record.';
        }
    }
}

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div>
        <h2><?php echo $editing ? 'Edit Trainee' : 'Add Trainee'; ?></h2>
        <p><?php echo $editing ? 'Update trainee information.' : 'Create a new trainee record.'; ?></p>
    </div>
    <a href="<?php echo base_url('admin/trainees.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<div class="content-card">
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
        <form method="post">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label required">Trainee Code</label><input type="text" name="trainee_code" class="form-control" required value="<?php echo sanitize($trainee['trainee_code']); ?>"></div>
                <div class="col-md-4"><label class="form-label required">First Name</label><input type="text" name="first_name" class="form-control" required value="<?php echo sanitize($trainee['first_name']); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Last Name</label><input type="text" name="last_name" class="form-control" required value="<?php echo sanitize($trainee['last_name']); ?>"></div>
                <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" value="<?php echo sanitize($trainee['middle_name'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo sanitize($trainee['email'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?php echo sanitize($trainee['phone'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Birth Date</label><input type="date" name="birth_date" class="form-control" value="<?php echo sanitize($trainee['birth_date'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Gender</label>
                    <select name="gender" class="form-select"><option value="">Select...</option><?php foreach(['Male','Female','Other'] as $g): ?><option value="<?php echo $g; ?>" <?php echo ($trainee['gender']===$g)?'selected':''; ?>><?php echo $g; ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-4"><label class="form-label required">Status</label>
                    <select name="status" class="form-select" required><?php foreach(['active','inactive'] as $s): ?><option value="<?php echo $s; ?>" <?php echo ($trainee['status']===$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-8"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?php echo sanitize($trainee['address'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Link Student Account</label>
                    <select name="user_id" class="form-select"><option value="">None</option>
                        <?php if ($student_users) while ($u = $student_users->fetch_assoc()): ?>
                            <option value="<?php echo (int)$u['id']; ?>" <?php echo ((string)$trainee['user_id']===(string)$u['id'])?'selected':''; ?>><?php echo sanitize($u['last_name'].', '.$u['first_name'].' ('.$u['email'].')'); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?php echo $editing ? 'Update Trainee' : 'Save Trainee'; ?></button>
                <a href="<?php echo base_url('admin/trainees.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
