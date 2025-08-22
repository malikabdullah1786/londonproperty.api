<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
echo session_id();
$_SESSION['test'] = rand();
echo $_SESSION['test'];
session_write_close();
