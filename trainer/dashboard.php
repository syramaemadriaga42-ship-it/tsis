<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['trainer']);

$uid = (int)$_SESSION['user_id'];

$trainee_count = (int)$conn->query("SELECT COUNT(*) c FROM trainees WHERE status='active' AND deleted_at IS NULL")->fetch_assoc()['c'];
$my_programs = (int)$conn->query("SELECT COUNT(*) c FROM training_programs WHERE trainer_id=$uid AND deleted_at IS NULL")->fetch_assoc()['c'];
$attendance_today = $conn->prepare("SELECT COUNT(*) c FROM attendance_records a JOIN enrollments e ON a.enrollment_id=e.id JOIN training_programs p ON e.program_id=p.id WHERE a.attendance_date=CURDATE() AND p.trainer_id=? AND a.deleted_at IS NULL AND e.deleted_at IS NULL AND p.deleted_at IS NULL");
$attendance_today->bind_param('i', $uid); $attendance_today->execute(); $att_today = (int)$attendance_today->get_result()->fetch_assoc()['c']; $attendance_today->close();
$assess_count = $conn->prepare("SELECT COUNT(*) c FROM assessment_records ar JOIN enrollments e ON ar.enrollment_id=e.id JOIN training_programs p ON e.program_id=p.id WHERE p.trainer_id=? AND ar.deleted_at IS NULL AND e.deleted_at IS NULL AND p.deleted_at IS NULL");
$assess_count->bind_param('i', $uid); $assess_count->execute(); $my_assess = (int)$assess_count->get_result()->fetch_assoc()['c']; $assess_count->close();

$recent_att = $conn->prepare("SELECT a.attendance_date, a.status, t.first_name, t.last_name, p.program_name FROM attendance_records a JOIN enrollments e ON a.enrollment_id=e.id JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id WHERE p.trainer_id=? AND a.deleted_at IS NULL AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY a.created_at DESC LIMIT 5");
$recent_att->bind_param('i', $uid); $recent_att->execute(); $recent = $recent_att->get_result();

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header"><div><h2>Trainer Dashboard</h2><p>Welcome back, <?php echo sanitize($_SESSION['name']); ?>. Manage attendance and assessments.</p></div></div>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-blue"><i class="bi bi-people"></i></div><div class="stat-value"><?php echo $trainee_count; ?></div><div class="stat-label">Active Trainees</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-green"><i class="bi bi-journal-bookmark"></i></div><div class="stat-value"><?php echo $my_programs; ?></div><div class="stat-label">My Programs</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-gold"><i class="bi bi-calendar-check"></i></div><div class="stat-value"><?php echo $att_today; ?></div><div class="stat-label">Attendance Today</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-purple"><i class="bi bi-clipboard-data"></i></div><div class="stat-value"><?php echo $my_assess; ?></div><div class="stat-label">Assessment Records</div></div></div>
</div>
<div class="content-card">
    <div class="card-header"><h3><i class="bi bi-clock-history me-1"></i>Recent Attendance</h3><a href="<?php echo base_url('trainer/attendance.php'); ?>" class="btn btn-sm btn-outline-primary">Manage</a></div>
    <div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Date</th><th>Trainee</th><th>Program</th><th>Status</th></tr></thead><tbody>
        <?php if ($recent && $recent->num_rows): while ($r = $recent->fetch_assoc()): ?>
        <tr><td><?php echo sanitize(date('M d, Y', strtotime($r['attendance_date']))); ?></td><td><?php echo sanitize($r['first_name'].' '.$r['last_name']); ?></td><td><?php echo sanitize($r['program_name']); ?></td><td><span class="badge badge-status bg-<?php echo sanitize($r['status']); ?>"><?php echo sanitize($r['status']); ?></span></td></tr>
        <?php endwhile; else: ?><tr><td colspan="4" class="empty-state"><i class="bi bi-calendar-check"></i>No attendance records yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
