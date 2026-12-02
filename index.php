<?php
require_once __DIR__ . '/includes/auth.php';
redirect(empty($_SESSION['user']) ? 'login.php' : home_for($_SESSION['user']['role']));
