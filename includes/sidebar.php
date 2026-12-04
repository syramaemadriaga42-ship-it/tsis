<?php
$user = current_user();
$role = $user['role'] ?? '';
$current = basename($_SERVER['PHP_SELF']);
function nav_active(string $file, string $current): string { return $file === $current ? 'active' : ''; }
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-mark"><i class="bi bi-mortarboard-fill"></i></div>
        <div>
            <div class="brand-title">T-SIS</div>
            <div class="brand-sub">Tenacity Institute</div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <a class="nav-link <?php echo nav_active('dashboard.php',$current); ?>" href="<?php echo base_url('admin/dashboard.php'); ?>"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
            <div class="nav-section">Records</div>
            <a class="nav-link <?php echo nav_active('trainees.php',$current); ?>" href="<?php echo base_url('admin/trainees.php'); ?>"><i class="bi bi-people"></i><span>Trainee Records</span></a>
            <a class="nav-link <?php echo nav_active('programs.php',$current); ?>" href="<?php echo base_url('admin/programs.php'); ?>"><i class="bi bi-journal-bookmark"></i><span>Programs</span></a>
            <a class="nav-link <?php echo nav_active('enrollments.php',$current); ?>" href="<?php echo base_url('admin/enrollments.php'); ?>"><i class="bi bi-card-checklist"></i><span>Enrollments</span></a>
            <div class="nav-section">System</div>
            <a class="nav-link <?php echo nav_active('users.php',$current); ?>" href="<?php echo base_url('admin/users.php'); ?>"><i class="bi bi-person-gear"></i><span>User Accounts</span></a>
            <a class="nav-link <?php echo nav_active('trash.php',$current); ?>" href="<?php echo base_url('admin/trash.php'); ?>"><i class="bi bi-trash3"></i><span>Trash</span></a>
            <a class="nav-link <?php echo nav_active('reports.php',$current); ?>" href="<?php echo base_url('admin/reports.php'); ?>"><i class="bi bi-printer"></i><span>Printable Reports</span></a>
        <?php elseif ($role === 'trainer'): ?>
            <a class="nav-link <?php echo nav_active('dashboard.php',$current); ?>" href="<?php echo base_url('trainer/dashboard.php'); ?>"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
            <a class="nav-link <?php echo nav_active('trainees.php',$current); ?>" href="<?php echo base_url('trainer/trainees.php'); ?>"><i class="bi bi-people"></i><span>Trainee List</span></a>
            <a class="nav-link <?php echo nav_active('attendance.php',$current); ?>" href="<?php echo base_url('trainer/attendance.php'); ?>"><i class="bi bi-calendar-check"></i><span>Attendance</span></a>
            <a class="nav-link <?php echo nav_active('assessments.php',$current); ?>" href="<?php echo base_url('trainer/assessments.php'); ?>"><i class="bi bi-clipboard-data"></i><span>Assessments</span></a>
            <a class="nav-link <?php echo nav_active('trash.php',$current); ?>" href="<?php echo base_url('trainer/trash.php'); ?>"><i class="bi bi-trash3"></i><span>Trash</span></a>
        <?php elseif ($role === 'student'): ?>
            <a class="nav-link <?php echo nav_active('dashboard.php',$current); ?>" href="<?php echo base_url('student/dashboard.php'); ?>"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
            <a class="nav-link <?php echo nav_active('profile.php',$current); ?>" href="<?php echo base_url('student/profile.php'); ?>"><i class="bi bi-person"></i><span>My Profile</span></a>
            <a class="nav-link <?php echo nav_active('programs.php',$current); ?>" href="<?php echo base_url('student/programs.php'); ?>"><i class="bi bi-journal-bookmark"></i><span>My Programs</span></a>
            <a class="nav-link <?php echo nav_active('attendance.php',$current); ?>" href="<?php echo base_url('student/attendance.php'); ?>"><i class="bi bi-calendar-check"></i><span>My Attendance</span></a>
            <a class="nav-link <?php echo nav_active('assessments.php',$current); ?>" href="<?php echo base_url('student/assessments.php'); ?>"><i class="bi bi-clipboard-data"></i><span>My Assessments</span></a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="small text-white-50 px-3 mb-2"><?php echo sanitize($user['name'] ?? ''); ?></div>
        <a class="nav-link logout-link" href="<?php echo base_url('logout.php'); ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
    </div>
</aside>

