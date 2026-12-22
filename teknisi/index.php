<?php
/** Alias URL Bahasa Indonesia untuk dashboard teknisi. */
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_role('technician');
redirect('technician/dashboard.php');
