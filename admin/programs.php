<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/trash.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    if (trash_soft_delete($conn, 'training_programs', $id)) set_flash('flash_success', 'Training program moved to Trash.');
    else set_flash('flash_error', 'Unable to delete training program.');
    redirect('admin/programs.php');
}

$errors = [];
$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM training_programs WHERE id=? AND deleted_at IS NULL');
    $stmt->bind_param('i', $eid); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_program'])) {
    $pid = (int)($_POST['program_id'] ?? 0);
    $code = trim($_POST['program_code'] ?? '');
    $name = trim($_POST['program_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $duration = trim($_POST['duration'] ?? '');
    $trainer_id = $_POST['trainer_id'] !== '' ? (int)$_POST['trainer_id'] : null;
    $schedule = trim($_POST['schedule'] ?? '');
    $status = $_POST['status'] ?? 'active';
    if ($code === '' || $name === '') $errors[] = 'Program code and name are required.';
    if (!in_array($status, ['active','inactive'], true)) $errors[] = 'Invalid status.';
    if (empty($errors)) {
        $sql = 'SELECT id, deleted_at FROM training_programs WHERE program_code=?' . ($pid ? ' AND id!=?' : '');
        $stmt = $conn->prepare($sql);
        if ($pid) $stmt->bind_param('si', $code, $pid); else $stmt->bind_param('s', $code);
        $stmt->execute();
        $code_row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($code_row) {
            $errors[] = !empty($code_row['deleted_at'])
                ? 'Program code belongs to a record in Trash. Restore or permanently delete it first.'
                : 'Program code already exists.';
        }
    }
    if (empty($errors)) {
        if ($pid) {
            $stmt = $conn->prepare('UPDATE training_programs SET program_code=?, program_name=?, description=?, duration=?, trainer_id=?, schedule=?, status=? WHERE id=?');
            $stmt->bind_param('ssssissi', $code, $name, $desc, $duration, $trainer_id, $schedule, $status, $pid);
            $ok = $stmt->execute(); $stmt->close();
            if ($ok) { set_flash('flash_success', 'Training program updated.'); redirect('admin/programs.php'); }
        } else {
            $stmt = $conn->prepare('INSERT INTO training_programs (program_code, program_name, description, duration, trainer_id, schedule, status) VALUES (?,?,?,?,?,?,?)');
            $stmt->bind_param('ssssiss', $code, $name, $desc, $duration, $trainer_id, $schedule, $status);
            $ok = $stmt->execute(); $stmt->close();
            if ($ok) { set_flash('flash_success', 'Training program added.'); redirect('admin/programs.php'); }
        }
        $errors[] = 'Failed to save training program.';
    }
    $edit = ['id'=>$pid,'program_code'=>$code,'program_name'=>$name,'description'=>$desc,'duration'=>$duration,'trainer_id'=>$trainer_id,'schedule'=>$schedule,'status'=>$status];
}

$trainers = $conn->query("SELECT id, first_name, last_name FROM users WHERE role='trainer' AND status='active' AND deleted_at IS NULL ORDER BY last_name, first_name");
$programs = $conn->query("SELECT p.*, u.first_name, u.last_name, (SELECT COUNT(*) FROM enrollments e WHERE e.program_id=p.id AND e.deleted_at IS NULL) AS enrolled_count FROM training_programs p LEFT JOIN users u ON p.trainer_id=u.id AND u.deleted_at IS NULL WHERE p.deleted_at IS NULL ORDER BY p.created_at DESC");
require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div><h2>Training Program Management</h2><p>Create and manage training programs.</p></div>
    <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="content-card">
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="save_program" value="1">
            <input type="hidden" name="program_id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label required">Program Code</label><input type="text" name="program_code" class="form-control" required value="<?php echo sanitize($edit['program_code'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Program Name</label><input type="text" name="program_name" class="form-control" required value="<?php echo sanitize($edit['program_name'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Duration</label><input type="text" name="duration" class="form-control" value="<?php echo sanitize($edit['duration'] ?? ''); ?>" placeholder="e.g. 3 Months"></div>
                <div class="col-md-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?php echo sanitize($edit['description'] ?? ''); ?></textarea></div>
                <div class="col-md-4"><label class="form-label">Trainer</label><select name="trainer_id" class="form-select"><option value="">Unassigned</option>
                    <?php if ($trainers) while ($tr = $trainers->fetch_assoc()): ?><option value="<?php echo (int)$tr['id']; ?>" <?php echo ((string)($edit['trainer_id']??'')===(string)$tr['id'])?'selected':''; ?>><?php echo sanitize($tr['last_name'].', '.$tr['first_name']); ?></option><?php endwhile; ?>
                </select></div>
                <div class="col-md-4"><label class="form-label">Schedule</label><input type="text" name="schedule" class="form-control" value="<?php echo sanitize($edit['schedule'] ?? ''); ?>" placeholder="e.g. Mon-Fri 8AM-12PM"></div>
                <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['active','inactive'] as $s): ?><option value="<?php echo $s; ?>" <?php echo (($edit['status']??'active')===$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?php echo $edit ? 'Update Program' : 'Save Program'; ?></button>
                <a href="<?php echo base_url('admin/programs.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header"><h3>All Programs</h3></div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Code</th><th>Program</th><th>Trainer</th><th>Enrolled</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php if ($programs && $programs->num_rows): while ($p = $programs->fetch_assoc()): ?>
            <tr>
                <td class="fw-semibold"><?php echo sanitize($p['program_code']); ?></td>
                <td><div><?php echo sanitize($p['program_name']); ?></div><div class="small text-muted"><?php echo sanitize($p['duration'] ?: '—'); ?></div></td>
                <td><?php echo $p['first_name'] ? sanitize($p['last_name'].', '.$p['first_name']) : '<span class="text-muted">Unassigned</span>'; ?></td>
                <td><?php echo (int)$p['enrolled_count']; ?></td>
                <td><span class="badge badge-status bg-<?php echo sanitize($p['status']); ?>"><?php echo sanitize($p['status']); ?></span></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary btn-action" href="<?php echo base_url('admin/programs.php?edit='.(int)$p['id']); ?>"><i class="bi bi-pencil"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Move this program and its related enrollments/records to Trash?');"><input type="hidden" name="delete_id" value="<?php echo (int)$p['id']; ?>"><button class="btn btn-sm btn-outline-danger btn-action"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="6" class="empty-state"><i class="bi bi-journal-bookmark"></i>No programs found.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
