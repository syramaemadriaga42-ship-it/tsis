<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare('SELECT id FROM trainees WHERE user_id=? AND deleted_at IS NULL LIMIT 1'); $stmt->bind_param('i',$uid); $stmt->execute(); $trainee = $stmt->get_result()->fetch_assoc(); $stmt->close();
$rows = null;
if ($trainee) {
    $tid = (int)$trainee['id'];
    $stmt = $conn->prepare("SELECT ar.assessment_date, ar.assessment_title, ar.score, ar.max_score, ar.result, ar.remarks, p.program_name
        FROM assessment_records ar JOIN enrollments e ON ar.enrollment_id=e.id JOIN training_programs p ON e.program_id=p.id
        WHERE e.trainee_id=? AND ar.deleted_at IS NULL AND e.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY ar.assessment_date DESC");
    $stmt->bind_param('i',$tid); $stmt->execute(); $rows = $stmt->get_result();
}
require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header"><div><h2>My Assessment Results</h2><p>Your assessment scores and competency results.</p></div></div>
<div class="content-card"><div class="card-header"><h3>Assessment Records</h3></div><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Date</th><th>Program</th><th>Assessment</th><th>Score</th><th>Result</th><th>Remarks</th></tr></thead><tbody>
    <?php if ($rows && $rows->num_rows): while($r=$rows->fetch_assoc()): ?>
    <tr>
        <td><?php echo sanitize(date('M d, Y', strtotime($r['assessment_date']))); ?></td>
        <td><?php echo sanitize($r['program_name']); ?></td>
        <td><?php echo sanitize($r['assessment_title']); ?></td>
        <td><?php echo $r['score']!==null ? sanitize($r['score'].' / '.$r['max_score']) : '—'; ?></td>
        <td><span class="badge badge-status bg-<?php echo sanitize($r['result']); ?>"><?php echo sanitize(str_replace('_',' ',$r['result'])); ?></span></td>
        <td><?php echo sanitize($r['remarks'] ?: '—'); ?></td>
    </tr>
    <?php endwhile; elseif(!$trainee): ?><tr><td colspan="6" class="empty-state">Your account is not linked to a trainee record.</td></tr>
    <?php else: ?><tr><td colspan="6" class="empty-state"><i class="bi bi-clipboard-data"></i>No assessment records found.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
