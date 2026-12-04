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
    $ok = trash_soft_delete($conn, 'assessment_records', $id, $permission, 'ii', [$uid, $uid]);
    set_flash($ok ? 'flash_success' : 'flash_error', $ok ? 'Assessment record moved to Trash.' : 'Unable to delete record.');
    redirect('trainer/assessments.php');
}

$errors = [];
$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT ar.* FROM assessment_records ar JOIN enrollments e ON ar.enrollment_id=e.id JOIN training_programs p ON e.program_id=p.id WHERE ar.id=? AND ar.deleted_at IS NULL AND e.deleted_at IS NULL AND p.deleted_at IS NULL AND (p.trainer_id=? OR ar.recorded_by=?)');
    $stmt->bind_param('iii', $eid, $uid, $uid); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_assessment'])) {
    $aid = (int)($_POST['assessment_id'] ?? 0);
    $enrollment_id = (int)($_POST['enrollment_id'] ?? 0);
    $title = trim($_POST['assessment_title'] ?? '');
    $date = $_POST['assessment_date'] ?? '';
    $score = $_POST['score'] !== '' ? (float)$_POST['score'] : null;
    $max_score = $_POST['max_score'] !== '' ? (float)$_POST['max_score'] : 100;
    $result = $_POST['result'] ?? 'pending';
    $remarks = trim($_POST['remarks'] ?? '');
    if (!$enrollment_id || $title === '' || $date === '') $errors[] = 'Enrollment, assessment title, and date are required.';
    if (!in_array($result, ['competent','not_yet_competent','pending'], true)) $errors[] = 'Invalid result.';
    if ($max_score <= 0) $errors[] = 'Max score must be greater than 0.';
    if ($score !== null && ($score < 0 || $score > $max_score)) $errors[] = 'Score must be between 0 and max score.';
    if (empty($errors)) {
        if ($aid) {
            $stmt = $conn->prepare('UPDATE assessment_records SET enrollment_id=?, assessment_title=?, assessment_date=?, score=?, max_score=?, result=?, remarks=?, recorded_by=? WHERE id=?');
            $stmt->bind_param('issddssii', $enrollment_id, $title, $date, $score, $max_score, $result, $remarks, $uid, $aid);
        } else {
            $stmt = $conn->prepare('INSERT INTO assessment_records (enrollment_id, assessment_title, assessment_date, score, max_score, result, remarks, recorded_by) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->bind_param('issddssi', $enrollment_id, $title, $date, $score, $max_score, $result, $remarks, $uid);
        }
        $ok = $stmt->execute(); $stmt->close();
        if ($ok) { set_flash('flash_success', $aid ? 'Assessment updated.' : 'Assessment recorded.'); redirect('trainer/assessments.php'); }
        $errors[] = 'Failed to save assessment.';
    }
    $edit = ['id'=>$aid,'enrollment_id'=>$enrollment_id,'assessment_title'=>$title,'assessment_date'=>$date,'score'=>$score,'max_score'=>$max_score,'result'=>$result,'remarks'=>$remarks];
}

$enrollments = $conn->query("SELECT e.id, t.trainee_code, t.first_name, t.last_name, p.program_name
    FROM enrollments e JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id
    WHERE e.status='enrolled' AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL
    ORDER BY p.program_name, t.last_name");
$records = $conn->query("SELECT ar.*, t.first_name, t.last_name, p.program_name
    FROM assessment_records ar JOIN enrollments e ON ar.enrollment_id=e.id JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id
    WHERE ar.deleted_at IS NULL AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL
    ORDER BY ar.assessment_date DESC, ar.created_at DESC LIMIT 100");

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div><h2>Assessment Management</h2><p>Record and manage trainee assessment results.</p></div>
    <a href="<?php echo base_url('trainer/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="content-card">
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.sanitize($e).'</li>'; ?></ul></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="save_assessment" value="1">
            <input type="hidden" name="assessment_id" value="<?php echo (int)($edit['id']??0); ?>">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label required">Trainee / Program</label><select name="enrollment_id" class="form-select" required><option value="">Select...</option>
                    <?php if ($enrollments) while ($en = $enrollments->fetch_assoc()): ?><option value="<?php echo (int)$en['id']; ?>" <?php echo ((int)($edit['enrollment_id']??0)===(int)$en['id'])?'selected':''; ?>><?php echo sanitize($en['last_name'].', '.$en['first_name'].' - '.$en['program_name']); ?></option><?php endwhile; ?>
                </select></div>
                <div class="col-md-6"><label class="form-label required">Assessment Title</label><input type="text" name="assessment_title" class="form-control" required value="<?php echo sanitize($edit['assessment_title'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Date</label><input type="date" name="assessment_date" class="form-control" required value="<?php echo sanitize($edit['assessment_date'] ?? date('Y-m-d')); ?>"></div>
                <div class="col-md-4"><label class="form-label">Score</label><input type="number" step="0.01" min="0" name="score" class="form-control" value="<?php echo sanitize($edit['score'] ?? ''); ?>"></div>
                <div class="col-md-4"><label class="form-label">Max Score</label><input type="number" step="0.01" min="1" name="max_score" class="form-control" value="<?php echo sanitize($edit['max_score'] ?? '100'); ?>"></div>
                <div class="col-md-4"><label class="form-label required">Result</label><select name="result" class="form-select" required><?php foreach(['competent'=>'Competent','not_yet_competent'=>'Not Yet Competent','pending'=>'Pending'] as $k=>$v): ?><option value="<?php echo $k; ?>" <?php echo (($edit['result']??'pending')===$k)?'selected':''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-8"><label class="form-label">Remarks</label><input type="text" name="remarks" class="form-control" value="<?php echo sanitize($edit['remarks'] ?? ''); ?>"></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?php echo $edit ? 'Update Assessment' : 'Save Assessment'; ?></button>
                <a href="<?php echo base_url('trainer/assessments.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header"><h3>Assessment Records</h3></div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Date</th><th>Trainee</th><th>Assessment</th><th>Score</th><th>Result</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php if ($records && $records->num_rows): while ($r = $records->fetch_assoc()): ?>
        <tr><td><?php echo sanitize(date('M d, Y', strtotime($r['assessment_date']))); ?></td><td><div><?php echo sanitize($r['last_name'].', '.$r['first_name']); ?></div><div class="small text-muted"><?php echo sanitize($r['program_name']); ?></div></td><td><?php echo sanitize($r['assessment_title']); ?></td><td><?php echo $r['score']!==null ? sanitize($r['score'].'/'.$r['max_score']) : '—'; ?></td><td><span class="badge badge-status bg-<?php echo sanitize($r['result']); ?>"><?php echo sanitize(str_replace('_',' ',$r['result'])); ?></span></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-primary btn-action" href="<?php echo base_url('trainer/assessments.php?edit='.(int)$r['id']); ?>"><i class="bi bi-pencil"></i></a>
        <form method="post" class="d-inline" onsubmit="return confirm('Move this assessment record to Trash?');"><input type="hidden" name="delete_id" value="<?php echo (int)$r['id']; ?>"><button class="btn btn-sm btn-outline-danger btn-action"><i class="bi bi-trash"></i></button></form></td></tr>
        <?php endwhile; else: ?><tr><td colspan="6" class="empty-state"><i class="bi bi-clipboard-data"></i>No assessment records.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
