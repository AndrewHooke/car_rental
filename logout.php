<?php
require_once 'config.php';

if (isset($_SESSION['manager_id'])) {
    log_action($_SESSION['manager_id'], 'LOGOUT', 'managers', $_SESSION['manager_id'], null, null);
    
    session_destroy();
}

header('Location: login.php');
exit();