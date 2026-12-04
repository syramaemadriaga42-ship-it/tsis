<?php
require_once __DIR__ . '/auth.php';

/**
 * Central configuration for modules that support soft deletion.
 * Table names are whitelisted here and never built from user input.
 */
function trash_modules(): array {
    return [
        'trainees' => [
            'table' => 'trainees',
            'label' => 'Trainee Records',
            'select' => "SELECT id, CONCAT(trainee_code, ' - ', last_name, ', ', first_name) AS record_label, deleted_at, deleted_by, deleted_by_role, deleted_by_name FROM trainees",
            'where' => 'deleted_at IS NOT NULL',
            'id_col' => 'id',
            'deleted_by_col' => 'deleted_by',
            'trainer_restorable' => false,
        ],
        'training_programs' => [
            'table' => 'training_programs',
            'label' => 'Training Programs',
            'select' => "SELECT id, CONCAT(program_code, ' - ', program_name) AS record_label, deleted_at, deleted_by, deleted_by_role, deleted_by_name FROM training_programs",
            'where' => 'deleted_at IS NOT NULL',
            'id_col' => 'id',
            'deleted_by_col' => 'deleted_by',
            'trainer_restorable' => false,
        ],
        'enrollments' => [
            'table' => 'enrollments',
            'label' => 'Enrollments',
            'select' => "SELECT e.id, CONCAT(t.trainee_code, ' - ', p.program_name) AS record_label, e.deleted_at, e.deleted_by, e.deleted_by_role, e.deleted_by_name FROM enrollments e LEFT JOIN trainees t ON e.trainee_id = t.id LEFT JOIN training_programs p ON e.program_id = p.id",
            'where' => 'e.deleted_at IS NOT NULL',
            'id_col' => 'e.id',
            'deleted_by_col' => 'e.deleted_by',
            'trainer_restorable' => false,
        ],
        'users' => [
            'table' => 'users',
            'label' => 'User Accounts',
            'select' => "SELECT id, CONCAT(first_name, ' ', last_name, ' (', email, ')') AS record_label, deleted_at, deleted_by, deleted_by_role, deleted_by_name FROM users",
            'where' => 'deleted_at IS NOT NULL',
            'id_col' => 'id',
            'deleted_by_col' => 'deleted_by',
            'trainer_restorable' => false,
        ],
        'attendance_records' => [
            'table' => 'attendance_records',
            'label' => 'Attendance Records',
            'select' => "SELECT a.id, CONCAT(COALESCE(t.trainee_code, 'Record #', a.id), ' - ', COALESCE(p.program_name, 'Program'), ' - ', DATE_FORMAT(a.attendance_date, '%M %d, %Y')) AS record_label, a.deleted_at, a.deleted_by, a.deleted_by_role, a.deleted_by_name FROM attendance_records a LEFT JOIN enrollments e ON a.enrollment_id = e.id LEFT JOIN trainees t ON e.trainee_id = t.id LEFT JOIN training_programs p ON e.program_id = p.id",
            'where' => 'a.deleted_at IS NOT NULL',
            'id_col' => 'a.id',
            'deleted_by_col' => 'a.deleted_by',
            'trainer_restorable' => true,
        ],
        'assessment_records' => [
            'table' => 'assessment_records',
            'label' => 'Assessment Records',
            'select' => "SELECT ar.id, CONCAT(COALESCE(t.trainee_code, 'Record #', ar.id), ' - ', COALESCE(p.program_name, 'Program'), ' - ', ar.assessment_title) AS record_label, ar.deleted_at, ar.deleted_by, ar.deleted_by_role, ar.deleted_by_name FROM assessment_records ar LEFT JOIN enrollments e ON ar.enrollment_id = e.id LEFT JOIN trainees t ON e.trainee_id = t.id LEFT JOIN training_programs p ON e.program_id = p.id",
            'where' => 'ar.deleted_at IS NOT NULL',
            'id_col' => 'ar.id',
            'deleted_by_col' => 'ar.deleted_by',
            'trainer_restorable' => true,
        ],
    ];
}

function trash_module(string $module): ?array {
    $modules = trash_modules();
    return $modules[$module] ?? null;
}

function trash_trainer_can_restore_module(string $module): bool {
    $cfg = trash_module($module);
    return $cfg !== null && !empty($cfg['trainer_restorable']);
}

