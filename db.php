<?php
// Database connection config
define('DBHOST','localhost');
define('DBUSER','root');
define('DBPASS','');
define('DBNAME','result_app');
$conn = new mysqli(DBHOST, DBUSER, DBPASS, DBNAME);
if ($conn->connect_error) die("DB connection failed");
$conn->set_charset("utf8mb4");
?>
