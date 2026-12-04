<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare('SELECT t.*, u.email AS account_email FROM trainees t LEFT JOIN users u ON t.user_id=u.id WHERE t.user_id=? AND t.deleted_at IS NULL LIMIT 1');
$stmt->bind_param('i', $uid); $stmt->execute(); $trainee = $stmt->get_result()->fetch_assoc(); $stmt->close();
require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header"><div><h2>My Profile</h2><p>Your personal and trainee information.</p></div></div>
<?php if (!$trainee): ?>
<div class="alert alert-warning">Your account is not linked to a trainee record. Please contact the administrator.</div>
<?php else: ?>
<div class="content-card"><div class="card-header"><h3><i class="bi bi-person-badge me-1"></i>Personal Information</h3><span class="badge badge-status bg-<?php echo sanitize($trainee['status']); ?>"><?php echo sanitize($trainee['status']); ?></span></div>
<div class="card-body"><div class="row g-3">
    <?php
    $fields = [
        'Trainee Code' => $trainee['trainee_code'],
        'Full Name' => trim($trainee['first_name'].' '.($trainee['middle_name']? $trainee['middle_name'].' ':'').$trainee['last_name']),
        'Email' => $trainee['email'] ?: $trainee['account_email'],
        'Phone' => $trainee['phone'],
        'Birth Date' => $trainee['birth_date'] ? date('F d, Y', strtotime($trainee['birth_date'])) : null,
        'Gender' => $trainee['gender'],
        'Address' => $trainee['address'],
    ];
    foreach ($fields as $label => $val): ?>
    <div class="col-md-6"><div class="text-muted small"><?php echo sanitize($label); ?></div><div class="fw-semibold"><?php echo sanitize($val ?: '—'); ?></div></div>
    <?php endforeach; ?>
</div></div></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