function trash_records(mysqli $conn, string $role, int $userId): array {
    $records = [];
    foreach (trash_modules() as $module => $cfg) {
        // Trainers only see records they are allowed to manage.
        if ($role === 'trainer' && empty($cfg['trainer_restorable'])) {
            continue;
        }
        $sql = $cfg['select'] . ' WHERE ' . $cfg['where'];
        if ($role === 'trainer') {
            $sql .= ' AND ' . $cfg['deleted_by_col'] . ' = ?';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $userId);
        } else {
            $stmt = $conn->prepare($sql);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $row['module'] = $module;
            $row['module_label'] = $cfg['label'];
            $records[] = $row;
        }
        $stmt->close();
    }
    usort($records, static function ($a, $b) {
        return strcmp((string)($b['deleted_at'] ?? ''), (string)($a['deleted_at'] ?? ''));
    });
    return $records;
}

function trash_load_record(mysqli $conn, string $module, int $id): ?array {
    $cfg = trash_module($module);
    if (!$cfg) return null;
    $sql = $cfg['select'] . ' WHERE ' . $cfg['where'] . ' AND ' . $cfg['id_col'] . ' = ? LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        $row['module'] = $module;
        $row['module_label'] = $cfg['label'];
    }
    return $row ?: null;
}

function trash_can_restore(string $role, string $module, array $row, int $userId): bool {
    if ($role === 'admin') return true;
    if ($role !== 'trainer') return false;
    if (!trash_trainer_can_restore_module($module)) return false;
    return (int)($row['deleted_by'] ?? 0) === $userId;
}

/**
 * Returns true when a trashed child record still has a deleted parent.
 * Restoring such a record would leave it hidden, so the parent must be
 * restored first.
 */
function trash_parent_blocked(mysqli $conn, string $module, int $id): bool {
    if ($module === 'enrollments') {
        $sql = 'SELECT 1 FROM enrollments e
                JOIN trainees t ON e.trainee_id = t.id
                JOIN training_programs p ON e.program_id = p.id
                WHERE e.id = ? AND e.deleted_at IS NOT NULL
                  AND (t.deleted_at IS NOT NULL OR p.deleted_at IS NOT NULL)
                LIMIT 1';
    } elseif ($module === 'attendance_records') {
        $sql = 'SELECT 1 FROM attendance_records a
                JOIN enrollments e ON a.enrollment_id = e.id
                JOIN trainees t ON e.trainee_id = t.id
                JOIN training_programs p ON e.program_id = p.id
                WHERE a.id = ? AND a.deleted_at IS NOT NULL
                  AND (e.deleted_at IS NOT NULL OR t.deleted_at IS NOT NULL OR p.deleted_at IS NOT NULL)
                LIMIT 1';
    } elseif ($module === 'assessment_records') {
        $sql = 'SELECT 1 FROM assessment_records ar
                JOIN enrollments e ON ar.enrollment_id = e.id
                JOIN trainees t ON e.trainee_id = t.id
                JOIN training_programs p ON e.program_id = p.id
                WHERE ar.id = ? AND ar.deleted_at IS NOT NULL
                  AND (e.deleted_at IS NOT NULL OR t.deleted_at IS NOT NULL OR p.deleted_at IS NOT NULL)
                LIMIT 1';
    } else {
        return false;
    }
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $blocked = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
    return $blocked;
}

/**
 * Check that the trainer still has permission over the original record.
 * This mirrors the normal attendance/assessment edit permissions.
 */
function trash_trainer_record_permission(mysqli $conn, string $module, int $id, int $userId): bool {
    if ($module === 'attendance_records') {
        $sql = 'SELECT 1 FROM attendance_records a
                JOIN enrollments e ON a.enrollment_id = e.id
                JOIN trainees t ON e.trainee_id = t.id
                JOIN training_programs p ON e.program_id = p.id
                WHERE a.id = ? AND a.deleted_at IS NOT NULL
                  AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL
                  AND (p.trainer_id = ? OR a.recorded_by = ?)
                LIMIT 1';
    } elseif ($module === 'assessment_records') {
        $sql = 'SELECT 1 FROM assessment_records ar
                JOIN enrollments e ON ar.enrollment_id = e.id
                JOIN trainees t ON e.trainee_id = t.id
                JOIN training_programs p ON e.program_id = p.id
                WHERE ar.id = ? AND ar.deleted_at IS NOT NULL
                  AND e.deleted_at IS NULL AND t.deleted_at IS NULL AND p.deleted_at IS NULL
                  AND (p.trainer_id = ? OR ar.recorded_by = ?)
                LIMIT 1';
    } else {
        return false;
    }
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iii', $id, $userId, $userId);
    $stmt->execute();
    $exists = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
    return $exists;
}

/**
 * Mark rows as deleted inside a delete group. Used for cascading deletes so a
 * parent restore can bring back the exact records removed with it.
 */
