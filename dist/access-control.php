<?php
$allowedOrigins = array(
   'https://dashboard.londonproperty.co.uk',
    'https://dev.londonproperty.co.uk',
    'http://localhost:3000',
    'http://127.0.0.1:3000',
    'http://localhost:8080',
    'http://localhost:5173' // Added for your frontend dev server
);

$origin = $_SERVER['HTTP_ORIGIN'];

if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
