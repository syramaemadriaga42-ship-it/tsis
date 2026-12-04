<?php $user = current_user(); ?>
<header class="topbar">
    <button class="btn btn-link sidebar-toggle d-lg-none" id="sidebarToggle" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
    <div class="topbar-title">
        <h1 class="h5 mb-0"><?php echo sanitize($page_title ?? 'Dashboard'); ?></h1>
        <div class="text-muted small">Tenacity Student Information System</div>
    </div>
    <div class="topbar-user">
        <span class="role-badge role-<?php echo sanitize($user['role'] ?? ''); ?>"><?php echo strtoupper(sanitize($user['role'] ?? '')); ?></span>
        <span class="d-none d-sm-inline text-muted small"><?php echo sanitize($user['name'] ?? ''); ?></span>
        <div class="avatar"><?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?></div>
    </div>
</header>
