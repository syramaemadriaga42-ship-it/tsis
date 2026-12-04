<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['trainer']);


$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%'.$q.'%';
    $stmt = $conn->prepare("SELECT t.*, GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ', ') AS programs
        FROM trainees t
        LEFT JOIN enrollments e ON e.trainee_id=t.id AND e.deleted_at IS NULL
        LEFT JOIN training_programs p ON p.id=e.program_id AND p.deleted_at IS NULL
        WHERE t.deleted_at IS NULL AND (t.trainee_code LIKE ? OR t.first_name LIKE ? OR t.last_name LIKE ? OR t.email LIKE ?)
        GROUP BY t.id ORDER BY t.last_name, t.first_name");
    $stmt->bind_param('ssss', $like,$like,$like,$like); $stmt->execute(); $trainees = $stmt->get_result();
} else {
    $trainees = $conn->query("SELECT t.*, GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ', ') AS programs
        FROM trainees t
        LEFT JOIN enrollments e ON e.trainee_id=t.id AND e.deleted_at IS NULL
        LEFT JOIN training_programs p ON p.id=e.program_id AND p.deleted_at IS NULL
        WHERE t.deleted_at IS NULL
        GROUP BY t.id ORDER BY t.last_name, t.first_name");
}
require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div><h2>Trainee List</h2><p>View and search available trainee information.</p></div>
    <a href="<?php echo base_url('trainer/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<div class="content-card mb-3">
    <div class="card-body">
        <form method="get">
            <div class="row g-3">
                <div class="col-md-12"><label class="form-label">Search Trainees</label><input type="search" name="q" class="form-control" placeholder="Search..." value="<?php echo sanitize($q); ?>"></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                <?php if ($q !== ''): ?><a href="<?php echo base_url('trainer/trainees.php'); ?>" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<div class="content-card">
    <div class="card-header"><h3>All Trainees</h3></div>
    <div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Phone</th><th>Programs</th><th>Status</th></tr></thead><tbody>
        <?php if ($trainees && $trainees->num_rows): while ($t = $trainees->fetch_assoc()): ?>
        <tr><td class="fw-semibold"><?php echo sanitize($t['trainee_code']); ?></td><td><?php echo sanitize($t['first_name'].' '.$t['last_name']); ?></td><td><?php echo sanitize($t['email']?:'—'); ?></td><td><?php echo sanitize($t['phone']?:'—'); ?></td><td><?php echo sanitize($t['programs']?:'—'); ?></td><td><span class="badge badge-status bg-<?php echo sanitize($t['status']); ?>"><?php echo sanitize($t['status']); ?></span></td></tr>
        <?php endwhile; else: ?><tr><td colspan="6" class="empty-state"><i class="bi bi-people"></i>No trainees found.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
