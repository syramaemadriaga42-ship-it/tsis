<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$type = $_GET['type'] ?? 'trainees';

$report_title = 'Trainee Records Report';
$rows = [];
$headers = [];
if ($type === 'enrollments') {
    $report_title = 'Enrollment Report';
    $headers = ['Trainee Code','Trainee Name','Program','Enrollment Date','Status'];
    $res = $conn->query("SELECT t.trainee_code, CONCAT(t.last_name, ', ', t.first_name) AS tname, p.program_name, e.enrollment_date, e.status FROM enrollments e JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id WHERE e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY e.enrollment_date DESC, t.last_name");
    if ($res) while ($r = $res->fetch_assoc()) $rows[] = [$r['trainee_code'],$r['tname'],$r['program_name'],date('M d, Y', strtotime($r['enrollment_date'])),$r['status']];
} elseif ($type === 'attendance') {
    $report_title = 'Attendance Report';
    $headers = ['Date','Trainee','Program','Status','Remarks'];
    $res = $conn->query("SELECT a.attendance_date, CONCAT(t.last_name, ', ', t.first_name) AS tname, p.program_name, a.status, a.remarks FROM attendance_records a JOIN enrollments e ON a.enrollment_id=e.id JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id WHERE a.deleted_at IS NULL AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY a.attendance_date DESC, t.last_name LIMIT 200");
    if ($res) while ($r = $res->fetch_assoc()) $rows[] = [date('M d, Y', strtotime($r['attendance_date'])),$r['tname'],$r['program_name'],$r['status'],$r['remarks'] ?: ''];
} elseif ($type === 'assessments') {
    $report_title = 'Assessment Report';
    $headers = ['Date','Trainee','Program','Assessment','Score','Result'];
    $res = $conn->query("SELECT ar.assessment_date, CONCAT(t.last_name, ', ', t.first_name) AS tname, p.program_name, ar.assessment_title, ar.score, ar.max_score, ar.result FROM assessment_records ar JOIN enrollments e ON ar.enrollment_id=e.id JOIN trainees t ON e.trainee_id=t.id JOIN training_programs p ON e.program_id=p.id WHERE ar.deleted_at IS NULL AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL ORDER BY ar.assessment_date DESC, t.last_name LIMIT 200");
    if ($res) while ($r = $res->fetch_assoc()) $rows[] = [date('M d, Y', strtotime($r['assessment_date'])),$r['tname'],$r['program_name'],$r['assessment_title'], ($r['score']!==null?$r['score'].'/'.$r['max_score']:'—'), $r['result']];
} else {
    $type = 'trainees';
    $report_title = 'Trainee Records Report';
    $headers = ['Code','Name','Email','Phone','Gender','Status'];
    $res = $conn->query("SELECT trainee_code, CONCAT(last_name, ', ', first_name) AS tname, email, phone, gender, status FROM trainees WHERE deleted_at IS NULL ORDER BY last_name, first_name");
    if ($res) while ($r = $res->fetch_assoc()) $rows[] = [$r['trainee_code'],$r['tname'],$r['email']?:'',$r['phone']?:'',$r['gender']?:'',$r['status']];
}

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header no-print">
    <div><h2>Printable Reports</h2><p>Generate and print system reports.</p></div>
    <div class="d-flex gap-2">
        <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<div class="content-card no-print mb-3">
    <div class="card-body">
        <form method="get">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Report Type</label>
                    <select name="type" class="form-select" onchange="this.form.submit()">
                        <option value="trainees" <?php echo $type==='trainees'?'selected':''; ?>>Trainee Records</option>
                        <option value="enrollments" <?php echo $type==='enrollments'?'selected':''; ?>>Enrollments</option>
                        <option value="attendance" <?php echo $type==='attendance'?'selected':''; ?>>Attendance</option>
                        <option value="assessments" <?php echo $type==='assessments'?'selected':''; ?>>Assessments</option>
                    </select>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-body">
        <div class="print-header">
            <h2>Tenacity Skills Training Institute and Assessment Center, Inc.</h2>
            <p>Aringay, La Union, Philippines</p>
            <p><strong><?php echo sanitize($report_title); ?></strong></p>
            <p>Generated: <?php echo date('F d, Y h:i A'); ?></p>
        </div>
        <h3 class="h5 mb-3 no-print-screen" style="color:var(--navy);"><?php echo sanitize($report_title); ?></h3>
        <div class="table-responsive"><table class="table table-bordered mb-0">
            <thead><tr><?php foreach ($headers as $h) echo '<th>'.sanitize($h).'</th>'; ?></tr></thead>
            <tbody>
                <?php if (count($rows)): foreach ($rows as $row): ?><tr><?php foreach ($row as $cell): ?><td><?php echo sanitize((string)$cell); ?></td><?php endforeach; ?></tr><?php endforeach; else: ?>
                <tr><td colspan="<?php echo count($headers); ?>" class="text-center text-muted py-4">No records available.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <div class="small text-muted mt-3">Total records: <?php echo count($rows); ?></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
