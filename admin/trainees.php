<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/trash.php';
require_role(['admin']);


// Move the trainee and related records to Trash
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    if (trash_soft_delete($conn, 'trainees', $id)) set_flash('flash_success', 'Trainee record moved to Trash.');
    else set_flash('flash_error', 'Unable to delete trainee record.');
    redirect('admin/trainees.php');
}

$add_errors = [];
$show_add_form = isset($_GET['add']) && $_GET['add'] === '1';
$add_trainee = [
    'user_id'=>'','trainee_code'=>'','first_name'=>'','last_name'=>'','middle_name'=>'',
    'email'=>'','phone'=>'','address'=>'','birth_date'=>'','gender'=>'','status'=>'active'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_trainee'])) {
    $show_add_form = true;
    $add_trainee['user_id'] = $_POST['user_id'] !== '' ? (int)$_POST['user_id'] : null;
    $add_trainee['trainee_code'] = trim($_POST['trainee_code'] ?? '');
    $add_trainee['first_name'] = trim($_POST['first_name'] ?? '');
    $add_trainee['last_name'] = trim($_POST['last_name'] ?? '');
    $add_trainee['middle_name'] = trim($_POST['middle_name'] ?? '');
    $add_trainee['email'] = trim($_POST['email'] ?? '');
    $add_trainee['phone'] = trim($_POST['phone'] ?? '');
    $add_trainee['address'] = trim($_POST['address'] ?? '');
    $add_trainee['birth_date'] = trim($_POST['birth_date'] ?? '');
    $add_trainee['gender'] = trim($_POST['gender'] ?? '');
    $add_trainee['status'] = trim($_POST['status'] ?? 'active');

    if ($add_trainee['trainee_code'] === '') $add_errors[] = 'Trainee code is required.';
    if ($add_trainee['first_name'] === '') $add_errors[] = 'First name is required.';
    if ($add_trainee['last_name'] === '') $add_errors[] = 'Last name is required.';
    if ($add_trainee['email'] !== '' && !filter_var($add_trainee['email'], FILTER_VALIDATE_EMAIL)) $add_errors[] = 'Invalid email address.';
    if (!in_array($add_trainee['status'], ['active','inactive'], true)) $add_errors[] = 'Invalid status.';
    if ($add_trainee['gender'] !== '' && !in_array($add_trainee['gender'], ['Male','Female','Other'], true)) $add_errors[] = 'Invalid gender.';

    $sql = 'SELECT id, deleted_at FROM trainees WHERE trainee_code = ?';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $add_trainee['trainee_code']);
    $stmt->execute();
    $code_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($code_row) {
        $add_errors[] = !empty($code_row['deleted_at'])
            ? 'Trainee code belongs to a record in Trash. Restore or permanently delete it first.'
            : 'Trainee code already exists.';
    }

    if (empty($add_errors)) {
        $uid = $add_trainee['user_id'] ?: null;
        $bd = $add_trainee['birth_date'] ?: null;
        $gender = $add_trainee['gender'] ?: null;
        $middle = $add_trainee['middle_name'] ?: null;
        $email = $add_trainee['email'] ?: null;
        $phone = $add_trainee['phone'] ?: null;
        $addr = $add_trainee['address'] ?: null;
        $stmt = $conn->prepare('INSERT INTO trainees (user_id, trainee_code, first_name, last_name, middle_name, email, phone, address, birth_date, gender, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->bind_param('issssssssss', $uid, $add_trainee['trainee_code'], $add_trainee['first_name'], $add_trainee['last_name'], $middle, $email, $phone, $addr, $bd, $gender, $add_trainee['status']);
        $ok = $stmt->execute();
        $stmt->close();
        if ($ok) { set_flash('flash_success', 'Trainee record added.'); redirect('admin/trainees.php'); }
        $add_errors[] = 'Failed to add trainee record.';
    }
}

$student_users = $conn->query("SELECT u.id, u.first_name, u.last_name, u.email FROM users u WHERE u.role='student' AND u.status='active' AND NOT EXISTS (SELECT 1 FROM trainees t WHERE t.user_id=u.id) ORDER BY u.last_name, u.first_name");

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $conn->prepare("SELECT t.*, u.email AS account_email FROM trainees t LEFT JOIN users u ON t.user_id = u.id WHERE t.deleted_at IS NULL AND (t.trainee_code LIKE ? OR t.first_name LIKE ? OR t.last_name LIKE ? OR t.email LIKE ?) ORDER BY t.created_at DESC");
    $stmt->bind_param('ssss', $like, $like, $like, $like);
    $stmt->execute();
    $trainees = $stmt->get_result();
} else {
    $trainees = $conn->query("SELECT t.*, u.email AS account_email FROM trainees t LEFT JOIN users u ON t.user_id = u.id WHERE t.deleted_at IS NULL ORDER BY t.created_at DESC");
}

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div>
        <h2>Trainee Records</h2>
        <p>Add, view, update, and manage trainee information.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <button type="button" class="btn btn-primary" id="toggleAddTrainee"><i class="bi bi-person-plus me-1"></i>Add Trainee</button>
    </div>
