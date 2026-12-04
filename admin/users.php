<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/trash.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    if ($del_id === (int)$_SESSION['user_id']) {
        set_flash('flash_error', 'You cannot delete your own account.');
    } else {
        if (trash_soft_delete($conn, 'users', $del_id)) set_flash('flash_success', 'User account moved to Trash.');
        else set_flash('flash_error', 'Unable to delete user account.');
    }
    redirect('admin/users.php');
}

$errors = [];
$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT id, role, first_name, last_name, email, status FROM users WHERE id=? AND deleted_at IS NULL');
    $stmt->bind_param('i', $eid); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $uid = (int)($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? '';
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $password = $_POST['password'] ?? '';

    if ($first === '' || $last === '' || $email === '') $errors[] = 'First name, last name, and email are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (!in_array($role, ['admin','trainer','student'], true)) $errors[] = 'Invalid role.';
    if (!in_array($status, ['active','inactive'], true)) $errors[] = 'Invalid status.';
    if (!$uid && strlen($password) < 8) $errors[] = 'Password must be at least 8 characters for new accounts.';
    if ($uid && $password !== '' && strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';

    if (empty($errors)) {
        $sql = 'SELECT id, deleted_at FROM users WHERE email=?' . ($uid ? ' AND id!=?' : '');
        $stmt = $conn->prepare($sql);
        if ($uid) $stmt->bind_param('si', $email, $uid); else $stmt->bind_param('s', $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existing) {
            $errors[] = !empty($existing['deleted_at'])
                ? 'Email address belongs to an account in Trash. Restore or permanently delete it first.'
                : 'Email address is already in use.';
        }
    }

    if (empty($errors)) {
        if ($uid) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE users SET role=?, first_name=?, last_name=?, email=?, password_hash=?, status=? WHERE id=?');
                $stmt->bind_param('ssssssi', $role, $first, $last, $email, $hash, $status, $uid);
            } else {
                $stmt = $conn->prepare('UPDATE users SET role=?, first_name=?, last_name=?, email=?, status=? WHERE id=?');
                $stmt->bind_param('sssssi', $role, $first, $last, $email, $status, $uid);
            }
            $ok = $stmt->execute(); $stmt->close();
            if ($ok) { set_flash('flash_success', 'User account updated.'); redirect('admin/users.php'); }
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (role, first_name, last_name, email, password_hash, status) VALUES (?,?,?,?,?,?)');
            $stmt->bind_param('ssssss', $role, $first, $last, $email, $hash, $status);
            $ok = $stmt->execute(); $stmt->close();
            if ($ok) { set_flash('flash_success', 'User account created.'); redirect('admin/users.php'); }
        }
        $errors[] = 'Failed to save user account.';
    }
    $edit = ['id'=>$uid,'role'=>$role,'first_name'=>$first,'last_name'=>$last,'email'=>$email,'status'=>$status];
}

$users = $conn->query("SELECT id, role, first_name, last_name, email, status, created_at FROM users WHERE deleted_at IS NULL ORDER BY role, last_name, first_name");
require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div><h2>User Account Management</h2><p>Create, update, and assign roles to system users.</p></div>
    <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="content-card">
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="save_user" value="1">
            <input type="hidden" name="user_id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label required">Role</label><select name="role" class="form-select" required><?php foreach(['admin'=>'Administrator','trainer'=>'Teacher/Trainer','student'=>'Student/Trainee'] as $k=>$v): ?><option value="<?php echo $k; ?>" <?php echo (($edit['role']??'')===$k)?'selected':''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label class="form-label required">First Name</label><input type="text" name="first_name" class="form-control" required value="<?php echo sanitize($edit['first_name'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Last Name</label><input type="text" name="last_name" class="form-control" required value="<?php echo sanitize($edit['last_name'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Email</label><input type="email" name="email" class="form-control" required value="<?php echo sanitize($edit['email'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label <?php echo $edit ? '' : 'required'; ?>">Password <?php echo $edit ? '<span class="text-muted fw-normal">(leave blank to keep)</span>' : ''; ?></label><input type="password" name="password" class="form-control" <?php echo $edit ? '' : 'required'; ?> minlength="8"></div>
                <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['active','inactive'] as $s): ?><option value="<?php echo $s; ?>" <?php echo (($edit['status']??'active')===$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?php echo $edit ? 'Update User' : 'Save User'; ?></button>
                <a href="<?php echo base_url('admin/users.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header"><h3>All Accounts</h3></div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php if ($users && $users->num_rows): while ($u = $users->fetch_assoc()): ?>
            <tr>
                <td class="fw-semibold"><?php echo sanitize($u['first_name'].' '.$u['last_name']); ?></td>
                <td><?php echo sanitize($u['email']); ?></td>
                <td><span class="role-badge role-<?php echo sanitize($u['role']); ?>"><?php echo strtoupper(sanitize($u['role'])); ?></span></td>
                <td><span class="badge badge-status bg-<?php echo sanitize($u['status']); ?>"><?php echo sanitize($u['status']); ?></span></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary btn-action" href="<?php echo base_url('admin/users.php?edit='.(int)$u['id']); ?>"><i class="bi bi-pencil"></i></a>
                    <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Move this user account to Trash?');"><input type="hidden" name="delete_id" value="<?php echo (int)$u['id']; ?>"><button class="btn btn-sm btn-outline-danger btn-action"><i class="bi bi-trash"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="5" class="empty-state"><i class="bi bi-person-gear"></i>No users found.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
