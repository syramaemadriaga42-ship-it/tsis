<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$q = trim($_GET['q'] ?? '');
$results = null;
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare("SELECT t.id, t.trainee_code, t.first_name, t.last_name, t.email, t.phone, t.status,
            GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ', ') AS programs
        FROM trainees t
        LEFT JOIN enrollments e ON e.trainee_id = t.id AND e.deleted_at IS NULL
        LEFT JOIN training_programs p ON p.id = e.program_id AND p.deleted_at IS NULL
        WHERE t.deleted_at IS NULL AND (t.trainee_code LIKE ? OR t.first_name LIKE ? OR t.last_name LIKE ? OR t.email LIKE ? OR t.phone LIKE ?)
        GROUP BY t.id ORDER BY t.last_name, t.first_name");
    $stmt->bind_param('sssss', $like, $like, $like, $like, $like);
    $stmt->execute();
    $results = $stmt->get_result();
}

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div><h2>Search Trainee Records</h2><p>Find trainee records by code, name, email, or phone.</p></div>
    <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<div class="content-card">
    <div class="card-body">
        <form method="get">
            <div class="row g-3">
                <div class="col-md-12"><label class="form-label">Search</label><input type="search" name="q" class="form-control" value="<?php echo sanitize($q); ?>" placeholder="Enter trainee code, name, email, or phone..." autofocus></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                <?php if ($q !== ''): ?><a href="<?php echo base_url('admin/search.php'); ?>" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($q !== ''): ?>
<div class="content-card">
    <div class="card-header"><h3>Results for "<?php echo sanitize($q); ?>"</h3><span class="text-muted small"><?php echo $results ? $results->num_rows : 0; ?> found</span></div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Phone</th><th>Programs</th><th>Status</th><th></th></tr></thead><tbody>
        <?php if ($results && $results->num_rows): while ($r = $results->fetch_assoc()): ?>
            <tr>
                <td class="fw-semibold"><?php echo sanitize($r['trainee_code']); ?></td>
                <td><?php echo sanitize($r['first_name'].' '.$r['last_name']); ?></td>
                <td><?php echo sanitize($r['email'] ?: '—'); ?></td>
                <td><?php echo sanitize($r['phone'] ?: '—'); ?></td>
                <td><?php echo sanitize($r['programs'] ?: '—'); ?></td>
                <td><span class="badge badge-status bg-<?php echo sanitize($r['status']); ?>"><?php echo sanitize($r['status']); ?></span></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?php echo base_url('admin/trainee_form.php?id='.(int)$r['id']); ?>">View/Edit</a></td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="7" class="empty-state"><i class="bi bi-search"></i>No records matched your search.</td></tr>
        <?php endif; ?>
        </tbody></table></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
