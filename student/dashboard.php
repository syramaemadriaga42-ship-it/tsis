<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);

$uid = (int)$_SESSION['user_id'];

$stmt = $conn->prepare('SELECT * FROM trainees WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->bind_param('i', $uid); $stmt->execute(); $trainee = $stmt->get_result()->fetch_assoc(); $stmt->close();

$enrolled = 0; $att_total = 0; $assess_total = 0; $recent_att = null; $recent_assess = null;
if ($trainee) {
    $tid = (int)$trainee['id'];
    $enrolled = (int)$conn->query("SELECT COUNT(*) c FROM enrollments WHERE trainee_id=$tid AND deleted_at IS NULL")->fetch_assoc()['c'];
    $att_total = (int)$conn->query("SELECT COUNT(*) c FROM attendance_records a JOIN enrollments e ON a.enrollment_id=e.id WHERE e.trainee_id=$tid AND a.deleted_at IS NULL AND e.deleted_at IS NULL")->fetch_assoc()['c'];
    $assess_total = (int)$conn->query("SELECT COUNT(*) c FROM assessment_records ar JOIN enrollments e ON ar.enrollment_id=e.id WHERE e.trainee_id=$tid AND ar.deleted_at IS NULL AND e.deleted_at IS NULL")->fetch_assoc()['c'];
    $recent_att = $conn->query("SELECT a.attendance_date, a.status, p.program_name FROM attendance_records a JOIN enrollments e ON a.enrollment_id=e.id JOIN training_programs p ON e.program_id=p.id WHERE e.trainee_id=$tid AND a.deleted_at IS NULL AND e.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY a.attendance_date DESC LIMIT 5");
    $recent_assess = $conn->query("SELECT ar.assessment_date, ar.assessment_title, ar.result, ar.score, ar.max_score, p.program_name FROM assessment_records ar JOIN enrollments e ON ar.enrollment_id=e.id JOIN training_programs p ON e.program_id=p.id WHERE e.trainee_id=$tid AND ar.deleted_at IS NULL AND e.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY ar.assessment_date DESC LIMIT 5");
}

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header"><div><h2>My Dashboard</h2><p>Welcome, <?php echo sanitize($_SESSION['name']); ?>. Here is your training overview.</p></div></div>
<?php if (!$trainee): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>Your account is not linked to a trainee record yet. Please contact the administrator.</div>
<?php else: ?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon icon-blue"><i class="bi bi-journal-bookmark"></i></div><div class="stat-value"><?php echo $enrolled; ?></div><div class="stat-label">Enrolled Programs</div></div></div>
    <div class="col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon icon-green"><i class="bi bi-calendar-check"></i></div><div class="stat-value"><?php echo $att_total; ?></div><div class="stat-label">Attendance Records</div></div></div>
    <div class="col-sm-6 col-xl-4"><div class="stat-card"><div class="stat-icon icon-gold"><i class="bi bi-clipboard-data"></i></div><div class="stat-value"><?php echo $assess_total; ?></div><div class="stat-label">Assessment Records</div></div></div>
</div>
<div class="row g-4">
    <div class="col-lg-6"><div class="content-card"><div class="card-header"><h3>Recent Attendance</h3><a href="<?php echo base_url('student/attendance.php'); ?>" class="btn btn-sm btn-outline-primary">View All</a></div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Date</th><th>Program</th><th>Status</th></tr></thead><tbody>
        <?php if ($recent_att && $recent_att->num_rows): while($r=$recent_att->fetch_assoc()): ?><tr><td><?php echo sanitize(date('M d, Y', strtotime($r['attendance_date']))); ?></td><td><?php echo sanitize($r['program_name']); ?></td><td><span class="badge badge-status bg-<?php echo sanitize($r['status']); ?>"><?php echo sanitize($r['status']); ?></span></td></tr><?php endwhile; else: ?><tr><td colspan="3" class="empty-state py-3">No records.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
    <div class="col-lg-6"><div class="content-card"><div class="card-header"><h3>Recent Assessments</h3><a href="<?php echo base_url('student/assessments.php'); ?>" class="btn btn-sm btn-outline-primary">View All</a></div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Date</th><th>Assessment</th><th>Result</th></tr></thead><tbody>
        <?php if ($recent_assess && $recent_assess->num_rows): while($r=$recent_assess->fetch_assoc()): ?><tr><td><?php echo sanitize(date('M d, Y', strtotime($r['assessment_date']))); ?></td><td><?php echo sanitize($r['assessment_title']); ?></td><td><span class="badge badge-status bg-<?php echo sanitize($r['result']); ?>"><?php echo sanitize(str_replace('_',' ',$r['result'])); ?></span></td></tr><?php endwhile; else: ?><tr><td colspan="3" class="empty-state py-3">No records.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
