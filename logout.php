<?php
require_once 'includes/app.php';
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit();
