<?php
require_once('../config/db.php');

// Destroy session
session_destroy();

// Redirect to login
redirect('login.php');
?>