function trash_mark_rows(mysqli $conn, string $table, string $where, string $types, array $params, string $group): int {
    $userId = (int)$_SESSION['user_id'];
    $role = (string)$_SESSION['role'];
    $name = (string)($_SESSION['name'] ?? '');
    $sql = "UPDATE {$table}
            SET deleted_at = NOW(), deleted_by = ?, deleted_by_role = ?, deleted_by_name = ?, deleted_group = ?
            WHERE deleted_at IS NULL AND ({$where})";
    $bindTypes = 'isss' . $types;
    $bindParams = array_merge([$userId, $role, $name, $group], $params);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($bindTypes, ...$bindParams);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/**
 * Soft-delete one record and its dependent records. Optional permissionWhere
 * restricts the operation to the current user's module permissions.
 */
function trash_soft_delete(mysqli $conn, string $module, int $id, string $permissionWhere = '', string $permissionTypes = '', array $permissionParams = []): bool {
    $cfg = trash_module($module);
    if (!$cfg || empty($_SESSION['user_id']) || empty($_SESSION['role'])) return false;

    $userId = (int)$_SESSION['user_id'];
    $role = (string)$_SESSION['role'];
    $name = (string)($_SESSION['name'] ?? '');
    $group = bin2hex(random_bytes(16));

    $conn->begin_transaction();
    try {
        $sql = "UPDATE {$cfg['table']}
                SET deleted_at = NOW(), deleted_by = ?, deleted_by_role = ?, deleted_by_name = ?, deleted_group = ?
                WHERE id = ? AND deleted_at IS NULL";
        if ($permissionWhere !== '') {
            $sql .= ' AND (' . $permissionWhere . ')';
        }
        $types = 'isssi' . $permissionTypes;
        $params = array_merge([$userId, $role, $name, $group, $id], $permissionParams);
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected === 0) {
            $conn->rollback();
            return false;
        }

        // Cascade to dependent records so nothing is left visible or orphaned.
        if ($module === 'trainees') {
            trash_mark_rows($conn, 'enrollments', 'trainee_id = ?', 'i', [$id], $group);
            trash_mark_rows($conn, 'attendance_records', 'enrollment_id IN (SELECT id FROM enrollments WHERE trainee_id = ?)', 'i', [$id], $group);
            trash_mark_rows($conn, 'assessment_records', 'enrollment_id IN (SELECT id FROM enrollments WHERE trainee_id = ?)', 'i', [$id], $group);
        } elseif ($module === 'training_programs') {
            trash_mark_rows($conn, 'enrollments', 'program_id = ?', 'i', [$id], $group);
            trash_mark_rows($conn, 'attendance_records', 'enrollment_id IN (SELECT id FROM enrollments WHERE program_id = ?)', 'i', [$id], $group);
            trash_mark_rows($conn, 'assessment_records', 'enrollment_id IN (SELECT id FROM enrollments WHERE program_id = ?)', 'i', [$id], $group);
        } elseif ($module === 'enrollments') {
            trash_mark_rows($conn, 'attendance_records', 'enrollment_id = ?', 'i', [$id], $group);
            trash_mark_rows($conn, 'assessment_records', 'enrollment_id = ?', 'i', [$id], $group);
        }

        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        return false;
    }
}

/**
 * Restore a record. Records removed together share a delete group, so
 * restoring a parent (for example a trainee) also restores its dependents.
 */
function trash_restore(mysqli $conn, string $module, int $id): bool {
    $cfg = trash_module($module);
    if (!$cfg) return false;

    $stmt = $conn->prepare("SELECT deleted_group FROM {$cfg['table']} WHERE id = ? AND deleted_at IS NOT NULL LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) return false;

    $group = trim((string)($row['deleted_group'] ?? ''));

    $conn->begin_transaction();
    try {
        if ($group !== '') {
            foreach (trash_modules() as $targetCfg) {
                $stmt = $conn->prepare("UPDATE {$targetCfg['table']}
                                        SET deleted_at = NULL, deleted_by = NULL, deleted_by_role = NULL, deleted_by_name = NULL, deleted_group = NULL
                                        WHERE deleted_group = ?");
                $stmt->bind_param('s', $group);
                $stmt->execute();
                $stmt->close();
            }
        } else {
            $stmt = $conn->prepare("UPDATE {$cfg['table']}
                                    SET deleted_at = NULL, deleted_by = NULL, deleted_by_role = NULL, deleted_by_name = NULL, deleted_group = NULL
                                    WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        }
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        return false;
    }
}

/**
 * Permanently remove a trashed record. Database cascades remove any remaining
 * dependent records when a parent row is purged.
 */
function trash_purge(mysqli $conn, string $module, int $id): bool {
    $cfg = trash_module($module);
    if (!$cfg) return false;
    try {
        $stmt = $conn->prepare("DELETE FROM {$cfg['table']} WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    } catch (Throwable $e) {
        return false;
    }
}
