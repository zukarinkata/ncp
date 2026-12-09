<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

define('ACCESS_CHECK', true);

require_once 'config.php';
require_once 'jdf.php';
require_once 'helpers.php';
require_once 'includes/handlers.php';