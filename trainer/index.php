<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['trainer']);
redirect('trainer/dashboard.php');