</div>

<div class="content-card mb-3" id="addTraineeCard" style="<?php echo $show_add_form ? '' : 'display:none;'; ?>">
    <div class="card-header">
        <h3>Add Trainee</h3>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="cancelAddTraineeTop"><i class="bi bi-x-lg me-1"></i>Close</button>
    </div>
    <div class="card-body">
        <?php if ($add_errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($add_errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
        <form method="post" action="<?php echo base_url('admin/trainees.php'); ?>">
            <input type="hidden" name="save_trainee" value="1">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label required">Trainee Code</label><input type="text" name="trainee_code" class="form-control" required value="<?php echo sanitize($add_trainee['trainee_code']); ?>"></div>
                <div class="col-md-4"><label class="form-label required">First Name</label><input type="text" name="first_name" class="form-control" required value="<?php echo sanitize($add_trainee['first_name']); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Last Name</label><input type="text" name="last_name" class="form-control" required value="<?php echo sanitize($add_trainee['last_name']); ?>"></div>
                <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" value="<?php echo sanitize($add_trainee['middle_name'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo sanitize($add_trainee['email'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?php echo sanitize($add_trainee['phone'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Birth Date</label><input type="date" name="birth_date" class="form-control" value="<?php echo sanitize($add_trainee['birth_date'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Gender</label>
                    <select name="gender" class="form-select"><option value="">Select...</option><?php foreach(['Male','Female','Other'] as $g): ?><option value="<?php echo $g; ?>" <?php echo ($add_trainee['gender']===$g)?'selected':''; ?>><?php echo $g; ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-4"><label class="form-label required">Status</label>
                    <select name="status" class="form-select" required><?php foreach(['active','inactive'] as $s): ?><option value="<?php echo $s; ?>" <?php echo ($add_trainee['status']===$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-8"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?php echo sanitize($add_trainee['address'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Link Student Account</label>
                    <select name="user_id" class="form-select"><option value="">None</option>
                        <?php if ($student_users) { $student_users->data_seek(0); while ($u = $student_users->fetch_assoc()): ?>
                            <option value="<?php echo (int)$u['id']; ?>" <?php echo ((string)$add_trainee['user_id']===(string)$u['id'])?'selected':''; ?>><?php echo sanitize($u['last_name'].', '.$u['first_name'].' ('.$u['email'].')'); ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Trainee</button>
                <button type="button" class="btn btn-outline-secondary" id="cancelAddTrainee">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header">
        <h3>All Trainees</h3>
        <form method="get" action="<?php echo base_url('admin/trainees.php'); ?>" class="d-flex gap-2 align-items-center">
            <div class="input-group input-group-sm" style="max-width: 320px;">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="search" name="q" class="form-control" placeholder="Search trainees..." value="<?php echo sanitize($search); ?>" aria-label="Search trainees">
            </div>
            <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?php echo base_url('admin/trainees.php'); ?>" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if ($trainees && $trainees->num_rows > 0): while ($t = $trainees->fetch_assoc()): ?>
                <tr>
                    <td class="fw-semibold"><?php echo sanitize($t['trainee_code']); ?></td>
                    <td><?php echo sanitize($t['first_name'] . ' ' . $t['last_name']); ?></td>
                    <td><?php echo sanitize($t['email'] ?: $t['account_email'] ?: '—'); ?></td>
                    <td><?php echo sanitize($t['phone'] ?: '—'); ?></td>
                    <td><span class="badge badge-status bg-<?php echo sanitize($t['status']); ?>"><?php echo sanitize($t['status']); ?></span></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary btn-action" href="<?php echo base_url('admin/trainee_form.php?id=' . (int)$t['id']); ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Move this trainee and related enrollments/records to Trash?');">
                            <input type="hidden" name="delete_id" value="<?php echo (int)$t['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-action" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="6" class="empty-state"><i class="bi bi-people"></i>No trainee records found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var card = document.getElementById('addTraineeCard');
    var toggle = document.getElementById('toggleAddTrainee');
    var cancel = document.getElementById('cancelAddTrainee');
    var cancelTop = document.getElementById('cancelAddTraineeTop');
    function showForm() { card.style.display = ''; card.scrollIntoView({behavior:'smooth', block:'start'}); }
    function hideForm() { card.style.display = 'none'; }
    if (toggle) toggle.addEventListener('click', function(){ card.style.display === 'none' ? showForm() : hideForm(); });
    if (cancel) cancel.addEventListener('click', hideForm);
    if (cancelTop) cancelTop.addEventListener('click', hideForm);
});
</script>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
