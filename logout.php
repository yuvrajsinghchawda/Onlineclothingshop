<?php
require_once 'db.php';
$_SESSION = [];
session_destroy();
session_start();
flash('You have been logged out.');
header('Location: index.php');
