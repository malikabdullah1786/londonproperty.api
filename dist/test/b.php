<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
echo session_id();
echo $_SESSION['test'];
// session_regenerate_id(true);
