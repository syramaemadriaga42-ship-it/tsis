<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);


function count_table(mysqli $conn, string $sql): int {
    $res = $conn->query($sql);
    $row = $res ? $res->fetch_row() : [0];
    return (int)($row[0] ?? 0);
}

$stats = [
    'trainees' => count_table($conn, "SELECT COUNT(*) FROM trainees WHERE deleted_at IS NULL"),
    'programs' => count_table($conn, "SELECT COUNT(*) FROM training_programs WHERE deleted_at IS NULL"),
    'enrollments' => count_table($conn, "SELECT COUNT(*) FROM enrollments WHERE deleted_at IS NULL"),
    'users' => count_table($conn, "SELECT COUNT(*) FROM users WHERE deleted_at IS NULL"),
];

$recent = $conn->query("SELECT t.trainee_code, t.first_name, t.last_name, t.status, t.created_at
                        FROM trainees t WHERE t.deleted_at IS NULL ORDER BY t.created_at DESC LIMIT 5");

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div>
        <h2>Administrator Dashboard</h2>
        <p>Overview of trainees, programs, enrollments, and system users.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-blue"><i class="bi bi-people"></i></div><div class="stat-value"><?php echo $stats['trainees']; ?></div><div class="stat-label">Total Trainees</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-green"><i class="bi bi-journal-bookmark"></i></div><div class="stat-value"><?php echo $stats['programs']; ?></div><div class="stat-label">Training Programs</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-gold"><i class="bi bi-card-checklist"></i></div><div class="stat-value"><?php echo $stats['enrollments']; ?></div><div class="stat-label">Enrollments</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-icon icon-purple"><i class="bi bi-person-gear"></i></div><div class="stat-value"><?php echo $stats['users']; ?></div><div class="stat-label">User Accounts</div></div></div>
</div>

<div class="content-card">
    <div class="card-header">
        <h3><i class="bi bi-clock-history me-1"></i>Recently Added Trainees</h3>
        <a href="<?php echo base_url('admin/trainees.php'); ?>" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Status</th><th>Date Added</th></tr></thead>
            <tbody>
            <?php if ($recent && $recent->num_rows > 0): while ($r = $recent->fetch_assoc()): ?>
                <tr>
                    <td><?php echo sanitize($r['trainee_code']); ?></td>
                    <td><?php echo sanitize($r['first_name'] . ' ' . $r['last_name']); ?></td>
                    <td><span class="badge badge-status bg-<?php echo sanitize($r['status']); ?>"><?php echo sanitize($r['status']); ?></span></td>
                    <td><?php echo sanitize(date('M d, Y', strtotime($r['created_at']))); ?></td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="4" class="empty-state"><i class="bi bi-inbox"></i>No trainee records yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
