<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/trash.php';
require_role(['trainer']);

$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    $permission = '(recorded_by = ? OR enrollment_id IN (
        SELECT e2.id FROM enrollments e2
        JOIN training_programs p2 ON e2.program_id = p2.id
        WHERE p2.trainer_id = ?
    ))';
    $ok = trash_soft_delete($conn, 'attendance_records', $id, $permission, 'ii', [$uid, $uid]);
    set_flash($ok ? 'flash_success' : 'flash_error', $ok ? 'Attendance record moved to Trash.' : 'Unable to delete record.');
    redirect('trainer/attendance.php');
}

$errors = [];
$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT a.* FROM attendance_records a JOIN enrollments e ON a.enrollment_id=e.id JOIN training_programs p ON e.program_id=p.id WHERE a.id=? AND a.deleted_at IS NULL AND e.deleted_at IS NULL AND p.deleted_at IS NULL AND (p.trainer_id=? OR a.recorded_by=?)');
    $stmt->bind_param('iii', $eid, $uid, $uid); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $aid = (int)($_POST['attendance_id'] ?? 0);
    $enrollment_id = (int)($_POST['enrollment_id'] ?? 0);
    $date = $_POST['attendance_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');
    if (!$enrollment_id || $date === '' || $status === '') $errors[] = 'Enrollment, date, and status are required.';
    if (!in_array($status, ['present','absent','late','excused'], true)) $errors[] = 'Invalid status.';
    if (empty($errors)) {
        $sql = 'SELECT id, deleted_at FROM attendance_records WHERE enrollment_id=? AND attendance_date=?' . ($aid ? ' AND id!=?' : '');
        $stmt = $conn->prepare($sql);
        if ($aid) $stmt->bind_param('isi', $enrollment_id, $date, $aid); else $stmt->bind_param('is', $enrollment_id, $date);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existing) {
            $errors[] = !empty($existing['deleted_at'])
                ? 'Attendance for this trainee/program on this date is in Trash. Restore it or permanently delete it first.'
                : 'Attendance for this trainee/program on this date already exists.';
        }
    }
    if (empty($errors)) {
        if ($aid) {
            $stmt = $conn->prepare('UPDATE attendance_records SET enrollment_id=?, attendance_date=?, status=?, remarks=?, recorded_by=? WHERE id=?');
            $stmt->bind_param('isssii', $enrollment_id, $date, $status, $remarks, $uid, $aid);
        } else {
            $stmt = $conn->prepare('INSERT INTO attendance_records (enrollment_id, attendance_date, status, remarks, recorded_by) VALUES (?,?,?,?,?)');
            $stmt->bind_param('isssi', $enrollment_id, $date, $status, $remarks, $uid);
        }
        $ok = $stmt->execute(); $stmt->close();
        if ($ok) { set_flash('flash_success', $aid ? 'Attendance updated.' : 'Attendance recorded.'); redirect('trainer/attendance.php'); }
        $errors[] = 'Failed to save attendance.';
    }
    $edit = ['id'=>$aid,'enrollment_id'=>$enrollment_id,'attendance_date'=>$date,'status'=>$status,'remarks'=>$remarks];
}

$enrollments = $conn->query("SELECT e.id, t.trainee_code, t.first_name, t.last_name, p.program_name
    FROM enrollments e JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id
    WHERE e.status='enrolled' AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL
    ORDER BY p.program_name, t.last_name");
$records = $conn->prepare("SELECT a.*, t.first_name, t.last_name, t.trainee_code, p.program_name
    FROM attendance_records a JOIN enrollments e ON a.enrollment_id=e.id JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id
    WHERE a.deleted_at IS NULL AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL
    ORDER BY a.attendance_date DESC, a.created_at DESC LIMIT 100");
$records->execute(); $att = $records->get_result();

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div><h2>Attendance Management</h2><p>Record and update trainee attendance.</p></div>
    <a href="<?php echo base_url('trainer/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="content-card">
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="save_attendance" value="1">
            <input type="hidden" name="attendance_id" value="<?php echo (int)($edit['id']??0); ?>">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label required">Trainee / Program</label><select name="enrollment_id" class="form-select" required><option value="">Select...</option>
                    <?php if ($enrollments) while ($en = $enrollments->fetch_assoc()): ?><option value="<?php echo (int)$en['id']; ?>" <?php echo ((int)($edit['enrollment_id']??0)===(int)$en['id'])?'selected':''; ?>><?php echo sanitize($en['last_name'].', '.$en['first_name'].' - '.$en['program_name']); ?></option><?php endwhile; ?>
                </select></div>
                <div class="col-md-6"><label class="form-label required">Date</label><input type="date" name="attendance_date" class="form-control" required value="<?php echo sanitize($edit['attendance_date'] ?? date('Y-m-d')); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Status</label><select name="status" class="form-select" required><?php foreach(['present','absent','late','excused'] as $s): ?><option value="<?php echo $s; ?>" <?php echo (($edit['status']??'')===$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-8"><label class="form-label">Remarks</label><input type="text" name="remarks" class="form-control" value="<?php echo sanitize($edit['remarks'] ?? ''); ?>"></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?php echo $edit ? 'Update Attendance' : 'Save Attendance'; ?></button>
                <a href="<?php echo base_url('trainer/attendance.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header"><h3>Attendance Records</h3></div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Date</th><th>Trainee</th><th>Program</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php if ($att && $att->num_rows): while ($a = $att->fetch_assoc()): ?>
        <tr><td><?php echo sanitize(date('M d, Y', strtotime($a['attendance_date']))); ?></td><td><?php echo sanitize($a['last_name'].', '.$a['first_name']); ?></td><td><?php echo sanitize($a['program_name']); ?></td><td><span class="badge badge-status bg-<?php echo sanitize($a['status']); ?>"><?php echo sanitize($a['status']); ?></span></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-primary btn-action" href="<?php echo base_url('trainer/attendance.php?edit='.(int)$a['id']); ?>"><i class="bi bi-pencil"></i></a>
        <form method="post" class="d-inline" onsubmit="return confirm('Move this attendance record to Trash?');"><input type="hidden" name="delete_id" value="<?php echo (int)$a['id']; ?>"><button class="btn btn-sm btn-outline-danger btn-action"><i class="bi bi-trash"></i></button></form></td></tr>
        <?php endwhile; else: ?><tr><td colspan="5" class="empty-state"><i class="bi bi-calendar-check"></i>No attendance records.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
