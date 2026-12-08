<?php
require __DIR__ . '/_layout.php';
csrf_check();
$_SESSION = [];
session_destroy();
header('Location: login.php');
