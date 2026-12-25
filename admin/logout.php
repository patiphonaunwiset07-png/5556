<?php
require __DIR__ . '/../includes/bootstrap.php';
require_post();
$_SESSION = [];
session_destroy();
header('Location: login.php');
