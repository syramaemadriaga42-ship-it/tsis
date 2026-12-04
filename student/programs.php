<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare('SELECT id FROM trainees WHERE user_id=? AND deleted_at IS NULL LIMIT 1'); $stmt->bind_param('i',$uid); $stmt->execute(); $trainee = $stmt->get_result()->fetch_assoc(); $stmt->close();

$rows = null;
if ($trainee) {
    $tid = (int)$trainee['id'];
    $stmt = $conn->prepare("SELECT e.enrollment_date, e.status AS enroll_status, p.program_code, p.program_name, p.description, p.duration, p.schedule, CONCAT(u.first_name,' ',u.last_name) AS trainer_name
        FROM enrollments e JOIN training_programs p ON e.program_id=p.id LEFT JOIN users u ON p.trainer_id=u.id AND u.deleted_at IS NULL
        WHERE e.trainee_id=? AND e.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY e.enrollment_date DESC");
    $stmt->bind_param('i', $tid); $stmt->execute(); $rows = $stmt->get_result();
}
require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header"><div><h2>My Training Programs</h2><p>Programs you are enrolled in.</p></div></div>
<div class="content-card"><div class="card-header"><h3>Enrolled Programs</h3></div><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Code</th><th>Program</th><th>Trainer</th><th>Schedule</th><th>Enrolled</th><th>Status</th></tr></thead><tbody>
    <?php if ($rows && $rows->num_rows): while($r=$rows->fetch_assoc()): ?>
    <tr>
        <td class="fw-semibold"><?php echo sanitize($r['program_code']); ?></td>
        <td><div><?php echo sanitize($r['program_name']); ?></div><div class="small text-muted"><?php echo sanitize($r['duration']?:''); ?></div></td>
        <td><?php echo sanitize($r['trainer_name'] ?: 'Unassigned'); ?></td>
        <td><?php echo sanitize($r['schedule'] ?: '—'); ?></td>
        <td><?php echo sanitize(date('M d, Y', strtotime($r['enrollment_date']))); ?></td>
        <td><span class="badge badge-status bg-<?php echo sanitize($r['enroll_status']); ?>"><?php echo sanitize($r['enroll_status']); ?></span></td>
    </tr>
    <?php endwhile; elseif(!$trainee): ?><tr><td colspan="6" class="empty-state">Your account is not linked to a trainee record.</td></tr>
    <?php else: ?><tr><td colspan="6" class="empty-state"><i class="bi bi-journal-bookmark"></i>You are not enrolled in any programs.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
