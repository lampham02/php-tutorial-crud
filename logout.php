<?php
session_start();
require_once 'auth.php';

auth_logout();
header('Location: index.php');
exit;
