<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/trash.php';
require_role(['trainer']);
$page_title = 'Trash';
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $module = (string)($_POST['module'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $cfg = trash_module($module);

    if ($action === 'purge') {
        set_flash('flash_error', 'Only administrators can permanently delete records.');
    } elseif ($action !== 'restore') {
        set_flash('flash_error', 'Unknown Trash action.');
    } elseif (!$cfg || !trash_trainer_can_restore_module($module) || $id <= 0) {
        set_flash('flash_error', 'You are not allowed to restore that record.');
    } else {
        $record = trash_load_record($conn, $module, $id);
        if (!$record || (int)$record['deleted_by'] !== $uid) {
            set_flash('flash_error', 'You can only restore records that you deleted.');
        } elseif (!trash_trainer_record_permission($conn, $module, $id, $uid)) {
            set_flash('flash_error', 'You no longer have permission to restore that record.');
        } elseif (trash_restore($conn, $module, $id)) {
            set_flash('flash_success', $cfg['label'] . ' restored successfully.');
        } else {
            set_flash('flash_error', 'Unable to restore that record. It may conflict with an existing record.');
        }
    }
    redirect('trainer/trash.php');
}

$all_records = trash_records($conn, 'trainer', $uid);
$modules = array_filter(trash_modules(), static function ($cfg) {
    return !empty($cfg['trainer_restorable']);
});

$module_filter = (string)($_GET['module'] ?? '');
if (!isset($modules[$module_filter])) $module_filter = '';
$search = trim((string)($_GET['q'] ?? ''));

$counts = [];
foreach ($all_records as $record) {
    $key = (string)$record['module'];
    $counts[$key] = ($counts[$key] ?? 0) + 1;
}

$records = array_values(array_filter($all_records, static function ($record) use ($module_filter, $search) {
    if ($module_filter !== '' && $record['module'] !== $module_filter) return false;
    if ($search !== '') {
        $haystack = $record['record_label'] . ' ' . $record['module_label'];
        if (stripos($haystack, $search) === false) return false;
    }
    return true;
}));

$role_labels = ['admin' => 'Administrator', 'trainer' => 'Teacher/Trainer', 'student' => 'Student/Trainee'];

require __DIR__ . '/../includes/layout_top.php';
?>
<div class="page-header">
    <div>
        <h2><i class="bi bi-trash3 me-2"></i>Trash</h2>
        <p>Records you deleted. You can restore your own attendance and assessment records.</p>
    </div>
    <a href="<?php echo base_url('trainer/dashboard.php'); ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle-fill me-1"></i>
    You can view and restore only records that you personally deleted. Permanent deletion is reserved for administrators.
</div>

<div class="content-card mb-3">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Module</label>
                <select name="module" class="form-select">
                    <option value="">All modules (<?php echo count($all_records); ?>)</option>
                    <?php foreach ($modules as $key => $cfg): ?>
                        <option value="<?php echo sanitize($key); ?>" <?php echo $module_filter === $key ? 'selected' : ''; ?>>
                            <?php echo sanitize($cfg['label']); ?> (<?php echo (int)($counts[$key] ?? 0); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="search" name="q" class="form-control" value="<?php echo sanitize($search); ?>" placeholder="Record name...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?php echo base_url('trainer/trash.php'); ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header">
        <h3>My Deleted Records</h3>
        <span class="text-muted small"><?php echo count($records); ?> of <?php echo count($all_records); ?> shown</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Module</th><th>Record</th><th>Deleted On</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($records): foreach ($records as $r): ?>
                <tr>
                    <td><span class="badge badge-status bg-secondary"><?php echo sanitize($r['module_label']); ?></span></td>
                    <td class="fw-semibold"><?php echo sanitize($r['record_label']); ?></td>
                    <td>
                        <div><?php echo $r['deleted_at'] ? sanitize(date('M d, Y h:i A', strtotime($r['deleted_at']))) : '—'; ?></div>
                        <div class="small text-muted">By <?php echo sanitize($r['deleted_by_name'] ?: 'you'); ?></div>
                    </td>
                    <td class="text-end">
                        <form method="post" class="d-inline">
                            <input type="hidden" name="action" value="restore">
                            <input type="hidden" name="module" value="<?php echo sanitize($r['module']); ?>">
                            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-outline-success btn-action" title="Restore"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="4" class="empty-state"><i class="bi bi-trash3"></i>You have no deleted records matching your filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/layout_bottom.php'; ?>
