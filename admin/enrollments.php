<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/trash.php';
require_role(['admin']);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    if (trash_soft_delete($conn, 'enrollments', $id)) set_flash('flash_success', 'Enrollment moved to Trash.');
    else set_flash('flash_error', 'Unable to remove enrollment.');
    redirect('admin/enrollments.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_enrollment'])) {
    $eid = (int)($_POST['enrollment_id'] ?? 0);
    $trainee_id = (int)($_POST['trainee_id'] ?? 0);
    $program_id = (int)($_POST['program_id'] ?? 0);
    $date = $_POST['enrollment_date'] ?? '';
    $status = $_POST['status'] ?? 'enrolled';
    if (!$trainee_id || !$program_id || $date === '') $errors[] = 'Trainee, program, and enrollment date are required.';
    if (!in_array($status, ['enrolled','completed','dropped'], true)) $errors[] = 'Invalid status.';
    if (empty($errors)) {
        $sql = 'SELECT id, deleted_at FROM enrollments WHERE trainee_id=? AND program_id=?' . ($eid ? ' AND id!=?' : '');
        $stmt = $conn->prepare($sql);
        if ($eid) $stmt->bind_param('iii', $trainee_id, $program_id, $eid); else $stmt->bind_param('ii', $trainee_id, $program_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existing) {
            $errors[] = !empty($existing['deleted_at'])
                ? 'This trainee is already enrolled in the selected program. The enrollment is in Trash; restore it or permanently delete it first.'
                : 'Trainee is already enrolled in this program.';
        }
    }
    if (empty($errors)) {
        if ($eid) {
            $stmt = $conn->prepare('UPDATE enrollments SET trainee_id=?, program_id=?, enrollment_date=?, status=? WHERE id=?');
            $stmt->bind_param('iissi', $trainee_id, $program_id, $date, $status, $eid);
            $ok = $stmt->execute(); $stmt->close();
            if ($ok) { set_flash('flash_success', 'Enrollment updated.'); redirect('admin/enrollments.php'); }
        } else {
            $stmt = $conn->prepare('INSERT INTO enrollments (trainee_id, program_id, enrollment_date, status) VALUES (?,?,?,?)');
            $stmt->bind_param('iiss', $trainee_id, $program_id, $date, $status);
            $ok = $stmt->execute(); $stmt->close();
            if ($ok) { set_flash('flash_success', 'Trainee enrolled successfully.'); redirect('admin/enrollments.php'); }
        }
        $errors[] = 'Failed to save enrollment.';
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM enrollments WHERE id=? AND deleted_at IS NULL'); $stmt->bind_param('i',$eid); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

$trainees = $conn->query("SELECT id, trainee_code, first_name, last_name FROM trainees WHERE status='active' AND deleted_at IS NULL ORDER BY last_name, first_name");
$programs = $conn->query("SELECT id, program_code, program_name FROM training_programs WHERE status='active' AND deleted_at IS NULL ORDER BY program_name");
$enrollments = $conn->query("SELECT e.*, t.trainee_code, t.first_name, t.last_name, p.program_code, p.program_name
    FROM enrollments e JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id
    WHERE e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL
    ORDER BY e.created_at DESC");
require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div><h2>Enrollment Management</h2><p>Register trainees in training programs and manage enrollment status.</p></div>
    <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="content-card">
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="save_enrollment" value="1">
            <input type="hidden" name="enrollment_id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label required">Trainee</label><select name="trainee_id" class="form-select" required><option value="">Select trainee...</option>
                    <?php if ($trainees) while ($t = $trainees->fetch_assoc()): ?><option value="<?php echo (int)$t['id']; ?>" <?php echo ((int)($edit['trainee_id']??0)===(int)$t['id'])?'selected':''; ?>><?php echo sanitize($t['trainee_code'].' - '.$t['last_name'].', '.$t['first_name']); ?></option><?php endwhile; ?>
                </select></div>
                <div class="col-md-6"><label class="form-label required">Program</label><select name="program_id" class="form-select" required><option value="">Select program...</option>
                    <?php if ($programs) while ($p = $programs->fetch_assoc()): ?><option value="<?php echo (int)$p['id']; ?>" <?php echo ((int)($edit['program_id']??0)===(int)$p['id'])?'selected':''; ?>><?php echo sanitize($p['program_code'].' - '.$p['program_name']); ?></option><?php endwhile; ?>
                </select></div>
                <div class="col-md-6"><label class="form-label required">Enrollment Date</label><input type="date" name="enrollment_date" class="form-control" required value="<?php echo sanitize($edit['enrollment_date'] ?? date('Y-m-d')); ?>"></div>
                <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['enrolled','completed','dropped'] as $s): ?><option value="<?php echo $s; ?>" <?php echo (($edit['status']??'enrolled')===$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?php echo $edit ? 'Update Enrollment' : 'Save Enrollment'; ?></button>
                <a href="<?php echo base_url('admin/enrollments.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header"><h3>Enrollment Records</h3></div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Trainee</th><th>Program</th><th>Date</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php if ($enrollments && $enrollments->num_rows): while ($e = $enrollments->fetch_assoc()): ?>
            <tr>
                <td><div class="fw-semibold"><?php echo sanitize($e['last_name'].', '.$e['first_name']); ?></div><div class="small text-muted"><?php echo sanitize($e['trainee_code']); ?></div></td>
                <td><?php echo sanitize($e['program_name']); ?></td>
                <td><?php echo sanitize(date('M d, Y', strtotime($e['enrollment_date']))); ?></td>
                <td><span class="badge badge-status bg-<?php echo sanitize($e['status']); ?>"><?php echo sanitize($e['status']); ?></span></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary btn-action" href="<?php echo base_url('admin/enrollments.php?edit='.(int)$e['id']); ?>"><i class="bi bi-pencil"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Move this enrollment and its related attendance/assessment records to Trash?');"><input type="hidden" name="delete_id" value="<?php echo (int)$e['id']; ?>"><button class="btn btn-sm btn-outline-danger btn-action"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="5" class="empty-state"><i class="bi bi-card-checklist"></i>No enrollments found.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
