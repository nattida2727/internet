<?php


define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');     
define('DB_NAME', 'radcheck');

define('DB_SERVER2', 'localhost');
define('DB_USERNAME2', 'root'); 
define('DB_PASSWORD2', '');     
define('DB_NAME2', 'radcheck2');


$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die("การเชื่อมต่อล้มเหลว: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$conn2 = new mysqli(DB_SERVER2, DB_USERNAME2, DB_PASSWORD2, DB_NAME2);

if ($conn2->connect_error) {
    die("การเชื่อมต่อล้มเหลว: " . $conn2->connect_error);
}

$conn2->set_charset("utf8mb4");
?>