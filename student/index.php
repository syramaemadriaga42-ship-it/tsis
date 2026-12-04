<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);
redirect('student/dashboard.php');
