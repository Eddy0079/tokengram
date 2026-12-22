<?php
require __DIR__ . '/inc/functions.php';
$_SESSION = [];
session_destroy();
header('Location: login.php');
